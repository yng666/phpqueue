<?php

namespace Yng\PhpQueue\Commands;

use Yng\PhpQueue\Language\Language;

/**
 * 命令基类
 */
abstract class Command
{
    /**
     * 语言实例
     *
     * @var Language
     */
    protected $lang;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->lang = Language::getInstance();
        $this->loadLanguageConfig();
    }
    /**
     * 命令名称
     *
     * @var string
     */
    protected $name;

    /**
     * 命令描述
     *
     * @var string
     */
    protected $description;

    /**
     * 命令参数
     *
     * @var array
     */
    protected $arguments = [];

    /**
     * 命令选项
     *
     * @var array
     */
    protected $options = [];

    /**
     * 执行命令
     *
     * @param array $args 参数
     * @return mixed
     */
    abstract public function execute($args = []);

    /**
     * 获取命令名称
     *
     * @return string
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * 获取命令描述
     *
     * @return string
     */
    public function getDescription()
    {
        return $this->description;
    }

    /**
     * 获取命令参数
     *
     * @return array
     */
    public function getArguments()
    {
        return $this->arguments;
    }

    /**
     * 获取命令选项
     *
     * @return array
     */
    public function getOptions()
    {
        return $this->options;
    }

    /**
     * 输出信息
     *
     * @param string $message 消息
     * @param string $type 类型
     * @return void
     */
    protected function output($message, $type = 'info')
    {
        $colors = [
            'info' => "\033[32m",    // 绿色
            'error' => "\033[31m",   // 红色
            'warning' => "\033[33m", // 黄色
            'reset' => "\033[0m"     // 重置
        ];

        $color = isset($colors[$type]) ? $colors[$type] : $colors['info'];
        echo $color . '[' . date('Y-m-d H:i:s') . '] ' . $message . $colors['reset'] . "\n";
    }

    /**
     * 输出错误信息
     *
     * @param string $message 消息
     * @return void
     */
    protected function error($message)
    {
        $this->output($message, 'error');
    }

    /**
     * 输出警告信息
     *
     * @param string $message 消息
     * @return void
     */
    protected function warning($message)
    {
        $this->output($message, 'warning');
    }

    /**
     * 输出信息
     *
     * @param string $message 消息
     * @return void
     */
    protected function info($message)
    {
        $this->output($message, 'info');
    }

    /**
     * 解析命令行参数
     *
     * @param array $argv 命令行参数
     * @return array
     */
    protected function parseArguments($argv)
    {
        $args = [];
        $options = [];

        for ($i = 0; $i < count($argv); $i++) {
            $arg = $argv[$i];

            if (strpos($arg, '--') === 0) {
                // 长选项
                $option = substr($arg, 2);
                if (strpos($option, '=') !== false) {
                    list($key, $value) = explode('=', $option, 2);
                    $options[$key] = $value;
                } else {
                    $options[$option] = isset($argv[$i + 1]) && strpos($argv[$i + 1], '-') !== 0 ? $argv[++$i] : true;
                }
            } elseif (strpos($arg, '-') === 0) {
                // 短选项
                $option = substr($arg, 1);
                $options[$option] = isset($argv[$i + 1]) && strpos($argv[$i + 1], '-') !== 0 ? $argv[++$i] : true;
            } else {
                // 参数
                $args[] = $arg;
            }
        }

        return ['args' => $args, 'options' => $options];
    }

    /**
     * 获取选项值
     *
     * @param array $options 选项数组
     * @param string $key 键名
     * @param mixed $default 默认值
     * @return mixed
     */
    protected function getOption($options, $key, $default = null)
    {
        return isset($options[$key]) ? $options[$key] : $default;
    }

    /**
     * 加载语言配置
     *
     * @return void
     */
    protected function loadLanguageConfig()
    {
        try {
            $configFile = dirname(dirname(__DIR__)) . '/config/language.php';
            if (file_exists($configFile)) {
                $config = include $configFile;
                if (isset($config['default_language'])) {
                    $this->lang->setLanguage($config['default_language']);
                }
            }
        } catch (\Exception $e) {
            // Silently fail if config can't be loaded
        }
    }
    
    /**
     * 翻译文本
     *
     * @param string $key 翻译键
     * @param array $params 参数
     * @return string
     */
    protected function __($key, $params = [])
    {
        return $this->lang->translate($key, $params);
    }

    /**
     * 显示帮助信息
     *
     * @return void
     */
    public function showHelp()
    {
        $this->info('Usage: php queue ' . $this->name . ' [options]');
        $this->info('');
        $this->info('Description:');
        $this->info('  ' . $this->description);
        $this->info('');

        if (!empty($this->arguments)) {
            $this->info('Arguments:');
            foreach ($this->arguments as $arg => $desc) {
                $this->info('  ' . $arg . '    ' . $desc);
            }
            $this->info('');
        }

        if (!empty($this->options)) {
            $this->info('Options:');
            foreach ($this->options as $option => $desc) {
                $this->info('  --' . $option . '    ' . $desc);
            }
            $this->info('');
        }
    }
}