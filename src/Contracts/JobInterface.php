<?php

namespace Yng\PhpQueue\Contracts;

/**
 * 任务接口
 */
interface JobInterface
{
    /**
     * 执行任务
     *
     * @param array $data 任务数据
     * @return mixed
     */
    public function handle($data = []);

    /**
     * 任务失败时的处理
     *
     * @param array $data 任务数据
     * @param \Exception $exception 异常信息
     * @return void
     */
    public function failed($data = [], $exception = null);

    /**
     * 获取任务最大重试次数
     *
     * @return int
     */
    public function getMaxTries();

    /**
     * 获取任务超时时间（秒）
     *
     * @return int
     */
    public function getTimeout();

    /**
     * 获取任务延迟时间（秒）
     *
     * @return int
     */
    public function getDelay();
}