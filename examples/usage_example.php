<?php

/**
 * PhpQueue 队列使用示例
 * 
 * 本文件展示了如何在项目中使用队列系统
 * 版本: v1.0.0
 */

// 1. 引入队列包
require_once __DIR__ . '/../src/autoload.php';
require_once __DIR__ . '/SendEmailJob.php';

use Yng\PhpQueue\QueuePackage;
use Yng\PhpQueue\QueueServiceProvider;

echo "=== PhpQueue v1.0.0 队列使用示例 ===\n\n";

// 2. 初始化队列服务
echo "1. 初始化队列服务...\n";

try {
    // 方式1: 使用默认配置初始化
    QueuePackage::initWithDefaults();
    echo "✅ 队列服务初始化完成（使用默认配置）！\n";
    
    // 方式2: 指定数据目录初始化
    // QueuePackage::initWithDefaults('/custom/data/path');
    
    // 方式3: 从环境变量初始化
    // QueuePackage::initFromEnv();
    
    // 方式4: 使用自定义配置
    /*
    $customConfig = [
        'connections' => [
            'redis' => [
                'driver' => 'redis',
                'host' => '127.0.0.1',
                'port' => 6379,
                'database' => 0,
                'prefix' => 'my_queue:',
            ]
        ]
    ];
    QueuePackage::init($customConfig);
    */
    
} catch (Exception $e) {
    echo "❌ 初始化失败: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n";

// 3. 基本队列操作示例
echo "2. 基本队列操作示例...\n";

try {
    // 获取队列管理器
    $queueManager = QueuePackage::getQueueManager();
    
    // 获取默认队列连接
    $defaultQueue = $queueManager->getQueue();
    
    // 获取指定队列
    $emailQueue = $queueManager->getQueue('redis', 'emails');
    
    echo "✅ 队列实例创建成功！\n";
    
    // 查看队列大小
    echo "默认队列大小: " . $defaultQueue->size() . "\n";
    echo "邮件队列大小: " . $emailQueue->size() . "\n\n";
    
} catch (Exception $e) {
    echo "❌ 错误: " . $e->getMessage() . "\n\n";
}

// 4. 添加任务到队列
echo "3. 添加任务到队列...\n";

try {
    // 创建邮件任务
    $emailJob1 = new SendEmailJob(
        'user@example.com',
        '欢迎注册',
        '<h1>欢迎您注册我们的网站！</h1><p>感谢您的加入。</p>'
    );
    
    // 推送到邮件队列
    $emailQueue->push($emailJob1);
    echo "✅ 邮件任务1添加成功，ID: {$emailJob1->getJobId()}\n";
    
    // 创建另一个邮件任务
    $emailJob2 = new SendEmailJob(
        'admin@example.com',
        '系统通知',
        '<p>这是一条系统通知消息。</p>'
    );
    
    // 推送到默认队列
    $defaultQueue->push($emailJob2);
    echo "✅ 邮件任务2添加成功，ID: {$emailJob2->getJobId()}\n";
    
    // 延迟任务
    $emailJob3 = new SendEmailJob(
        'user2@example.com',
        '延迟邮件',
        '<p>这是一封延迟60秒发送的邮件。</p>'
    );
    
    $emailQueue->later(60, $emailJob3);
    echo "✅ 延迟任务添加成功，ID: {$emailJob3->getJobId()}（60秒后执行）\n\n";
    
} catch (Exception $e) {
    echo "❌ 添加任务失败: " . $e->getMessage() . "\n\n";
}

// 5. 查看队列状态
echo "4. 查看队列状态...\n";

try {
    echo "默认队列大小: " . $defaultQueue->size() . "\n";
    echo "邮件队列大小: " . $emailQueue->size() . "\n";
    
    // 获取连接信息
    $connections = $queueManager->getConnections();
    echo "活跃连接数: " . count($connections) . "\n";
    
    // 显示配置信息
    // $config = $queueManager->getConfig('redis');
    // echo "Redis配置: {$config['host']}:{$config['port']}\n";
    // echo "队列前缀: {$config['prefix']}\n\n";
    
} catch (Exception $e) {
    echo "❌ 获取状态失败: " . $e->getMessage() . "\n\n";
}

// 6. 手动处理任务（演示）
echo "5. 手动处理任务（演示）...\n";

try {
    // 注意：在生产环境中，应该使用命令行工具来处理任务
    // 这里只是演示如何手动处理一个任务
    
    $worker = QueuePackage::getWorker();
    
    // 处理一个任务
    $processed = $worker->processNextJob('default');
    
    if ($processed) {
        echo "✅ 成功处理了一个任务\n";
    } else {
        echo "ℹ️ 没有待处理的任务\n";
    }
    
} catch (Exception $e) {
    echo "❌ 处理任务失败: " . $e->getMessage() . "\n";
}

echo "\n=== 示例完成 ===\n\n";

// 7. 命令行使用说明
echo "6. 命令行使用说明:\n";
echo "\n要启动队列工作进程，请在命令行中运行：\n";
echo "php " . __DIR__ . "/../bin/phpqueue work --queue=emails\n";
echo "\n其他可用命令：\n";
echo "- php bin/phpqueue work                    # 处理默认队列\n";
echo "- php bin/phpqueue work --queue=emails    # 处理邮件队列\n";
echo "- php bin/phpqueue work --daemon          # 守护进程模式\n";
echo "- php bin/phpqueue status                 # 查看队列状态\n";
echo "- php bin/phpqueue restart               # 重启工作进程\n";
echo "- php bin/phpqueue work --help           # 查看帮助\n\n";

// 8. 集成到现有项目的建议
echo "7. 集成到现有项目的建议:\n";
echo "\n在您的项目入口文件（如 index.php）中添加：\n";
echo "```php\n";
echo "require_once 'queue/src/autoload.php';\n";
echo "use Yng\\PhpQueue\\Queue\\QueuePackage;\n";
echo "\n";
echo "// 使用默认配置初始化\n";
echo "QueuePackage::initWithDefaults();\n";
echo "\n";
echo "// 或者从环境变量初始化\n";
echo "// QueuePackage::initFromEnv();\n";
echo "```\n\n";

echo "然后就可以在项目的任何地方使用队列功能：\n";
echo "```php\n";
echo "// 获取队列管理器\n";
echo "\$queueManager = QueuePackage::getQueueManager();\n";
echo "\$queue = \$queueManager->connection();\n";
echo "\n";
echo "// 创建并推送任务\n";
echo "\$job = new SendEmailJob(\$user['email'], '注册成功', '欢迎注册！');\n";
echo "\$queue->push(\$job);\n";
echo "\n";
echo "// 延迟任务\n";
echo "\$cleanupJob = new CleanupJob();\n";
echo "\$queue->later(3600, \$cleanupJob);\n";
echo "```\n\n";

// 9. 配置说明
echo "8. 配置说明:\n";
echo "\n队列包支持以下配置方式（按优先级排序）：\n";
echo "1. 环境变量配置（推荐）\n";
echo "2. 配置文件 (config/queue.php)\n";
echo "3. 代码中传入的配置数组\n";
echo "\n环境变量示例：\n";
echo "```env\n";
echo "REDIS_HOST=127.0.0.1\n";
echo "REDIS_PORT=6379\n";
echo "REDIS_PASSWORD=\n";
echo "REDIS_QUEUE_DB=0\n";
echo "REDIS_QUEUE_PREFIX=queue:\n";
echo "```\n\n";



echo "=== 使用示例结束 ===\n";

?>