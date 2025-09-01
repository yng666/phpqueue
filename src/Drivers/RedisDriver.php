<?php

namespace Yng\PhpQueue\Drivers;

use Yng\PhpQueue\Contracts\DriverInterface;

/**
 * Redis队列驱动
 */
class RedisDriver implements DriverInterface
{
    /**
     * Redis连接实例
     *
     * @var \Redis
     */
    protected $redis;

    /**
     * 队列前缀
     *
     * @var string
     */
    protected $prefix;

    /**
     * 延迟队列前缀
     *
     * @var string
     */
    protected $delayPrefix;

    /**
     * 构造函数
     *
     * @param \Redis $redis Redis连接实例
     * @param string $prefix 队列前缀
     */
    public function __construct($redis, $prefix = 'queue:')
    {
        $this->redis = $redis;
        $this->prefix = $prefix;
        $this->delayPrefix = $prefix . 'delayed:';
    }

    /**
     * 推送任务到队列
     *
     * @param string $queue 队列名称
     * @param string $payload 任务载荷
     * @param int $delay 延迟时间
     * @return mixed
     */
    public function push($queue, $payload, $delay = 0)
    {
        if ($delay > 0) {
            return $this->later($queue, $payload, $delay);
        }

        return $this->redis->lpush($this->getQueueKey($queue), $payload);
    }

    /**
     * 延迟推送任务到队列
     *
     * @param string $queue 队列名称
     * @param string $payload 任务载荷
     * @param int $delay 延迟时间
     * @return mixed
     */
    protected function later($queue, $payload, $delay)
    {
        $score = time() + $delay;
        return $this->redis->zadd($this->getDelayedQueueKey($queue), $score, $payload);
    }

    /**
     * 从队列中取出任务
     *
     * @param string $queue 队列名称
     * @return mixed
     */
    public function pop($queue)
    {
        // 先处理延迟任务
        $this->migrateExpiredJobs($queue);

        // 从队列中取出任务
        $job = $this->redis->rpop($this->getQueueKey($queue));
        
        if ($job !== false) {
            return json_decode($job, true);
        }

        return null;
    }

    /**
     * 迁移过期的延迟任务
     *
     * @param string $queue 队列名称
     * @return void
     */
    protected function migrateExpiredJobs($queue)
    {
        $delayedKey = $this->getDelayedQueueKey($queue);
        $queueKey = $this->getQueueKey($queue);
        $now = time();

        // 获取所有过期的任务
        $jobs = $this->redis->zrangebyscore($delayedKey, 0, $now);
        
        if (!empty($jobs)) {
            // 将过期任务移动到正常队列
            foreach ($jobs as $job) {
                $this->redis->lpush($queueKey, $job);
                $this->redis->zrem($delayedKey, $job);
            }
        }
    }

    /**
     * 获取队列大小
     *
     * @param string $queue 队列名称
     * @return int
     */
    public function size($queue)
    {
        $normalSize = $this->redis->llen($this->getQueueKey($queue));
        $delayedSize = $this->redis->zcard($this->getDelayedQueueKey($queue));
        
        return $normalSize + $delayedSize;
    }

    /**
     * 清空队列
     *
     * @param string $queue 队列名称
     * @return bool
     */
    public function clear($queue)
    {
        $this->redis->del($this->getQueueKey($queue));
        $this->redis->del($this->getDelayedQueueKey($queue));
        
        return true;
    }

    /**
     * 删除任务
     *
     * @param string $queue 队列名称
     * @param mixed $job 任务
     * @return void
     */
    public function deleteJob($queue, $job)
    {
        // Redis驱动中，任务在pop时已经从队列中移除
        // 这里可以记录日志或做其他清理工作
    }

    /**
     * 释放任务回队列
     *
     * @param string $queue 队列名称
     * @param mixed $job 任务
     * @param int $delay 延迟时间
     * @return void
     */
    public function release($queue, $job, $delay = 0)
    {
        $payload = json_encode($job);
        $this->push($queue, $payload, $delay);
    }

    /**
     * 获取队列键名
     *
     * @param string $queue 队列名称
     * @return string
     */
    protected function getQueueKey($queue)
    {
        return $this->prefix . $queue;
    }

    /**
     * 获取延迟队列键名
     *
     * @param string $queue 队列名称
     * @return string
     */
    protected function getDelayedQueueKey($queue)
    {
        return $this->delayPrefix . $queue;
    }

    /**
     * 获取Redis连接实例
     *
     * @return \Redis
     */
    public function getRedis()
    {
        return $this->redis;
    }
}