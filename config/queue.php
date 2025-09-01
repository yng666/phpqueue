<?php

use Yng\PhpQueue\Config\ConfigManager;

/**
 * 环境变量辅助函数
 * 如果项目中没有定义env函数，这里提供一个简单的实现
 */
if (!function_exists('env')) {
    function env($key, $default = null)
    {
        $value = getenv($key);
        
        if ($value === false) {
            return $default;
        }
        
        // 处理布尔值
        if (in_array(strtolower($value), ['true', '1', 'yes', 'on'])) {
            return true;
        }
        
        if (in_array(strtolower($value), ['false', '0', 'no', 'off', 'null'])) {
            return false;
        }
        
        // 处理数字
        if (is_numeric($value)) {
            return strpos($value, '.') !== false ? (float) $value : (int) $value;
        }
        
        return $value;
    }
}

/**
 * 队列配置文件
 */
return [
    /*
    |--------------------------------------------------------------------------
    | 默认队列连接
    |--------------------------------------------------------------------------
    |
    | 这里配置默认使用的队列连接名称。当没有指定连接时，将使用此连接。
    |
    */
    'default' => env('QUEUE_CONNECTION', 'redis'),

    /*
    |--------------------------------------------------------------------------
    | 队列连接配置
    |--------------------------------------------------------------------------
    |
    | 这里配置各种队列连接的详细信息。每个连接可以使用不同的驱动和配置。
    |
    */
    'connections' => [
        'file' => [
            'driver' => 'file',
            'path' => ConfigManager::getDataPath(),
            'timeout' => env('QUEUE_TIMEOUT', 60),
            'retry_after' => env('QUEUE_RETRY_AFTER', 90),
        ],
        
        'redis' => [
            'driver' => 'redis',
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => env('REDIS_PORT', 6379),
            'password' => env('REDIS_PASSWORD', null),
            'database' => env('REDIS_DATABASE', 0),
            'prefix' => env('QUEUE_PREFIX', 'queue:'),
            'timeout' => env('QUEUE_TIMEOUT', 60),
            'retry_after' => env('QUEUE_RETRY_AFTER', 90),
            'block_for' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 任务重试配置
    |--------------------------------------------------------------------------
    |
    | 配置任务失败后的重试行为。
    |
    */
    'failed' => [
        'driver' => 'file',
        'path' => ConfigManager::getFailedLogPath(),
    ],

    /*
    |--------------------------------------------------------------------------
    | 工作进程配置
    |--------------------------------------------------------------------------
    |
    | 配置队列工作进程的默认行为。
    |
    */
    'worker' => [
        'sleep' => env('QUEUE_WORKER_SLEEP', 3),
        'timeout' => env('QUEUE_WORKER_TIMEOUT', 60),
        'memory' => env('QUEUE_WORKER_MEMORY', 128),
        'max_tries' => env('QUEUE_WORKER_MAX_TRIES', 3),
        'delay' => env('QUEUE_WORKER_DELAY', 0),
        'force' => env('QUEUE_WORKER_FORCE', false),
        'stop_when_empty' => env('QUEUE_WORKER_STOP_WHEN_EMPTY', false),
        'max_jobs' => env('QUEUE_WORKER_MAX_JOBS', 1000),
        'max_time' => env('QUEUE_WORKER_MAX_TIME', 3600),
        'rest' => env('QUEUE_WORKER_REST', 0),
    ],

    /*
    |--------------------------------------------------------------------------
    | 队列名称映射
    |--------------------------------------------------------------------------
    |
    | 定义常用的队列名称，便于在代码中使用。
    |
    */
    'queues' => [
        'default' => 'default',
        'high' => 'high',
        'low' => 'low',
        'emails' => 'emails',
        'notifications' => 'notifications',
        'reports' => 'reports',
        'cleanup' => 'cleanup',
    ],

    /*
    |--------------------------------------------------------------------------
    | 日志配置
    |--------------------------------------------------------------------------
    |
    | 配置队列相关的日志记录。
    |
    */
    'logging' => [
        'enabled' => env('QUEUE_LOGGING_ENABLED', true),
        'level' => env('QUEUE_LOGGING_LEVEL', 'info'),
        'path' => ConfigManager::getLogPath() . '/queue.log',
        'max_files' => env('QUEUE_LOGGING_MAX_FILES', 30),
        'max_size' => env('QUEUE_LOGGING_MAX_SIZE', '10M'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 监控配置
    |--------------------------------------------------------------------------
    |
    | 配置队列监控和统计功能。
    |
    */
    'monitoring' => [
        'enabled' => env('QUEUE_MONITORING_ENABLED', true),
        'stats_ttl' => env('QUEUE_STATS_TTL', 3600), // 统计数据TTL（秒）
        'metrics' => [
            'jobs_processed' => true,
            'jobs_failed' => true,
            'processing_time' => true,
            'memory_usage' => true,
            'queue_size' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 批处理配置
    |--------------------------------------------------------------------------
    |
    | 配置批处理任务的行为。
    |
    */
    'batching' => [
        'enabled' => env('QUEUE_BATCHING_ENABLED', false),
        'table' => 'job_batches',
        'driver' => 'redis',
    ],

    /*
    |--------------------------------------------------------------------------
    | 任务序列化
    |--------------------------------------------------------------------------
    |
    | 配置任务数据的序列化方式。
    |
    */
    'serialization' => [
        'driver' => env('QUEUE_SERIALIZATION', 'json'), // json, serialize
    ],

    /*
    |--------------------------------------------------------------------------
    | 加密配置
    |--------------------------------------------------------------------------
    |
    | 配置队列数据的加密（可选）。
    |
    */
    'encryption' => [
        'enabled' => env('QUEUE_ENCRYPTION_ENABLED', false),
        'key' => env('QUEUE_ENCRYPTION_KEY', null),
        'cipher' => env('QUEUE_ENCRYPTION_CIPHER', 'AES-256-CBC'),
    ],
];