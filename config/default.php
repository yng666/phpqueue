<?php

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
 * 默认队列配置文件
 * 这是一个通用的配置模板，可以在任何项目中使用
 */
return [
    // 默认队列连接
    'default' => env('QUEUE_CONNECTION', 'redis'),

    // 队列连接配置
    'connections' => [
        'redis' => [
            'driver' => 'redis',
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => env('REDIS_PORT', 6379),
            'password' => env('REDIS_PASSWORD', null),
            'database' => env('REDIS_QUEUE_DB', 0),
            'prefix' => env('REDIS_QUEUE_PREFIX', 'queue:'),
            'timeout' => env('REDIS_TIMEOUT', 60),
            'retry_after' => env('QUEUE_RETRY_AFTER', 90),
        ],
    ],

    // 失败任务配置
    'failed' => [
        'driver' => 'file',
        'path' => env('QUEUE_FAILED_LOG_PATH', null), // 如果为null，将使用ConfigManager的默认路径
    ],

    // 工作进程配置
    'worker' => [
        'sleep' => env('QUEUE_WORKER_SLEEP', 3),
        'timeout' => env('QUEUE_WORKER_TIMEOUT', 60),
        'memory' => env('QUEUE_WORKER_MEMORY', 128),
        'max_jobs' => env('QUEUE_WORKER_MAX_JOBS', 1000),
        'max_time' => env('QUEUE_WORKER_MAX_TIME', 3600),
        'force' => env('QUEUE_WORKER_FORCE', false),
        'stop_when_empty' => env('QUEUE_WORKER_STOP_WHEN_EMPTY', false),
    ],

    // 队列名称映射
    'queues' => [
        'default' => env('QUEUE_DEFAULT_NAME', 'default'),
        'emails' => env('QUEUE_EMAILS_NAME', 'emails'),
        'notifications' => env('QUEUE_NOTIFICATIONS_NAME', 'notifications'),
        'reports' => env('QUEUE_REPORTS_NAME', 'reports'),
    ],

    // 日志配置
    'logging' => [
        'enabled' => env('QUEUE_LOGGING_ENABLED', true),
        'level' => env('QUEUE_LOGGING_LEVEL', 'info'),
        'path' => env('QUEUE_LOGGING_PATH', null), // 如果为null，将使用ConfigManager的默认路径
        'max_files' => env('QUEUE_LOGGING_MAX_FILES', 30),
        'max_size' => env('QUEUE_LOGGING_MAX_SIZE', '10M'),
    ],

    // 监控配置
    'monitoring' => [
        'enabled' => env('QUEUE_MONITORING_ENABLED', false),
        'interval' => env('QUEUE_MONITORING_INTERVAL', 60),
        'thresholds' => [
            'queue_size' => env('QUEUE_MONITORING_QUEUE_SIZE_THRESHOLD', 100),
            'processing_time' => env('QUEUE_MONITORING_PROCESSING_TIME_THRESHOLD', 300),
            'memory_usage' => env('QUEUE_MONITORING_MEMORY_USAGE_THRESHOLD', 80),
        ],
    ],

    // 批处理配置
    'batching' => [
        'enabled' => env('QUEUE_BATCHING_ENABLED', false),
        'table' => env('QUEUE_BATCHING_TABLE', 'job_batches'),
        'timeout' => env('QUEUE_BATCHING_TIMEOUT', 600),
    ],

    // 任务序列化
    'serialization' => [
        'method' => env('QUEUE_SERIALIZATION_METHOD', 'json'), // json, serialize, igbinary
        'compression' => env('QUEUE_SERIALIZATION_COMPRESSION', false),
    ],

    // 加密配置
    'encryption' => [
        'enabled' => env('QUEUE_ENCRYPTION_ENABLED', false),
        'key' => env('QUEUE_ENCRYPTION_KEY', null),
        'cipher' => env('QUEUE_ENCRYPTION_CIPHER', 'AES-256-CBC'),
    ],

    // 重试配置
    'retry' => [
        'max_attempts' => env('QUEUE_MAX_ATTEMPTS', 3),
        'delay' => env('QUEUE_RETRY_DELAY', 0),
        'backoff' => env('QUEUE_RETRY_BACKOFF', 'exponential'), // linear, exponential, fixed
    ],
];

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