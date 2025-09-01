<?php

namespace Yng\PhpQueue;

use Yng\PhpQueue\Contracts\QueueInterface;
use Yng\PhpQueue\Drivers\RedisDriver;

/**
 * 队列管理器
 */
class QueueManager
{
    /**
     * 队列实例缓存
     *
     * @var array
     */
    protected static $instances = [];

    /**
     * 默认配置
     *
     * @var array
     */
    protected $config = [
        'default' => 'redis',
        'connections' => [
            'redis' => [
                'driver' => 'redis',
                'host' => '127.0.0.1',
                'port' => 6379,
                'password' => null,
                'database' => 0,
                'prefix' => 'queue:',
                'timeout' => 60,
                'retry_after' => 90,
            ]
        ]
    ];

    /**
     * 构造函数
     *
     * @param array $config 配置数组
     */
    public function __construct($config = [])
    {
        if (!empty($config)) {
            $this->config = array_merge($this->config, $config);
        }
    }



    /**
     * 获取队列实例
     *
     * @param string|null $connection 连接名称
     * @param string|null $queue 队列名称
     * @return QueueInterface
     */
    public function getQueue($connection = null, $queue = null)
    {
        $connection = $connection ?: $this->config['default'];
        $queue = $queue ?: 'default';
        
        $key = $connection . ':' . $queue;
        
        if (!isset(static::$instances[$key])) {
            static::$instances[$key] = $this->createQueue($connection, $queue);
        }
        
        return static::$instances[$key];
    }

    /**
     * 创建队列实例
     *
     * @param string $connection 连接名称
     * @param string $queue 队列名称
     * @return QueueInterface
     * @throws \InvalidArgumentException
     */
    protected function createQueue($connection, $queue)
    {
        if (!isset($this->config['connections'][$connection])) {
            throw new \InvalidArgumentException("Queue connection [{$connection}] not configured.");
        }
        
        $config = $this->config['connections'][$connection];
        $driver = $this->createDriver($config);
        
        return new Queue($driver, $queue);

    }

    /**
     * 创建驱动实例
     *
     * @param array $config 配置数组
     * @return \Yng\PhpQueue\Contracts\DriverInterface
     * @throws \InvalidArgumentException
     */
    protected function createDriver($config)
    {
        $driver = $config['driver'] ?? 'redis';
        
        switch ($driver) {
            case 'redis':
                return $this->createRedisDriver($config);
            default:
                throw new \InvalidArgumentException("Unsupported queue driver [{$driver}].");
        }
    }

    /**
     * 创建Redis驱动
     *
     * @param array $config 配置数组
     * @return RedisDriver
     */
    protected function createRedisDriver($config)
    {
        // 获取队列前缀
        $prefix = isset($config['prefix']) ? $config['prefix'] : 'queue:';
        
        // 否则创建新的Redis连接
        $redis = new \Redis();
        $redis->connect($config['host'], $config['port']);
        
        if (!empty($config['password'])) {
            $redis->auth($config['password']);
        }
        
        if (isset($config['database'])) {
            $redis->select($config['database']);
        }
        
        return new RedisDriver($redis, $prefix);
    }

    /**
     * 获取配置
     *
     * @param string|null $key 配置键
     * @return mixed
     */
    public function getConfig($key = null)
    {
        if ($key === null) {
            return $this->config;
        }
        
        return $this->config[$key] ?? null;
    }

    /**
     * 设置配置
     *
     * @param string|array $key 配置键或配置数组
     * @param mixed $value 配置值
     * @return void
     */
    public function setConfig($key, $value = null)
    {
        if (is_array($key)) {
            $this->config = array_merge($this->config, $key);
        } else {
            $this->config[$key] = $value;
        }
    }

    /**
     * 清除实例缓存
     *
     * @return void
     */
    public static function clearInstances()
    {
        static::$instances = [];
    }

    /**
     * 获取所有连接名称
     *
     * @return array
     */
    public function getConnections()
    {
        return array_keys($this->config['connections']);
    }

    /**
     * 添加连接配置
     *
     * @param string $name 连接名称
     * @param array $config 连接配置
     * @return void
     */
    public function addConnection($name, $config)
    {
        $this->config['connections'][$name] = $config;
    }

    /**
     * 移除连接配置
     *
     * @param string $name 连接名称
     * @return void
     */
    public function removeConnection($name)
    {
        unset($this->config['connections'][$name]);
        
        // 清除相关实例缓存
        foreach (static::$instances as $key => $instance) {
            if (strpos($key, $name . ':') === 0) {
                unset(static::$instances[$key]);
            }
        }
    }
}