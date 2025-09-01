<?php

namespace Yng\PhpQueue;

use Yng\PhpQueue\Contracts\QueueInterface;
use Yng\PhpQueue\Contracts\DriverInterface;
use Yng\PhpQueue\Jobs\Job;

/**
 * 队列管理器
 */
class Queue implements QueueInterface
{
    /**
     * 队列驱动
     *
     * @var DriverInterface
     */
    protected $driver;

    /**
     * 默认队列名称
     *
     * @var string
     */
    protected $defaultQueue;

    /**
     * 构造函数
     *
     * @param DriverInterface $driver 队列驱动
     * @param string $defaultQueue 默认队列名称
     */
    public function __construct(DriverInterface $driver, $defaultQueue = 'default')
    {
        $this->driver = $driver;
        $this->defaultQueue = $defaultQueue;
    }

    /**
     * 推送任务到队列
     *
     * @param string $job 任务类名或任务名称
     * @param array $data 任务数据
     * @param string $queue 队列名称
     * @return mixed
     */
    public function push($job, $data = [], $queue = null)
    {
        $queue = $queue ?: $this->defaultQueue;
        $payload = $this->createPayload($job, $data, $queue);
        
        return $this->driver->push($queue, $payload);
    }

    /**
     * 延迟推送任务到队列
     *
     * @param int $delay 延迟秒数
     * @param string $job 任务类名或任务名称
     * @param array $data 任务数据
     * @param string $queue 队列名称
     * @return mixed
     */
    public function later($delay, $job, $data = [], $queue = null)
    {
        $queue = $queue ?: $this->defaultQueue;
        $payload = $this->createPayload($job, $data, $queue);
        
        return $this->driver->push($queue, $payload, $delay);
    }

    /**
     * 从队列中取出任务
     *
     * @param string $queue 队列名称
     * @return mixed
     */
    public function pop($queue = null)
    {
        $queue = $queue ?: $this->defaultQueue;
        
        return $this->driver->pop($queue);
    }

    /**
     * 获取队列大小
     *
     * @param string $queue 队列名称
     * @return int
     */
    public function size($queue = null)
    {
        $queue = $queue ?: $this->defaultQueue;
        
        return $this->driver->size($queue);
    }

    /**
     * 清空队列
     *
     * @param string $queue 队列名称
     * @return bool
     */
    public function clear($queue = null)
    {
        $queue = $queue ?: $this->defaultQueue;
        
        return $this->driver->clear($queue);
    }

    /**
     * 创建任务载荷
     *
     * @param string $job 任务类名或任务名称
     * @param array $data 任务数据
     * @param string $queue 队列名称
     * @return string
     */
    protected function createPayload($job, $data, $queue)
    {
        $payload = [
            'job' => $job,
            'data' => $data,
            'queue' => $queue,
            'id' => $this->generateJobId(),
            'attempts' => 0,
            'created_at' => time()
        ];

        // 如果是Job类实例，序列化它
        if (is_object($job) && $job instanceof Job) {
            $serialized = $job->serialize();
            // 保留原来的job字段，使用job_class作为类名
            $payload['job'] = $serialized['job_class'];
            $payload = array_merge($payload, $serialized);
        }

        return json_encode($payload);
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
     * 获取队列驱动
     *
     * @return DriverInterface
     */
    public function getDriver()
    {
        return $this->driver;
    }

    /**
     * 设置队列驱动
     *
     * @param DriverInterface $driver
     * @return $this
     */
    public function setDriver(DriverInterface $driver)
    {
        $this->driver = $driver;
        return $this;
    }

    /**
     * 获取默认队列名称
     *
     * @return string
     */
    public function getDefaultQueue()
    {
        return $this->defaultQueue;
    }

    /**
     * 设置默认队列名称
     *
     * @param string $defaultQueue
     * @return $this
     */
    public function setDefaultQueue($defaultQueue)
    {
        $this->defaultQueue = $defaultQueue;
        return $this;
    }
}