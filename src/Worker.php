<?php

namespace Yng\PhpQueue;

use Yng\PhpQueue\Contracts\JobInterface;
use Yng\PhpQueue\Jobs\Job;
use Yng\PhpQueue\Config\ConfigManager;

/**
 * 队列工作进程
 */
class Worker
{
    /**
     * 队列实例
     *
     * @var Queue
     */
    protected $queue;

    /**
     * 是否应该退出
     *
     * @var bool
     */
    protected $shouldQuit = false;

    /**
     * 是否暂停
     *
     * @var bool
     */
    protected $paused = false;

    /**
     * 最后重启时间
     *
     * @var int
     */
    protected $lastRestart = 0;

    /**
     * 构造函数
     *
     * @param Queue $queue 队列实例
     */
    public function __construct(Queue $queue)
    {
        $this->queue = $queue;
        $this->lastRestart = $this->getTimestampOfLastQueueRestart();
    }

    /**
     * 启动工作进程
     *
     * @param string $queue 队列名称
     * @param int $delay 延迟时间（秒）
     * @param int $memory 内存限制（MB）
     * @param int $timeout 超时时间（秒）
     * @param int $sleep 休眠时间（秒）
     * @param int $maxTries 最大重试次数
     * @return void
     */
    public function daemon($queue = 'default', $delay = 0, $memory = 128, $timeout = 60, $sleep = 3, $maxTries = 3)
    {
        $this->listenForSignals();

        while (true) {
            // 检查是否需要退出
            if ($this->shouldQuit || $this->memoryExceeded($memory)) {
                $this->stop();
                break;
            }

            // 检查是否需要重启
            if ($this->queueShouldRestart()) {
                $this->stop();
                break;
            }

            // 如果暂停，则休眠
            if ($this->paused) {
                sleep($sleep);
                continue;
            }

            // 处理下一个任务
            $this->runNextJob($queue, $delay, $timeout, $maxTries, $sleep);
        }
    }

    /**
     * 处理下一个任务（公共方法）
     *
     * @param string $queue 队列名称
     * @param int $delay 延迟时间
     * @param int $timeout 超时时间
     * @param int $maxTries 最大重试次数
     * @return bool 是否处理了任务
     */
    public function processNextJob($queue = 'default', $delay = 0, $timeout = 60, $maxTries = 3)
    {
        try {
            $job = $this->getNextJob($queue);

            if ($job) {
                $this->process($job, $maxTries, $delay);
                return true;
            }
            
            return false;
        } catch (\Exception $e) {
            $this->logError('Worker error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 处理下一个任务（内部方法）
     *
     * @param string $queue 队列名称
     * @param int $delay 延迟时间
     * @param int $timeout 超时时间
     * @param int $maxTries 最大重试次数
     * @param int $sleep 休眠时间
     * @return void
     */
    protected function runNextJob($queue, $delay, $timeout, $maxTries, $sleep)
    {
        try {
            $job = $this->getNextJob($queue);

            if ($job) {
                $this->process($job, $maxTries, $delay);
            } else {
                // 没有任务时休眠
                sleep($sleep);
            }
        } catch (\Exception $e) {
            $this->logError('Worker error: ' . $e->getMessage());
            sleep($sleep);
        }
    }

    /**
     * 获取下一个任务
     *
     * @param string $queue 队列名称
     * @return array|null
     */
    protected function getNextJob($queue)
    {
        $job = $this->queue->pop($queue);
        return $job;
    }

    /**
     * 处理任务
     *
     * @param array $jobData 任务数据
     * @param int $maxTries 最大重试次数
     * @param int $delay 延迟时间
     * @return void
     */
    protected function process($jobData, $maxTries, $delay)
    {
        try {
            $this->logInfo('Processing job: ' . $jobData['id']);

            // 创建任务实例
            $job = $this->createJobInstance($jobData);

            if ($job) {
                // 执行任务
                $result = $job->handle($jobData['data']);
                 $this->logInfo('Job completed: ' . $jobData['id']);
                 
                 // 任务执行成功（Redis驱动中任务在pop时已自动删除）
            } else {
                $jobClass = is_array($jobData['job']) ? json_encode($jobData['job']) : $jobData['job'];
                throw new \Exception('Invalid job class: ' . $jobClass);
            }
        } catch (\Exception $e) {
            $this->handleJobException($jobData, $e, $maxTries, $delay);
        }
    }

    /**
     * 创建任务实例
     *
     * @param array $jobData 任务数据
     * @return JobInterface|null
     */
    protected function createJobInstance($jobData)
    {
        $jobClass = $jobData['job'];
        
        // 如果job字段是数组，可能是序列化数据有问题，尝试使用job_class字段
        if (is_array($jobClass) && isset($jobData['job_class'])) {
            $jobClass = $jobData['job_class'];
        }
        
        // 确保jobClass是字符串
        if (!is_string($jobClass)) {
            $this->logError('Invalid job class type: ' . gettype($jobClass));
            return null;
        }

        // 如果是类名，创建实例
        if (class_exists($jobClass)) {
            $job = new $jobClass($jobData['data']);
            if ($job instanceof JobInterface) {
                return $job;
            }
        }

        // 如果是简单的任务名称，查找对应的处理器
        return $this->findJobHandler($jobClass, $jobData);
    }

    /**
     * 查找任务处理器
     *
     * @param string $jobName 任务名称
     * @param array $jobData 任务数据
     * @return JobInterface|null
     */
    protected function findJobHandler($jobName, $jobData)
    {
        // 这里可以实现自定义的任务处理器查找逻辑
        // 例如：根据任务名称映射到具体的处理类
        $handlers = [
            'SendEmail' => '\App\Jobs\SendEmailJob',
            'ProcessOrder' => '\App\Jobs\ProcessOrderJob',
            // 添加更多映射...
        ];

        if (isset($handlers[$jobName]) && class_exists($handlers[$jobName])) {
            $job = new $handlers[$jobName]($jobData['data']);
            if ($job instanceof JobInterface) {
                return $job;
            }
        }

        return null;
    }

    /**
     * 处理任务异常
     *
     * @param array $jobData 任务数据
     * @param \Exception $exception 异常
     * @param int $maxTries 最大重试次数
     * @param int $delay 延迟时间
     * @return void
     */
    protected function handleJobException($jobData, $exception, $maxTries, $delay)
    {
        $attempts = $jobData['attempts'] + 1;
        
        $this->logError('Job failed: ' . $jobData['id'] . ' - ' . $exception->getMessage());

        if ($attempts < $maxTries) {
            // 重试任务
            $jobData['attempts'] = $attempts;
            $this->queue->later($delay, $jobData['job'], $jobData['data'], $jobData['queue']);
            $this->logInfo('Job retried: ' . $jobData['id'] . ' (attempt ' . $attempts . ')');
        } else {
            // 任务失败，记录到失败队列
            $this->handleFailedJob($jobData, $exception);
            $this->logError('Job failed permanently: ' . $jobData['id']);
        }
    }

    /**
     * 处理失败的任务
     *
     * @param array $jobData 任务数据
     * @param \Exception $exception 异常
     * @return void
     */
    protected function handleFailedJob($jobData, $exception)
    {
        // 记录失败任务
        $failedJob = [
            'id' => $jobData['id'],
            'job' => $jobData['job'],
            'data' => $jobData['data'],
            'queue' => $jobData['queue'],
            'exception' => $exception->getMessage(),
            'failed_at' => date('Y-m-d H:i:s')
        ];

        $logFile = ConfigManager::getLogPath() . '/queue_failed.log';
        $logContent = json_encode($failedJob) . "\n";
        
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }
        
        file_put_contents($logFile, $logContent, FILE_APPEND | LOCK_EX);

        // 调用任务的失败处理方法
        try {
            $job = $this->createJobInstance($jobData);
            if ($job) {
                $job->failed($jobData['data'], $exception);
            }
        } catch (\Exception $e) {
            $this->logError('Failed job handler error: ' . $e->getMessage());
        }
    }

    /**
     * 监听信号
     *
     * @return void
     */
    protected function listenForSignals()
    {
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGTERM, [$this, 'handleSignal']);
            pcntl_signal(SIGINT, [$this, 'handleSignal']);
            pcntl_signal(SIGQUIT, [$this, 'handleSignal']);
            pcntl_signal(SIGUSR2, [$this, 'handleSignal']);
        }
    }

    /**
     * 处理信号
     *
     * @param int $signal 信号
     * @return void
     */
    public function handleSignal($signal)
    {
        switch ($signal) {
            case SIGTERM:
            case SIGINT:
            case SIGQUIT:
                $this->shouldQuit = true;
                break;
            case SIGUSR2:
                $this->paused = !$this->paused;
                break;
        }
    }

    /**
     * 停止工作进程
     *
     * @return void
     */
    public function stop()
    {
        $this->shouldQuit = true;
        $this->logInfo('Worker stopping...');
    }

    /**
     * 检查内存是否超限
     *
     * @param int $memoryLimit 内存限制（MB）
     * @return bool
     */
    protected function memoryExceeded($memoryLimit)
    {
        return (memory_get_usage(true) / 1024 / 1024) >= $memoryLimit;
    }

    /**
     * 检查队列是否应该重启
     *
     * @return bool
     */
    protected function queueShouldRestart()
    {
        return $this->getTimestampOfLastQueueRestart() != $this->lastRestart;
    }

    /**
     * 获取最后重启时间戳
     *
     * @return int
     */
    protected function getTimestampOfLastQueueRestart()
    {
        $restartFile = ConfigManager::getRestartFilePath();
        return file_exists($restartFile) ? (int) file_get_contents($restartFile) : 0;
    }

    /**
     * 记录信息日志
     *
     * @param string $message 消息
     * @return void
     */
    protected function logInfo($message)
    {
        $this->log('INFO', $message);
    }

    /**
     * 记录错误日志
     *
     * @param string $message 消息
     * @return void
     */
    protected function logError($message)
    {
        $this->log('ERROR', $message);
    }

    /**
     * 记录日志
     *
     * @param string $level 级别
     * @param string $message 消息
     * @return void
     */
    protected function log($level, $message)
    {
        $logFile = ConfigManager::getLogPath() . '/queue_worker.log';
        $logContent = '[' . date('Y-m-d H:i:s') . '] [' . $level . '] ' . $message . "\n";
        
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }
        
        // 检查并执行日志轮转
        $this->rotateLogIfNeeded($logFile);
        
        file_put_contents($logFile, $logContent, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * 检查并执行日志轮转
     *
     * @param string $logFile 日志文件路径
     * @return void
     */
    protected function rotateLogIfNeeded($logFile)
    {
        if (!file_exists($logFile)) {
            return;
        }
        
        $config = ConfigManager::get('logging', []);
        $maxSize = $this->parseSize($config['max_size'] ?? '10M');
        $maxFiles = (int)($config['max_files'] ?? 30);
        
        // 检查文件大小
        if (filesize($logFile) < $maxSize) {
            return;
        }
        
        // 执行日志轮转
        $this->performLogRotation($logFile, $maxFiles);
    }
    
    /**
     * 执行日志轮转
     *
     * @param string $logFile 日志文件路径
     * @param int $maxFiles 最大文件数
     * @return void
     */
    protected function performLogRotation($logFile, $maxFiles)
    {
        $logDir = dirname($logFile);
        $logName = basename($logFile, '.log');
        
        // 删除最旧的日志文件
        $oldestFile = $logDir . '/' . $logName . '.' . $maxFiles . '.log';
        if (file_exists($oldestFile)) {
            unlink($oldestFile);
        }
        
        // 重命名现有的日志文件
        for ($i = $maxFiles - 1; $i >= 1; $i--) {
            $oldFile = $logDir . '/' . $logName . '.' . $i . '.log';
            $newFile = $logDir . '/' . $logName . '.' . ($i + 1) . '.log';
            
            if (file_exists($oldFile)) {
                rename($oldFile, $newFile);
            }
        }
        
        // 重命名当前日志文件
        $firstRotatedFile = $logDir . '/' . $logName . '.1.log';
        rename($logFile, $firstRotatedFile);
    }
    
    /**
     * 解析文件大小字符串
     *
     * @param string $size 大小字符串（如 '10M', '1G', '500K'）
     * @return int 字节数
     */
    protected function parseSize($size)
    {
        $size = trim($size);
        $unit = strtoupper(substr($size, -1));
        $value = (int)substr($size, 0, -1);
        
        switch ($unit) {
            case 'G':
                return $value * 1024 * 1024 * 1024;
            case 'M':
                return $value * 1024 * 1024;
            case 'K':
                return $value * 1024;
            default:
                return (int)$size; // 假设是字节数
        }
    }
}