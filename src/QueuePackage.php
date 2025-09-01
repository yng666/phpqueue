<?php

namespace Yng\PhpQueue;

use Yng\PhpQueue\Config\ConfigManager;

/**
 * 队列包初始化类
 * 提供简单的包初始化和配置方法
 */
class QueuePackage
{
    /**
     * 包是否已初始化
     *
     * @var bool
     */
    private static $initialized = false;

    /**
     * 初始化队列包
     *
     * @param array $config 配置数组
     * @param string|null $configFile 配置文件路径
     * @return void
     */
    public static function init(array $config = [], $configFile = null)
    {
        if (self::$initialized) {
            return;
        }

        // 加载配置文件
        if ($configFile && file_exists($configFile)) {
            $fileConfig = require $configFile;
            $config = array_merge($fileConfig, $config);
        } elseif (empty($config)) {
            // 使用默认配置
            $defaultConfigFile = __DIR__ . '/../config/default.php';
            if (file_exists($defaultConfigFile)) {
                $config = require $defaultConfigFile;
            }
        }

        // 初始化配置管理器
        self::initConfigManager($config);

        // 确保必要的目录存在
        self::ensureDirectories();

        self::$initialized = true;
    }

    /**
     * 使用默认配置初始化
     *
     * @param string|null $dataPath 数据目录路径
     * @return void
     */
    public static function initWithDefaults($dataPath = null)
    {
        $config = [];
        
        if ($dataPath) {
            $config['data_path'] = $dataPath;
        }
        
        self::init($config);
    }

    /**
     * 从环境变量初始化
     *
     * @return void
     */
    public static function initFromEnv()
    {
        $config = [
            'data_path' => getenv('QUEUE_DATA_PATH') ?: null,
            'log_path' => getenv('QUEUE_LOG_PATH') ?: null,
            'failed_log_path' => getenv('QUEUE_FAILED_LOG_PATH') ?: null,
            'restart_file_path' => getenv('QUEUE_RESTART_FILE_PATH') ?: null,
        ];
        
        // 移除空值
        $config = array_filter($config, function($value) {
            return $value !== null;
        });
        
        self::init($config);
    }

    /**
     * 获取队列管理器实例
     *
     * @param array $config 队列配置
     * @return QueueManager
     */
    public static function getQueueManager(array $config = [])
    {
        if (!self::$initialized) {
            self::init();
        }

        if (empty($config)) {
            $configFile = __DIR__ . '/../config/queue.php';
            if (file_exists($configFile)) {
                $config = require $configFile;
            } else {
                $config = require __DIR__ . '/../config/default.php';
            }
        }

        return new QueueManager($config);
    }

    /**
     * 获取工作进程实例
     *
     * @param QueueManager|null $queueManager 队列管理器
     * @return Worker
     */
    public static function getWorker(?QueueManager $queueManager = null)
    {
        if (!self::$initialized) {
            self::init();
        }

        if (!$queueManager) {
            $queueManager = self::getQueueManager();
        }

        $queue = $queueManager->getQueue('redis', 'default');
        return new Worker($queue);
    }

    /**
     * 检查包是否已初始化
     *
     * @return bool
     */
    public static function isInitialized()
    {
        return self::$initialized;
    }

    /**
     * 重置初始化状态（主要用于测试）
     *
     * @return void
     */
    public static function reset()
    {
        self::$initialized = false;
    }

    /**
     * 初始化配置管理器
     *
     * @param array $config 配置数组
     * @return void
     */
    private static function initConfigManager(array $config)
    {
        // 提取路径相关配置
        $pathConfig = [];
        
        if (isset($config['data_path'])) {
            $pathConfig['data_path'] = $config['data_path'];
        }
        
        if (isset($config['log_path'])) {
            $pathConfig['log_path'] = $config['log_path'];
        }
        
        if (isset($config['failed']['path'])) {
            $pathConfig['failed_log_path'] = $config['failed']['path'];
        }
        
        if (isset($config['restart_file_path'])) {
            $pathConfig['restart_file_path'] = $config['restart_file_path'];
        }
        
        ConfigManager::init($pathConfig);
    }

    /**
     * 确保必要的目录存在
     *
     * @return void
     */
    private static function ensureDirectories()
    {
        $directories = [
            ConfigManager::getDataPath(),
            ConfigManager::getLogPath(),
            dirname(ConfigManager::getFailedLogPath()),
            dirname(ConfigManager::getRestartFilePath()),
        ];

        foreach ($directories as $dir) {
            if ($dir && !is_dir($dir)) {
                ConfigManager::ensureDirectoryExists($dir);
            }
        }
    }
}