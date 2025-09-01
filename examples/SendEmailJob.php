<?php

// 先加载接口
require_once __DIR__ . '/../src/Contracts/JobInterface.php';
// 再加载实现类
require_once __DIR__ . '/../src/Jobs/Job.php';

use Yng\PhpQueue\Jobs\Job;

/**
 * 发送邮件任务示例
 */
class SendEmailJob extends Job
{
    /**
     * 邮件数据
     *
     * @var array
     */
    protected $emailData;

    /**
     * 构造函数
     *
     * @param array $emailData 邮件数据
     */
    public function __construct($emailData = [])
    {
        parent::__construct($emailData);
        $this->emailData = $emailData;
        
        // 设置任务属性
        $this->maxTries = 3;
        $this->timeout = 30;
    }

    /**
     * 执行任务
     *
     * @param array $data 任务数据
     * @return void
     */
    public function handle($data = [])
    {
        $to = $this->emailData['to'] ?? '';
        $subject = $this->emailData['subject'] ?? '';
        $message = $this->emailData['message'] ?? '';
        $from = $this->emailData['from'] ?? 'noreply@example.com';
        
        // 验证必要参数
        if (empty($to) || empty($subject) || empty($message)) {
            throw new \InvalidArgumentException('Missing required email parameters');
        }
        
        // 模拟发送邮件
        $this->sendEmail($to, $subject, $message, $from);
        
        // 记录成功日志
        $this->logInfo("Email sent successfully to: {$to}");
    }

    /**
     * 任务失败处理
     *
     * @param array $data 任务数据
     * @param \Exception|null $exception 异常信息
     * @return void
     */
    public function failed($data = [], $exception = null)
    {
        $to = $this->emailData['to'] ?? 'unknown';
        $error = $exception ? $exception->getMessage() : 'Unknown error';
        
        // 记录失败日志
        $this->logError("Failed to send email to {$to}: {$error}");
        
        // 可以在这里添加失败通知逻辑
        // 例如：发送管理员通知、记录到数据库等
        
        parent::failed($data, $exception);
    }

    /**
     * 发送邮件
     *
     * @param string $to 收件人
     * @param string $subject 主题
     * @param string $message 内容
     * @param string $from 发件人
     * @return bool
     */
    private function sendEmail($to, $subject, $message, $from)
    {
        // 模拟邮件发送过程
        echo "模拟发送邮件：\n";
        echo "  收件人：{$to}\n";
        echo "  主题：{$subject}\n";
        echo "  内容：{$message}\n";
        echo "  发件人：{$from}\n";
        
        // 模拟可能的失败情况（10%概率失败）
        if (rand(1, 10) === 1) {
            throw new \Exception('SMTP server connection failed');
        }
        
        // 模拟发送延迟
        usleep(100000); // 0.1秒
        
        return true;
    }

    /**
     * 获取任务描述
     *
     * @return string
     */
    public function getDescription()
    {
        $to = $this->emailData['to'] ?? 'unknown';
        $subject = $this->emailData['subject'] ?? 'No subject';
        return "Send email to {$to}: {$subject}";
    }

    /**
     * 获取任务标签
     *
     * @return array
     */
    public function getTags()
    {
        return ['email', 'notification'];
    }

    /**
     * 记录信息日志
     *
     * @param string $message
     * @return void
     */
    private function logInfo($message)
    {
        echo "[INFO] " . date('Y-m-d H:i:s') . " - {$message}\n";
    }

    /**
     * 记录错误日志
     *
     * @param string $message
     * @return void
     */
    private function logError($message)
    {
        echo "[ERROR] " . date('Y-m-d H:i:s') . " - {$message}\n";
    }
}