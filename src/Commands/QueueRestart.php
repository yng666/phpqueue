<?php

namespace Yng\PhpQueue\Commands;

use Yng\PhpQueue\Config\ConfigManager;

/**
 * 队列重启命令
 */
class QueueRestart extends Command
{
    /**
     * 命令名称
     *
     * @var string
     */
    protected $name = 'restart';

    /**
     * 命令描述
     *
     * @var string
     */
    protected $description = 'Restart queue worker daemons after their current job';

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

        try {
            $this->restartWorkers();
            $this->info('Broadcasting queue restart signal.');
            return 0;
        } catch (\Exception $e) {
            $this->error('Failed to restart queue workers: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * 重启工作进程
     *
     * @return void
     */
    protected function restartWorkers()
    {
        // 创建重启标记文件
        $restartFile = ConfigManager::getRestartFilePath();
        
        // 确保目录存在
        $dir = dirname($restartFile);
        ConfigManager::ensureDirectoryExists($dir);
        
        // 写入当前时间戳
        file_put_contents($restartFile, time());
        
        $this->info('Restart signal file created: ' . $restartFile);
        
        // 尝试发送信号给正在运行的工作进程
        $this->sendSignalToWorkers();
    }

    /**
     * 发送信号给工作进程
     *
     * @return void
     */
    protected function sendSignalToWorkers()
    {
        if (!function_exists('exec')) {
            $this->warning('exec function is disabled, cannot send signals to workers.');
            return;
        }

        // 查找正在运行的队列工作进程
        $command = 'ps aux | grep "queue work" | grep -v grep';
        $output = [];
        $returnVar = 0;
        
        exec($command, $output, $returnVar);
        
        if ($returnVar === 0 && !empty($output)) {
            $this->info('Found ' . count($output) . ' running worker(s).');
            
            foreach ($output as $line) {
                // 解析进程ID
                $parts = preg_split('/\s+/', trim($line));
                if (isset($parts[1]) && is_numeric($parts[1])) {
                    $pid = $parts[1];
                    $this->sendSignalToPid($pid);
                }
            }
        } else {
            $this->info('No running queue workers found.');
        }
    }

    /**
     * 发送信号给指定进程
     *
     * @param int $pid 进程ID
     * @return void
     */
    protected function sendSignalToPid($pid)
    {
        if (function_exists('posix_kill')) {
            // 发送SIGTERM信号
            if (posix_kill($pid, SIGTERM)) {
                $this->info('Sent SIGTERM signal to worker process: ' . $pid);
            } else {
                $this->warning('Failed to send signal to worker process: ' . $pid);
            }
        } else {
            // 使用kill命令
            $command = 'kill -TERM ' . $pid;
            $output = [];
            $returnVar = 0;
            
            exec($command, $output, $returnVar);
            
            if ($returnVar === 0) {
                $this->info('Sent SIGTERM signal to worker process: ' . $pid);
            } else {
                $this->warning('Failed to send signal to worker process: ' . $pid);
            }
        }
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
        $this->info('  php queue restart                        # Restart all queue workers');
        $this->info('');
        $this->info('Note:');
        $this->info('  This command will gracefully restart all running queue workers.');
        $this->info('  Workers will finish their current job before restarting.');
    }
}