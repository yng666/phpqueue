<?php

/**
 * Yng\PhpQueue 包自动加载文件
 * 当不使用 Composer 时，可以直接引入此文件来加载包
 */

// 防止重复加载
if (defined('YNG_PHPQUEUE_AUTOLOAD_LOADED')) {
    return;
}

define('YNG_PHPQUEUE_AUTOLOAD_LOADED', true);

/**
 * 自动加载函数
 *
 * @param string $className 类名
 * @return bool
 */
function yng_phpqueue_autoload($className)
{
    // 处理 Yng\PhpQueue 命名空间的类
    $prefix = 'Yng\\PhpQueue\\';
    $baseDir = __DIR__ . '/';
    
    // 检查类是否使用了命名空间前缀
    $len = strlen($prefix);
    if (strncmp($prefix, $className, $len) !== 0) {
        return false;
    }
    
    // 获取相对类名
    $relativeClass = substr($className, $len);
    
    // 直接处理相对类名，不需要特殊处理
    
    // 将命名空间分隔符替换为目录分隔符，并添加 .php 后缀
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    // 如果文件存在，则引入它
    if (file_exists($file)) {
        require $file;
        return true;
    }
    
    return false;
}

// 注册自动加载函数
spl_autoload_register('yng_phpqueue_autoload');

/**
 * jobs命名空间自动加载函数
 *
 * @param string $className 类名
 * @return bool
 */
function jobs_autoload($className)
{
    // 处理 jobs 命名空间的类
    $prefix = 'jobs\\';
    $baseDir = dirname(dirname(__DIR__)) . '/jobs/';
    
    // 检查类是否使用了命名空间前缀
    $len = strlen($prefix);
    if (strncmp($prefix, $className, $len) !== 0) {
        return false;
    }
    
    // 获取相对类名
    $relativeClass = substr($className, $len);
    
    // 将命名空间分隔符替换为目录分隔符，并添加 .php 后缀
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    // 如果文件存在，则引入它
    if (file_exists($file)) {
        require $file;
        return true;
    }
    
    return false;
}

// 注册jobs命名空间自动加载函数
spl_autoload_register('jobs_autoload');

// 预加载核心类
require_once __DIR__ . '/Config/ConfigManager.php';
require_once __DIR__ . '/QueuePackage.php';

// 如果存在 Composer 的自动加载文件，也加载它（用于依赖管理）
$composerAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($composerAutoload)) {
    require_once $composerAutoload;
}

// 定义一些便捷函数
if (!function_exists('queue_init')) {
    /**
     * 快速初始化队列包
     *
     * @param array $config 配置数组
     * @param string|null $dataPath 数据目录路径
     * @return void
     */
    function queue_init(array $config = [], $dataPath = null)
    {
        if ($dataPath) {
            $config['data_path'] = $dataPath;
        }
        
        Yng\PhpQueue\QueuePackage::init($config);
    }
}

if (!function_exists('queue_manager')) {
    /**
     * 获取队列管理器实例
     *
     * @param array $config 配置数组
     * @return Yng\PhpQueue\QueueManager
     */
    function queue_manager(array $config = [])
    {
        return Yng\PhpQueue\QueuePackage::getQueueManager($config);
    }
}

if (!function_exists('queue_worker')) {
    /**
     * 获取工作进程实例
     *
     * @param Yng\PhpQueue\QueueManager|null $queueManager 队列管理器
     * @return Yng\PhpQueue\Worker
     */
    function queue_worker($queueManager = null)
    {
        return Yng\PhpQueue\QueuePackage::getWorker($queueManager);
    }
}

if (!function_exists('queue_push')) {
    /**
     * 推送任务到队列
     *
     * @param mixed $job 任务实例或类名
     * @param array $data 任务数据
     * @param string $queue 队列名称
     * @return string 任务ID
     */
    function queue_push($job, array $data = [], $queue = 'default')
    {
        $queueManager = queue_manager();
        $queueInstance = $queueManager->getQueue('redis', $queue);
        
        if (is_string($job)) {
            $job = new $job($data);
        }
        
        return $queueInstance->push($job);
    }
}

if (!function_exists('queue_later')) {
    /**
     * 延迟推送任务到队列
     *
     * @param int $delay 延迟时间（秒）
     * @param mixed $job 任务实例或类名
     * @param array $data 任务数据
     * @param string $queue 队列名称
     * @return string 任务ID
     */
    function queue_later($delay, $job, array $data = [], $queue = 'default')
    {
        $queueManager = queue_manager();
        $queueInstance = $queueManager->getQueue('redis', $queue);
        
        if (is_string($job)) {
            $job = new $job($data);
        }
        
        return $queueInstance->later($delay, $job);
    }
}