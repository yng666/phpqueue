<?php

/**
 * English Language Pack for PhpQueue
 */

return [
    '_info' => [
        'name' => 'English',
        'native' => 'English',
        'code' => 'en'
    ],
    
    'common' => [
        'yes' => 'Yes',
        'no' => 'No',
        'error' => 'Error',
        'warning' => 'Warning',
        'info' => 'Info',
        'success' => 'Success',
        'failed' => 'Failed',
        'unknown' => 'Unknown',
        'none' => 'None',
        'all' => 'All',
        'total' => 'Total',
        'status' => 'Status',
        'time' => 'Time',
        'name' => 'Name',
        'count' => 'Count',
        'version' => 'Version'
    ],
    
    'queue' => [
        'title' => 'PhpQueue - PHP Queue Management Tool',
        'description' => 'A powerful and flexible PHP queue management system',
        'worker' => [
            'starting' => 'Starting queue worker...',
            'started' => 'Queue worker started successfully',
            'stopping' => 'Stopping queue worker...',
            'stopped' => 'Queue worker stopped',
            'restarting' => 'Restarting queue worker...',
            'restarted' => 'Queue worker restarted successfully',
            'processing' => 'Processing job: :job',
            'processed' => 'Job processed successfully: :job',
            'failed' => 'Job failed: :job',
            'no_jobs' => 'No jobs to process',
            'waiting' => 'Waiting for jobs...'
        ],
        'status' => [
            'title' => 'Queue Status',
            'queue_name' => 'Queue Name',
            'jobs_count' => 'Jobs Count',
            'separator' => '------------------------------',
            'no_queues' => 'No queues configured',
            'empty' => 'All queues are empty',
            'queue_information' => 'Queue Information',
            'time' => 'Time',
            'total' => 'Total',
            'failed_to_get_info' => 'Failed to get queue information'
        ],
        'job' => [
            'created' => 'Job created: :job',
            'dispatched' => 'Job dispatched to queue: :queue',
            'executing' => 'Executing job: :job',
            'completed' => 'Job completed: :job',
            'failed' => 'Job failed: :job',
            'retrying' => 'Retrying job: :job (attempt :attempt)',
            'max_attempts' => 'Job exceeded max attempts: :job'
        ]
    ],
    
    'commands' => [
        'help' => [
            'usage' => 'Usage',
            'commands' => 'Available commands',
            'options' => 'Options',
            'examples' => 'Examples',
            'description' => [
                'work' => 'Start processing jobs on the queue',
                'restart' => 'Restart queue worker daemons after their current job',
                'status' => 'Display the status of queue workers and jobs',
                'help' => 'Display this help message',
                'version' => 'Display version information',
                'lang' => 'Switch interface language'
            ]
        ],
        'work' => [
            'once_description' => 'Process one job and exit',
            'queue_description' => 'Specify the queue to work on',
            'timeout_description' => 'Job timeout in seconds',
            'memory_description' => 'Memory limit in MB',
            'sleep_description' => 'Sleep time when no jobs available'
        ],
        'lang' => [
            'current' => 'Current language: :language (:native)',
            'available' => 'Available languages',
            'switched' => 'Language switched to: :language',
            'invalid' => 'Invalid language: :language',
            'usage' => 'Usage: phpqueue lang [language_code]',
            'config_saved' => 'Language configuration saved',
            'current_language' => 'Current language',
            'available_languages' => 'Available languages'
        ]
    ],
    
    'examples' => [
        'start_worker' => 'Start queue worker',
        'process_once' => 'Process one job and exit',
        'show_status' => 'Show queue status',
        'switch_chinese' => 'Switch to Chinese',
        'switch_english' => 'Switch to English'
    ],
    
    'errors' => [
        'php_not_found' => 'PHP is not found in PATH',
        'script_not_found' => 'Queue script not found',
        'permission_denied' => 'Permission denied',
        'config_not_found' => 'Configuration file not found',
        'invalid_config' => 'Invalid configuration',
        'connection_failed' => 'Failed to connect to queue backend',
        'job_class_not_found' => 'Job class not found: :class',
        'invalid_job' => 'Invalid job data',
        'queue_not_found' => 'Queue not found: :queue'
    ],
    
    'system' => [
        'os' => 'Operating System',
        'php_version' => 'PHP Version',
        'memory_usage' => 'Memory Usage',
        'peak_memory' => 'Peak Memory',
        'execution_time' => 'Execution Time'
    ]
];