<?php

/**
 * PhpQueue 基本使用示例
 * 演示如何在项目中集成和使用队列包
 */

// 引入自动加载文件
require_once __DIR__ . '/../src/autoload.php';

use Yng\PhpQueue\QueuePackage;
use Yng\PhpQueue\Jobs\Job;

// 示例任务类
class ExampleJob extends Job
{
    protected $message;
    protected $userId;
    
    public function __construct($message, $userId = null)
    {
        $this->message = $message;
        $this->userId = $userId;
    }
    
    public function handle($data = [])
    {
        echo "Processing job: {$this->message}\n";
        
        if ($this->userId) {
            echo "For user ID: {$this->userId}\n";
        }
        
        // 模拟一些处理时间
        sleep(1);
        
        echo "Log: Job completed: {$this->message}\n";
        
        echo "Job completed successfully!\n";
    }
    
    public function failed($data = [], $exception = null)
    {
        echo "Job failed: {$this->message}\n";
        if ($exception) {
            echo "Error: " . $exception->getMessage() . "\n";
        }
        
        echo "Log: Job failed: {$this->message}, Error: " . ($exception ? $exception->getMessage() : 'Unknown error') . "\n";
    }
}

// 邮件发送任务示例
class SendEmailJob extends Job
{
    protected $email;
    protected $subject;
    protected $content;
    
    public function __construct($data = [])
    {
        parent::__construct($data);
        $this->email = $data['email'] ?? '';
        $this->subject = $data['subject'] ?? '';
        $this->content = $data['content'] ?? '';
    }
    
    public function handle($data = [])
    {
        echo "Sending email to: {$this->email}\n";
        echo "Subject: {$this->subject}\n";
        echo "Content: {$this->content}\n";
        
        // 这里可以集成真实的邮件发送逻辑
        // mail($this->email, $this->subject, $this->content);
        
        echo "Log: Email sent to {$this->email}\n";
        
        echo "Email sent successfully!\n";
    }
    
    public function failed($data = [], $exception = null)
    {
        echo "Email sending failed to: {$this->email}\n";
        if ($exception) {
            echo "Error: " . $exception->getMessage() . "\n";
        }
        
        echo "Log: Email failed to {$this->email}: " . ($exception ? $exception->getMessage() : 'Unknown error') . "\n";
    }
}

// 数据处理任务示例
class ProcessDataJob extends Job
{
    protected $data;
    public $tries = 3; // 最大重试次数
    
    public function __construct($data = [])
    {
        parent::__construct($data);
        $this->data = $data['data'] ?? [];
    }
    
    public function handle($data = [])
    {
        echo "Processing data: " . json_encode($this->data) . "\n";
        
        // 模拟可能失败的操作
        if (rand(1, 10) > 8) {
            throw new \Exception('Random processing failure');
        }
        
        // 处理数据逻辑
        $result = array_map('strtoupper', $this->data);
        
        echo "Processed result: " . json_encode($result) . "\n";
        
        echo "Log: Data processed successfully\n";
    }
    
    public function failed($data = [], $exception = null)
    {
        echo "Data processing failed\n";
        if ($exception) {
            echo "Error: " . $exception->getMessage() . "\n";
        }
        
        echo "Log: Data processing failed: " . ($exception ? $exception->getMessage() : 'Unknown error') . "\n";
    }
}

echo "=== PhpQueue Basic Usage Example ===\n\n";

try {
    // 1. 初始化队列包
    echo "1. Initializing queue package...\n";
    
    // 使用默认配置初始化（数据将存储在 queue/data 目录）
    QueuePackage::initWithDefaults(__DIR__ . '/../data');
    
    // 或者使用自定义配置
    // QueuePackage::init([
    //     'data_path' => '/custom/path/to/data',
    //     'log_path' => '/custom/path/to/logs'
    // ]);
    
    echo "Queue package initialized successfully!\n\n";
    
    // 2. 获取队列管理器和队列实例
    echo "2. Getting queue manager...\n";
    
    $queueManager = QueuePackage::getQueueManager();
    $queue = $queueManager->getQueue('redis', 'default');
    
    echo "Queue manager ready!\n\n";
    
    // 3. 推送任务到队列
    echo "3. Pushing jobs to queue...\n";
    
    // 推送简单任务
    $job1 = new ExampleJob('Hello World', 123);
    $jobId1 = $queue->push($job1);
    echo "Pushed job 1 with ID: {$jobId1}\n";
    
    // 推送邮件任务到指定队列
    $job2 = new SendEmailJob([
        'email' => 'user@example.com',
        'subject' => 'Welcome',
        'content' => 'Thank you for joining!'
    ]);
    $jobId2 = $queue->push($job2, 'emails');
    echo "Pushed email job with ID: {$jobId2}\n";
    
    // 推送数据处理任务
    $job3 = new ProcessDataJob([
        'data' => ['apple', 'banana', 'cherry']
    ]);
    $jobId3 = $queue->push($job3, 'data-processing');
    echo "Pushed data processing job with ID: {$jobId3}\n";
    
    // 延迟任务（5秒后执行）
    $job4 = new ExampleJob('Delayed task', 456);
    $jobId4 = $queue->later(5, $job4);
    echo "Pushed delayed job with ID: {$jobId4}\n\n";
    
    // 4. 使用便捷函数推送任务
    echo "4. Using helper functions...\n";
    
    // 使用便捷函数推送任务
    $jobId5 = queue_push(new ExampleJob('Using helper function'));
    echo "Pushed job using helper function with ID: {$jobId5}\n";
    
    // 使用便捷函数推送延迟任务
    $jobId6 = queue_later(3, new ExampleJob('Delayed helper task'));
    echo "Pushed delayed job using helper function with ID: {$jobId6}\n\n";
    
    // 5. 处理队列任务
    echo "5. Processing queue jobs...\n";
    echo "Note: In a real application, you would run the worker in a separate process.\n";
    echo "Command: php queue/bin/queue work\n\n";
    
    // 获取工作进程（在实际应用中，这通常在单独的进程中运行）
    $worker = QueuePackage::getWorker();
    
    // 处理默认队列的一个任务
    echo "Processing one job from default queue...\n";
    $worker->processNextJob('default');
    
    echo "\nProcessing one job from emails queue...\n";
    $worker->processNextJob('emails');
    
    echo "\nProcessing one job from data-processing queue...\n";
    $worker->processNextJob('data-processing');
    
    echo "\n=== Example completed successfully! ===\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n=== Additional Information ===\n";
echo "- Check the data/log directory for log files\n";
echo "- Failed jobs are logged in data/log/queue_failed.log\n";
echo "- Use 'php queue/bin/queue status' to check queue status\n";
echo "- Use 'php queue/bin/queue work' to start a worker process\n";
echo "- Use 'php queue/bin/queue restart' to restart workers\n";