<?php

/**
 * 中文语言包 for PhpQueue
 */

return [
    '_info' => [
        'name' => 'Chinese',
        'native' => '中文',
        'code' => 'zh'
    ],
    
    'common' => [
        'yes' => '是',
        'no' => '否',
        'error' => '错误',
        'warning' => '警告',
        'info' => '信息',
        'success' => '成功',
        'failed' => '失败',
        'unknown' => '未知',
        'none' => '无',
        'all' => '全部',
        'total' => '总计',
        'status' => '状态',
        'time' => '时间',
        'name' => '名称',
        'count' => '数量',
        'version' => '版本'
    ],
    
    'queue' => [
        'title' => 'PhpQueue - PHP 队列管理工具',
        'description' => '强大而灵活的 PHP 队列管理系统',
        'worker' => [
            'starting' => '正在启动队列工作进程...',
            'started' => '队列工作进程启动成功',
            'stopping' => '正在停止队列工作进程...',
            'stopped' => '队列工作进程已停止',
            'restarting' => '正在重启队列工作进程...',
            'restarted' => '队列工作进程重启成功',
            'processing' => '正在处理任务: :job',
            'processed' => '任务处理成功: :job',
            'failed' => '任务处理失败: :job',
            'no_jobs' => '没有待处理的任务',
            'waiting' => '等待任务中...'
        ],
        'status' => [
            'title' => '队列状态',
            'queue_name' => '队列名称',
            'jobs_count' => '任务数量',
            'separator' => '------------------------------',
            'no_queues' => '未配置队列',
            'empty' => '所有队列都为空',
            'queue_information' => '队列信息',
            'time' => '时间',
            'total' => '总计',
            'failed_to_get_info' => '获取队列信息失败'
        ],
        'job' => [
            'created' => '任务已创建: :job',
            'dispatched' => '任务已分发到队列: :queue',
            'executing' => '正在执行任务: :job',
            'completed' => '任务已完成: :job',
            'failed' => '任务执行失败: :job',
            'retrying' => '正在重试任务: :job (第 :attempt 次尝试)',
            'max_attempts' => '任务超过最大重试次数: :job'
        ]
    ],
    
    'commands' => [
        'help' => [
            'usage' => '用法',
            'commands' => '可用命令',
            'options' => '选项',
            'examples' => '示例',
            'description' => [
                'work' => '开始处理队列中的任务',
                'restart' => '在当前任务完成后重启队列工作进程',
                'status' => '显示队列工作进程和任务的状态',
                'lang' => '切换界面语言',
                'help' => '显示此帮助信息',
                'version' => '显示版本信息'
            ]
        ],
        'work' => [
            'once_description' => '处理一个任务后退出',
            'queue_description' => '指定要处理的队列',
            'timeout_description' => '任务超时时间（秒）',
            'memory_description' => '内存限制（MB）',
            'sleep_description' => '无任务时的休眠时间'
        ],
        'lang' => [
            'current' => '当前语言：:language (:native)',
            'available' => '可用语言',
            'switched' => '语言已切换到：:language',
            'invalid' => '无效的语言：:language',
            'usage' => '用法：phpqueue lang [语言代码]',
            'config_saved' => '语言配置已保存',
            'current_language' => '当前语言',
            'available_languages' => '可用语言'
        ]
    ],
    
    'examples' => [
        'start_worker' => '启动队列工作进程',
        'process_once' => '处理一个任务后退出',
        'show_status' => '显示队列状态',
        'switch_chinese' => '切换到中文',
        'switch_english' => '切换到英文'
    ],
    
    'errors' => [
        'php_not_found' => '在 PATH 中未找到 PHP',
        'script_not_found' => '未找到队列脚本',
        'permission_denied' => '权限被拒绝',
        'config_not_found' => '未找到配置文件',
        'invalid_config' => '无效的配置',
        'connection_failed' => '连接队列后端失败',
        'job_class_not_found' => '未找到任务类: :class',
        'invalid_job' => '无效的任务数据',
        'queue_not_found' => '未找到队列: :queue'
    ],
    
    'system' => [
        'os' => '操作系统',
        'php_version' => 'PHP 版本',
        'memory_usage' => '内存使用',
        'peak_memory' => '峰值内存',
        'execution_time' => '执行时间'
    ]
];