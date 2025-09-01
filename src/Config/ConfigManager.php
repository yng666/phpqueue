<?php

namespace Yng\PhpQueue\Config;

/**
 * 配置管理器
 * 提供统一的配置访问接口
 */
class ConfigManager
{
    /**
     * 配置数据
     *
     * @var array
     */
    private static $config = [];

    /**
     * 默认配置
     *
     * @var array
     */
    private static $defaultConfig = [
        'data_path' => null,
        'log_path' => null,
        'failed_log_path' => null,
        'restart_file_path' => null,
    ];

    /**
     * 初始化配置
     *
     * @param array $config 配置数组
     * @return void
     */
    public static function init(array $config = [])
    {
        self::$config = array_merge(self::$defaultConfig, $config);
        
        // 设置默认路径
        if (empty(self::$config['data_path'])) {
            self::$config['data_path'] = self::getDefaultDataPath();
        }
        
        if (empty(self::$config['log_path'])) {
            self::$config['log_path'] = self::$config['data_path'] . '/log';
        }
        
        if (empty(self::$config['failed_log_path'])) {
            self::$config['failed_log_path'] = self::$config['log_path'] . '/queue_failed.log';
        }
        
        if (empty(self::$config['restart_file_path'])) {
            self::$config['restart_file_path'] = self::$config['data_path'] . '/queue_restart';
        }
    }

    /**
     * 获取配置值
     *
     * @param string $key 配置键
     * @param mixed $default 默认值
     * @return mixed
     */
    public static function get($key, $default = null)
    {
        if (empty(self::$config)) {
            self::init();
        }
        
        return self::$config[$key] ?? $default;
    }

    /**
     * 设置配置值
     *
     * @param string $key 配置键
     * @param mixed $value 配置值
     * @return void
     */
    public static function set($key, $value)
    {
        if (empty(self::$config)) {
            self::init();
        }
        
        self::$config[$key] = $value;
    }

    /**
     * 获取数据路径
     *
     * @return string
     */
    public static function getDataPath()
    {
        return self::get('data_path');
    }

    /**
     * 获取日志路径
     *
     * @return string
     */
    public static function getLogPath()
    {
        return self::get('log_path');
    }

    /**
     * 获取失败任务日志路径
     *
     * @return string
     */
    public static function getFailedLogPath()
    {
        return self::get('failed_log_path');
    }

    /**
     * 获取重启文件路径
     *
     * @return string
     */
    public static function getRestartFilePath()
    {
        return self::get('restart_file_path');
    }

    /**
     * 获取默认数据路径
     *
     * @return string
     */
    private static function getDefaultDataPath()
    {
        // 优先使用环境变量
        $envPath = getenv('QUEUE_DATA_PATH');
        if ($envPath && is_dir($envPath)) {
            return $envPath;
        }
        

        
        // 使用包根目录下的data目录
        $packageRoot = dirname(dirname(__DIR__));
        return $packageRoot . '/data';
    }

    /**
     * 确保目录存在
     *
     * @param string $path 目录路径
     * @return bool
     */
    public static function ensureDirectoryExists($path)
    {
        if (!is_dir($path)) {
            return mkdir($path, 0755, true);
        }
        return true;
    }
}