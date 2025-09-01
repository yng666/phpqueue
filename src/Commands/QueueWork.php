<?php

namespace Yng\PhpQueue\Commands;

use Yng\PhpQueue\QueueManager;
use Yng\PhpQueue\Worker;

/**
 * 队列工作命令
 */
class QueueWork extends Command
{
    /**
     * 命令名称
     *
     * @var string
     */
    protected $name = 'work';

    /**
     * 命令描述
     *
     * @var string
     */
    protected $description = 'Start processing jobs on the queue as a daemon';

    /**
     * 命令选项
     *
     * @var array
     */
    protected $options = [
        'queue' => 'The queue to listen on (default: default)',
        'delay' => 'The number of seconds to delay failed jobs (default: 0)',
        'memory' => 'The memory limit in megabytes (default: 128)',
        'timeout' => 'The number of seconds a child process can run (default: 60)',
        'sleep' => 'Number of seconds to sleep when no job is available (default: 3)',
        'tries' => 'Number of times to attempt a job before logging it failed (default: 3)',
        'daemon' => 'Run the worker in daemon mode',
        'once' => 'Only process the next job on the queue',
        'stop-when-empty' => 'Stop when the queue is empty'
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

        // 获取配置
        $queue = $this->getOption($options, 'queue', 'default');
        $delay = (int) $this->getOption($options, 'delay', 0);
        $memory = (int) $this->getOption($options, 'memory', 128);
        $timeout = (int) $this->getOption($options, 'timeout', 60);
        $sleep = (int) $this->getOption($options, 'sleep', 3);
        $maxTries = (int) $this->getOption($options, 'tries', 3);
        $once = isset($options['once']);
        $stopWhenEmpty = isset($options['stop-when-empty']);

        try {
            // 创建队列管理器
            $queueManager = new QueueManager();
            $queueInstance = $queueManager->getQueue();
            
            // 创建工作进程
            $worker = new Worker($queueInstance);

            $this->info('Queue worker started successfully.');
            $this->info('Queue: ' . $queue);
            $this->info('Memory: ' . $memory . 'MB');
            $this->info('Timeout: ' . $timeout . 's');
            $this->info('Sleep: ' . $sleep . 's');
            $this->info('Max tries: ' . $maxTries);
            $this->info('Press Ctrl+C to stop the worker');
            $this->info('');

            if ($once) {
                // 只处理一个任务
                $this->runOnce($worker, $queue, $delay, $timeout, $maxTries);
            } else {
                // 守护进程模式
                $worker->daemon($queue, $delay, $memory, $timeout, $sleep, $maxTries);
            }

        } catch (\Exception $e) {
            $this->error('Failed to start queue worker: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * 运行一次任务处理
     *
     * @param Worker $worker 工作进程
     * @param string $queue 队列名称
     * @param int $delay 延迟时间
     * @param int $timeout 超时时间
     * @param int $maxTries 最大重试次数
     * @return void
     */
    protected function runOnce($worker, $queue, $delay, $timeout, $maxTries)
    {
        $reflection = new \ReflectionClass($worker);
        $method = $reflection->getMethod('runNextJob');
        $method->setAccessible(true);
        
        $this->info('Processing next job...');
        $method->invoke($worker, $queue, $delay, $timeout, $maxTries, 0);
        $this->info('Job processing completed.');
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
        $this->info('  php queue work                           # Start worker on default queue');
        $this->info('  php queue work --queue=emails           # Start worker on emails queue');
        $this->info('  php queue work --memory=256              # Set memory limit to 256MB');
        $this->info('  php queue work --timeout=120             # Set timeout to 120 seconds');
        $this->info('  php queue work --tries=5                 # Set max tries to 5');
        $this->info('  php queue work --once                    # Process only one job');
        $this->info('  php queue work --stop-when-empty         # Stop when queue is empty');
    }
}