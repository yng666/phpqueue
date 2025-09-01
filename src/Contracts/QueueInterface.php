<?php

namespace Yng\PhpQueue\Contracts;

/**
 * 队列接口
 */
interface QueueInterface
{
    /**
     * 推送任务到队列
     *
     * @param string $job 任务类名或任务名称
     * @param array $data 任务数据
     * @param string $queue 队列名称
     * @return mixed
     */
    public function push($job, $data = [], $queue = null);

    /**
     * 延迟推送任务到队列
     *
     * @param int $delay 延迟秒数
     * @param string $job 任务类名或任务名称
     * @param array $data 任务数据
     * @param string $queue 队列名称
     * @return mixed
     */
    public function later($delay, $job, $data = [], $queue = null);

    /**
     * 从队列中取出任务
     *
     * @param string $queue 队列名称
     * @return mixed
     */
    public function pop($queue = null);

    /**
     * 获取队列大小
     *
     * @param string $queue 队列名称
     * @return int
     */
    public function size($queue = null);

    /**
     * 清空队列
     *
     * @param string $queue 队列名称
     * @return bool
     */
    public function clear($queue = null);
}