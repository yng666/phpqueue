<?php

namespace Yng\PhpQueue\Commands;

use Yng\PhpQueue\Language\Language;

/**
 * Language switching command
 */
class QueueLang extends Command
{
    protected $name = 'lang';
    protected $description = 'Switch interface language';
    
    public function execute($args = [])
    {
        $lang = Language::getInstance();
        
        // If no language specified, show current and available languages
        if (empty($args)) {
            $this->showLanguageInfo($lang);
            return;
        }
        
        $targetLang = $args[0];
        
        // Switch language
        if ($lang->setLanguage($targetLang)) {
            $langInfo = $lang->getLanguageInfo($targetLang);
            $this->output($this->__('commands.lang.switched', ['language' => $langInfo['native']]));
            
            // Set environment variable for future sessions
            $this->setEnvironmentLanguage($targetLang);
        } else {
            $this->output($this->__('commands.lang.invalid', ['language' => $targetLang]));
            $this->output($this->__('commands.lang.usage'));
            $this->showAvailableLanguages($lang);
        }
    }
    
    /**
     * Show current language info and available languages
     */
    private function showLanguageInfo($lang)
    {
        $currentInfo = $lang->getLanguageInfo();
        $this->output($this->__('commands.lang.current', [
            'language' => $currentInfo['name'],
            'native' => $currentInfo['native']
        ]));
        $this->output('');
        
        $this->showAvailableLanguages($lang);
        $this->output('');
        $this->output($this->__('commands.lang.usage'));
    }
    
    /**
     * Show available languages
     */
    private function showAvailableLanguages($lang)
    {
        $this->output($this->__('commands.lang.available') . ':');
        
        $languages = $lang->getAvailableLanguages();
        foreach ($languages as $langCode) {
            $info = $lang->getLanguageInfo($langCode);
            $current = ($langCode === $lang->getCurrentLanguage()) ? ' *' : '';
            $this->output("  {$langCode}\t{$info['name']} ({$info['native']}){$current}");
        }
    }
    
    /**
     * Set environment language for future sessions
     */
    private function setEnvironmentLanguage($language)
    {
        // Try to set environment variable
        putenv("PHPQUEUE_LANG={$language}");
        
        // Try to write to user config file
        $this->saveLanguageConfig($language);
    }
    
    /**
     * Save language preference to config file
     */
    private function saveLanguageConfig($language)
    {
        try {
            $configDir = dirname(dirname(__DIR__)) . '/config';
            if (!is_dir($configDir)) {
                mkdir($configDir, 0755, true);
            }
            
            $configFile = $configDir . '/language.php';
            $config = [
                'default_language' => $language,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            $content = "<?php\n\nreturn " . var_export($config, true) . ";\n";
            file_put_contents($configFile, $content);
            
        } catch (\Exception $e) {
            // Silently fail if we can't write config
        }
    }
    
    /**
     * Get help text for this command
     */
    public function getHelp()
    {
        return [
            'usage' => 'phpqueue lang [language_code]',
            'description' => $this->__('commands.help.description.lang'),
            'examples' => [
                'phpqueue lang' => 'Show current language and available options',
                'phpqueue lang en' => 'Switch to English',
                'phpqueue lang zh' => 'Switch to Chinese'
            ]
        ];
    }
}