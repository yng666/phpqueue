<?php

namespace Yng\PhpQueue\Commands;

use Yng\PhpQueue\QueueManager;
use Yng\PhpQueue\Config\ConfigManager;

/**
 * 队列状态命令
 */
class QueueStatus extends Command
{
    /**
     * 命令名称
     *
     * @var string
     */
    protected $name = 'status';

    /**
     * 命令描述
     *
     * @var string
     */
    protected $description = 'Display the status of queue workers and jobs';

    /**
     * 命令选项
     *
     * @var array
     */
    protected $options = [
        'queue' => 'Show status for specific queue (default: all)',
        'workers' => 'Show running workers information',
        'failed' => 'Show failed jobs information',
        'refresh' => 'Auto refresh interval in seconds'
    ];

    /**
     * 执行命令
     *
     * @param array $args 参数
     * @return mixed
     */
    public function execute($args = [])
    {
        $parsed = $this->parseArguments($args);
        $options = $parsed['options'];

        // 显示帮助信息
        if (isset($options['help']) || isset($options['h'])) {
            $this->showHelp();
            return;
        }

        $queue = $this->getOption($options, 'queue', null);
        $showWorkers = isset($options['workers']);
        $showFailed = isset($options['failed']);
        $refresh = (int) $this->getOption($options, 'refresh', 0);

        try {
            if ($refresh > 0) {
                $this->runWithRefresh($queue, $showWorkers, $showFailed, $refresh);
            } else {
                $this->showStatus($queue, $showWorkers, $showFailed);
            }
            
            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to get queue status: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * 自动刷新显示状态
     *
     * @param string|null $queue 队列名称
     * @param bool $showWorkers 显示工作进程
     * @param bool $showFailed 显示失败任务
     * @param int $refresh 刷新间隔
     * @return void
     */
    protected function runWithRefresh($queue, $showWorkers, $showFailed, $refresh)
    {
        $this->info('Auto-refreshing every ' . $refresh . ' seconds. Press Ctrl+C to stop.');
        $this->info('');

        while (true) {
            // 清屏
            if (function_exists('system')) {
                system('clear');
            }
            
            $this->showStatus($queue, $showWorkers, $showFailed);
            sleep($refresh);
        }
    }

    /**
     * 显示队列状态
     *
     * @param string|null $queue 队列名称
     * @param bool $showWorkers 显示工作进程
     * @param bool $showFailed 显示失败任务
     * @return void
     */
    protected function showStatus($queue, $showWorkers, $showFailed)
    {
        $this->info('=== ' . $this->__('queue.status.title') . ' ===');
        $this->info($this->__('queue.status.time') . ': ' . date('Y-m-d H:i:s'));
        $this->info('');

        // 显示队列信息
        $this->showQueueInfo($queue);

        // 显示工作进程信息
        if ($showWorkers) {
            $this->info('');
            $this->showWorkersInfo();
        }

        // 显示失败任务信息
        if ($showFailed) {
            $this->info('');
            $this->showFailedJobsInfo();
        }
    }

    /**
     * 显示队列信息
     *
     * @param string|null $queue 队列名称
     * @return void
     */
    protected function showQueueInfo($queue)
    {
        try {
            $queueManager = new QueueManager();
            $queueInstance = $queueManager->getQueue();

            $queues = $queue ? [$queue] : ['default', 'high', 'low', 'emails', 'notifications'];

            $this->info($this->__('queue.status.queue_information') . ':');
            $this->info(sprintf('%-20s %-10s', $this->__('queue.status.queue_name'), $this->__('queue.status.jobs_count')));
            $this->info(str_repeat('-', 30));

            $totalJobs = 0;
            foreach ($queues as $queueName) {
                try {
                    $size = $queueInstance->size($queueName);
                    $totalJobs += $size;
                    $this->info(sprintf('%-20s %-10d', $queueName, $size));
                } catch (\Exception $e) {
                    // 队列不存在或其他错误，跳过
                    continue;
                }
            }

            $this->info(str_repeat('-', 30));
            $this->info(sprintf('%-20s %-10d', $this->__('queue.status.total'), $totalJobs));

        } catch (\Exception $e) {
            $this->error($this->__('queue.status.failed_to_get_info') . ': ' . $e->getMessage());
        }
    }

    /**
     * 显示工作进程信息
     *
     * @return void
     */
    protected function showWorkersInfo()
    {
        $this->info('Running Workers:');
        
        if (!function_exists('exec')) {
            $this->warning('exec function is disabled, cannot get worker information.');
            return;
        }

        $command = 'ps aux | grep "queue work" | grep -v grep';
        $output = [];
        $returnVar = 0;
        
        exec($command, $output, $returnVar);
        
        if ($returnVar === 0 && !empty($output)) {
            $this->info(sprintf('%-8s %-10s %-8s %-8s %-20s', 'PID', 'User', 'CPU%', 'MEM%', 'Command'));
            $this->info(str_repeat('-', 60));
            
            foreach ($output as $line) {
                $parts = preg_split('/\s+/', trim($line), 11);
                if (count($parts) >= 11) {
                    $this->info(sprintf('%-8s %-10s %-8s %-8s %-20s', 
                        $parts[1], // PID
                        $parts[0], // User
                        $parts[2], // CPU%
                        $parts[3], // MEM%
                        substr($parts[10], 0, 20) // Command
                    ));
                }
            }
        } else {
            $this->info('No running queue workers found.');
        }
    }

    /**
     * 显示失败任务信息
     *
     * @return void
     */
    protected function showFailedJobsInfo()
    {
        $this->info('Failed Jobs:');
        
        $failedLogFile = ConfigManager::getDataPath() . '/log/queue_failed.log';
        
        if (!file_exists($failedLogFile)) {
            $this->info('No failed jobs found.');
            return;
        }

        $lines = file($failedLogFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $failedJobs = [];
        
        // 读取最近的失败任务
        $recentLines = array_slice($lines, -10); // 最近10条
        
        foreach ($recentLines as $line) {
            $job = json_decode($line, true);
            if ($job) {
                $failedJobs[] = $job;
            }
        }

        if (empty($failedJobs)) {
            $this->info('No recent failed jobs found.');
            return;
        }

        $this->info(sprintf('%-20s %-15s %-20s %-20s', 'Job ID', 'Queue', 'Job Class', 'Failed At'));
        $this->info(str_repeat('-', 80));
        
        foreach ($failedJobs as $job) {
            $this->info(sprintf('%-20s %-15s %-20s %-20s',
                substr($job['id'] ?? 'N/A', 0, 20),
                substr($job['queue'] ?? 'N/A', 0, 15),
                substr($job['job'] ?? 'N/A', 0, 20),
                substr($job['failed_at'] ?? 'N/A', 0, 20)
            ));
        }
        
        $this->info('');
        $this->info('Total failed jobs in log: ' . count($lines));
        $this->info('Showing recent 10 failed jobs.');
    }

    /**
     * 显示帮助信息
     *
     * @return void
     */
    public function showHelp()
    {
        parent::showHelp();
        
        $this->info('Examples:');
        $this->info('  php queue status                         # Show basic queue status');
        $this->info('  php queue status --queue=emails          # Show status for emails queue');
        $this->info('  php queue status --workers               # Show running workers');
        $this->info('  php queue status --failed                # Show failed jobs');
        $this->info('  php queue status --workers --failed      # Show workers and failed jobs');
        $this->info('  php queue status --refresh=5              # Auto refresh every 5 seconds');
    }
}