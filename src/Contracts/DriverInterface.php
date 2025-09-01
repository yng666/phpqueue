<?php

namespace Yng\PhpQueue\Contracts;

/**
 * 队列驱动接口
 */
interface DriverInterface
{
    /**
     * 推送任务到队列
     *
     * @param string $queue 队列名称
     * @param string $payload 任务载荷
     * @param int $delay 延迟时间
     * @return mixed
     */
    public function push($queue, $payload, $delay = 0);

    /**
     * 从队列中取出任务
     *
     * @param string $queue 队列名称
     * @return mixed
     */
    public function pop($queue);

    /**
     * 获取队列大小
     *
     * @param string $queue 队列名称
     * @return int
     */
    public function size($queue);

    /**
     * 清空队列
     *
     * @param string $queue 队列名称
     * @return bool
     */
    public function clear($queue);

    /**
     * 删除任务
     *
     * @param string $queue 队列名称
     * @param mixed $job 任务
     * @return void
     */
    public function deleteJob($queue, $job);

    /**
     * 释放任务回队列
     *
     * @param string $queue 队列名称
     * @param mixed $job 任务
     * @param int $delay 延迟时间
     * @return void
     */
    public function release($queue, $job, $delay = 0);
}