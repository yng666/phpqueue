<?php

namespace Yng\PhpQueue\Jobs;

/**
 * 测试任务类
 */
class TestJob extends Job
{
    /**
     * 处理任务
     *
     * @param array $data 任务数据
     * @return mixed
     */
    public function handle($data = [])
    {
        // 这里是任务的实际处理逻辑
        echo "Processing test job with data: " . json_encode($data) . "\n";
        
        // 模拟一些处理工作
        sleep(1);
        
        echo "Test job completed successfully!\n";
        
        return true;
    }
}