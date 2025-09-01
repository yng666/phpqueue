<?php

namespace Yng\PhpQueue\Jobs;

use Yng\PhpQueue\Contracts\JobInterface;
use Yng\PhpQueue\Config\ConfigManager;

/**
 * 任务基类
 */
abstract class Job implements JobInterface
{
    /**
     * 任务数据
     *
     * @var array
     */
    protected $data = [];

    /**
     * 最大重试次数
     *
     * @var int
     */
    protected $maxTries = 3;

    /**
     * 任务超时时间（秒）
     *
     * @var int
     */
    protected $timeout = 60;

    /**
     * 任务延迟时间（秒）
     *
     * @var int
     */
    protected $delay = 0;

    /**
     * 当前重试次数
     *
     * @var int
     */
    protected $attempts = 0;

    /**
     * 任务ID
     *
     * @var string
     */
    protected $jobId;

    /**
     * 队列名称
     *
     * @var string
     */
    protected $queue;

    /**
     * 构造函数
     *
     * @param array $data 任务数据
     */
    public function __construct($data = [])
    {
        $this->data = $data;
        $this->jobId = $this->generateJobId();
    }

    /**
     * 执行任务（抽象方法，子类必须实现）
     *
     * @param array $data 任务数据
     * @return mixed
     */
    abstract public function handle($data = []);

    /**
     * 任务失败时的处理
     *
     * @param array $data 任务数据
     * @param \Exception $exception 异常信息
     * @return void
     */
    public function failed($data = [], $exception = null)
    {
        // 默认失败处理：记录日志
        $this->logFailure($data, $exception);
    }

    /**
     * 获取任务最大重试次数
     *
     * @return int
     */
    public function getMaxTries()
    {
        return $this->maxTries;
    }

    /**
     * 获取任务超时时间（秒）
     *
     * @return int
     */
    public function getTimeout()
    {
        return $this->timeout;
    }

    /**
     * 获取任务延迟时间（秒）
     *
     * @return int
     */
    public function getDelay()
    {
        return $this->delay;
    }

    /**
     * 获取任务数据
     *
     * @return array
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * 设置任务数据
     *
     * @param array $data
     * @return $this
     */
    public function setData($data)
    {
        $this->data = $data;
        return $this;
    }

    /**
     * 获取当前重试次数
     *
     * @return int
     */
    public function getAttempts()
    {
        return $this->attempts;
    }

    /**
     * 设置当前重试次数
     *
     * @param int $attempts
     * @return $this
     */
    public function setAttempts($attempts)
    {
        $this->attempts = $attempts;
        return $this;
    }

    /**
     * 获取任务ID
     *
     * @return string
     */
    public function getJobId()
    {
        return $this->jobId;
    }

    /**
     * 设置任务ID
     *
     * @param string $jobId
     * @return $this
     */
    public function setJobId($jobId)
    {
        $this->jobId = $jobId;
        return $this;
    }

    /**
     * 获取队列名称
     *
     * @return string
     */
    public function getQueue()
    {
        return $this->queue;
    }

    /**
     * 设置队列名称
     *
     * @param string $queue
     * @return $this
     */
    public function setQueue($queue)
    {
        $this->queue = $queue;
        return $this;
    }

    /**
     * 生成任务ID
     *
     * @return string
     */
    protected function generateJobId()
    {
        return uniqid('job_', true);
    }

    /**
     * 记录失败日志
     *
     * @param array $data
     * @param \Exception $exception
     * @return void
     */
    protected function logFailure($data, $exception)
    {
        $logData = [
            'job_id' => $this->jobId,
            'job_class' => get_class($this),
            'queue' => $this->queue,
            'data' => $data,
            'attempts' => $this->attempts,
            'error' => $exception ? $exception->getMessage() : 'Unknown error',
            'time' => date('Y-m-d H:i:s')
        ];
        
        // 写入失败日志文件
        $logFile = ConfigManager::getLogPath() . '/queue_failed.log';
        $logContent = json_encode($logData) . "\n";
        
        $logDir = dirname($logFile);
        ConfigManager::ensureDirectoryExists($logDir);
        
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

    /**
     * 序列化任务
     *
     * @return array
     */
    public function serialize()
    {
        return [
            'job_class' => get_class($this),
            'job_id' => $this->jobId,
            'data' => $this->data,
            'attempts' => $this->attempts,
            'queue' => $this->queue,
            'max_tries' => $this->maxTries,
            'timeout' => $this->timeout,
            'delay' => $this->delay,
            'created_at' => time()
        ];
    }

    /**
     * 反序列化任务
     *
     * @param array $data
     * @return static
     */
    public static function unserialize($data)
    {
        $job = new static($data['data']);
        $job->setJobId($data['job_id']);
        $job->setAttempts($data['attempts']);
        $job->setQueue($data['queue']);
        
        return $job;
    }
}