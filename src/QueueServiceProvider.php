<?php

namespace Yng\PhpQueue;

use Yng\PhpQueue\Config\ConfigManager;

/**
 * 队列服务提供者
 * 用于将队列服务集成到现有项目中
 */
class QueueServiceProvider
{
    /**
     * 队列管理器实例
     *
     * @var QueueManager
     */
    protected static $queueManager;

    /**
     * 配置数组
     *
     * @var array
     */
    protected static $config;

    /**
     * 是否已初始化
     *
     * @var bool
     */
    protected static $initialized = false;

    /**
     * 初始化队列服务
     *
     * @param array $config 配置数组
     * @return void
     */
    public static function init($config = [])
    {
        if (static::$initialized) {
            return;
        }

        // 加载默认配置
        static::$config = static::loadConfig($config);
        
        // 创建队列管理器
        static::$queueManager = new QueueManager(static::$config);
        
        // 注册全局函数
        static::registerGlobalFunctions();
        
        // 设置错误处理
        static::setupErrorHandling();
        
        static::$initialized = true;
    }

    /**
     * 加载配置
     *
     * @param array $userConfig 用户配置
     * @return array
     */
    protected static function loadConfig($userConfig = [])
    {
        // 尝试加载配置文件
        $configFile = __DIR__ . '/../config/queue.php';
        $defaultConfig = [];
        
        if (file_exists($configFile)) {
            $defaultConfig = require $configFile;
        }
        
        // 合并配置
        return array_merge($defaultConfig, $userConfig);
    }

    /**
     * 注册全局函数
     *
     * @return void
     */
    protected static function registerGlobalFunctions()
    {
        // 注册全局队列函数
        if (!function_exists('queue')) {
            /**
             * 获取队列实例
             *
             * @param string|null $connection 连接名称
             * @param string|null $queue 队列名称
             * @return \PhpQueue\Queue\Contracts\QueueInterface
             */
            function queue($connection = null, $queue = null)
            {
                return QueueServiceProvider::getQueueManager()->getQueue($connection, $queue);
            }
        }
        
        if (!function_exists('dispatch')) {
            /**
             * 分发任务到队列
             *
             * @param mixed $job 任务实例或类名
             * @param array $data 任务数据
             * @param string|null $queue 队列名称
             * @return string 任务ID
             */
            function dispatch($job, $data = [], $queue = null)
            {
                return queue(null, $queue)->push($job, $data);
            }
        }
        
        if (!function_exists('dispatch_later')) {
            /**
             * 延迟分发任务到队列
             *
             * @param int $delay 延迟时间（秒）
             * @param mixed $job 任务实例或类名
             * @param array $data 任务数据
             * @param string|null $queue 队列名称
             * @return string 任务ID
             */
            function dispatch_later($delay, $job, $data = [], $queue = null)
            {
                return queue(null, $queue)->later($delay, $job, $data);
            }
        }
    }

    /**
     * 设置错误处理
     *
     * @return void
     */
    protected static function setupErrorHandling()
    {
        // 设置队列相关的错误处理
        set_error_handler(function ($severity, $message, $file, $line) {
            if (strpos($file, 'queue') !== false || strpos($message, 'queue') !== false) {
                static::logError("Queue Error: {$message} in {$file}:{$line}");
            }
            
            // 继续正常的错误处理
            return false;
        });
    }

    /**
     * 获取队列管理器
     *
     * @return QueueManager
     */
    public static function getQueueManager()
    {
        if (!static::$queueManager) {
            static::init();
        }
        
        return static::$queueManager;
    }

    /**
     * 获取配置
     *
     * @param string|null $key 配置键
     * @return mixed
     */
    public static function getConfig($key = null)
    {
        if (!static::$config) {
            static::init();
        }
        
        if ($key === null) {
            return static::$config;
        }
        
        return static::$config[$key] ?? null;
    }

    /**
     * 设置配置
     *
     * @param string|array $key 配置键或配置数组
     * @param mixed $value 配置值
     * @return void
     */
    public static function setConfig($key, $value = null)
    {
        if (!static::$config) {
            static::init();
        }
        
        if (is_array($key)) {
            static::$config = array_merge(static::$config, $key);
        } else {
            static::$config[$key] = $value;
        }
        
        // 更新队列管理器配置
        if (static::$queueManager) {
            static::$queueManager->setConfig($key, $value);
        }
    }

    /**
     * 创建工作进程
     *
     * @param array $options 选项
     * @return Worker
     */
    public static function createWorker($options = [])
    {
        $queueManager = static::getQueueManager();
        $config = static::getConfig('worker') ?: [];
        
        // 合并选项
        $options = array_merge($config, $options);
        
        // 获取默认队列实例
        $queue = $queueManager->getQueue();
        
        return new Worker($queue, $options);
    }

    /**
     * 启动队列工作进程
     *
     * @param string|null $queue 队列名称
     * @param array $options 选项
     * @return void
     */
    public static function work($queue = null, $options = [])
    {
        $worker = static::createWorker($options);
        $worker->daemon($queue ?: 'default', $options);
    }

    /**
     * 处理单个任务
     *
     * @param string|null $queue 队列名称
     * @param array $options 选项
     * @return bool
     */
    public static function runNextJob($queue = null, $options = [])
    {
        $worker = static::createWorker($options);
        return $worker->processNextJob($queue ?: 'default');
    }

    /**
     * 获取队列大小
     *
     * @param string|null $queue 队列名称
     * @return int
     */
    public static function size($queue = null)
    {
        return static::getQueueManager()->getQueue(null, $queue)->size();
    }

    /**
     * 清空队列
     *
     * @param string|null $queue 队列名称
     * @return int
     */
    public static function clear($queue = null)
    {
        return static::getQueueManager()->getQueue(null, $queue)->clear();
    }

    /**
     * 记录错误日志
     *
     * @param string $message 错误消息
     * @return void
     */
    protected static function logError($message)
    {
        $logConfig = static::getConfig('logging');
        
        if (!$logConfig || !($logConfig['enabled'] ?? true)) {
            return;
        }
        
        $logFile = $logConfig['path'] ?? ConfigManager::getDataPath() . '/log/queue_error.log';
        
        // 确保日志目录存在
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        // 检查并执行日志轮转
        static::rotateLogIfNeeded($logFile);
        
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
        
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * 检查并执行日志轮转
     *
     * @param string $logFile 日志文件路径
     * @return void
     */
    protected static function rotateLogIfNeeded($logFile)
    {
        if (!file_exists($logFile)) {
            return;
        }
        
        $config = static::getConfig('logging', []);
        $maxSize = static::parseSize($config['max_size'] ?? '10M');
        $maxFiles = (int)($config['max_files'] ?? 30);
        
        // 检查文件大小
        if (filesize($logFile) < $maxSize) {
            return;
        }
        
        // 执行日志轮转
        static::performLogRotation($logFile, $maxFiles);
    }
    
    /**
     * 执行日志轮转
     *
     * @param string $logFile 日志文件路径
     * @param int $maxFiles 最大文件数
     * @return void
     */
    protected static function performLogRotation($logFile, $maxFiles)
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
    protected static function parseSize($size)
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
     * 重置服务提供者
     *
     * @return void
     */
    public static function reset()
    {
        static::$queueManager = null;
        static::$config = null;
        static::$initialized = false;
        
        // 清除队列管理器实例缓存
        QueueManager::clearInstances();
    }

    /**
     * 获取统计信息
     *
     * @return array
     */
    public static function getStats()
    {
        $stats = [
            'initialized' => static::$initialized,
            'queues' => [],
            'connections' => [],
        ];
        
        if (static::$queueManager) {
            $config = static::getConfig();
            $connections = $config['connections'] ?? [];
            
            foreach ($connections as $name => $connection) {
                $stats['connections'][$name] = [
                    'driver' => $connection['driver'] ?? 'unknown',
                    'host' => $connection['host'] ?? 'unknown',
                    'port' => $connection['port'] ?? 'unknown',
                ];
            }
            
            $queues = $config['queues'] ?? ['default' => 'default'];
            foreach ($queues as $name => $queueName) {
                try {
                    $queue = static::$queueManager->getQueue(null, $queueName);
                    $stats['queues'][$name] = [
                        'name' => $queueName,
                        'size' => $queue->size(),
                    ];
                } catch (\Exception $e) {
                    $stats['queues'][$name] = [
                        'name' => $queueName,
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }
        
        return $stats;
    }
}