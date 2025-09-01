<?php

namespace Yng\PhpQueue\Language;

/**
 * Language Manager for PhpQueue
 * Provides multi-language support for the queue system
 */
class Language
{
    private static $instance = null;
    private $currentLanguage = 'en';
    private $languages = [];
    private $fallbackLanguage = 'en';
    
    /**
     * Get singleton instance
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Private constructor
     */
    private function __construct()
    {
        $this->loadLanguages();
        $this->detectLanguage();
    }
    
    /**
     * Load all available languages
     */
    private function loadLanguages()
    {
        $langDir = dirname(__DIR__) . '/Language/lang';
        
        if (!is_dir($langDir)) {
            return;
        }
        
        $files = glob($langDir . '/*.php');
        foreach ($files as $file) {
            $langCode = basename($file, '.php');
            $this->languages[$langCode] = include $file;
        }
    }
    
    /**
     * Auto-detect system language
     */
    private function detectLanguage()
    {
        // Check config file first
        $configFile = dirname(__DIR__) . '/config/language.php';
        if (file_exists($configFile)) {
            $config = include $configFile;
            if (isset($config['default_language']) && isset($this->languages[$config['default_language']])) {
                $this->currentLanguage = $config['default_language'];
                return;
            }
        }
        
        // Check environment variable
        $envLang = getenv('PHPQUEUE_LANG');
        if ($envLang && isset($this->languages[$envLang])) {
            $this->currentLanguage = $envLang;
            return;
        }
        
        // Check system locale
        $locale = setlocale(LC_ALL, 0);
        if (strpos($locale, 'zh') !== false || strpos($locale, 'chinese') !== false) {
            if (isset($this->languages['zh'])) {
                $this->currentLanguage = 'zh';
                return;
            }
        }
        
        // Default to English
        $this->currentLanguage = $this->fallbackLanguage;
    }
    
    /**
     * Set current language
     */
    public function setLanguage($language)
    {
        if (isset($this->languages[$language])) {
            $this->currentLanguage = $language;
            return true;
        }
        return false;
    }
    
    /**
     * Get current language
     */
    public function getCurrentLanguage()
    {
        return $this->currentLanguage;
    }
    
    /**
     * Get available languages
     */
    public function getAvailableLanguages()
    {
        return array_keys($this->languages);
    }
    
    /**
     * Translate a key
     */
    public function translate($key, $params = [])
    {
        $keys = explode('.', $key);
        $value = $this->languages[$this->currentLanguage] ?? [];
        
        foreach ($keys as $k) {
            if (isset($value[$k])) {
                $value = $value[$k];
            } else {
                // Fallback to default language
                $fallbackValue = $this->languages[$this->fallbackLanguage] ?? [];
                foreach ($keys as $fk) {
                    if (isset($fallbackValue[$fk])) {
                        $fallbackValue = $fallbackValue[$fk];
                    } else {
                        return $key; // Return key if not found
                    }
                }
                $value = $fallbackValue;
                break;
            }
        }
        
        if (is_string($value) && !empty($params)) {
            foreach ($params as $param => $replacement) {
                $value = str_replace(':' . $param, $replacement, $value);
            }
        }
        
        return $value;
    }
    
    /**
     * Get language info
     */
    public function getLanguageInfo($langCode = null)
    {
        $lang = $langCode ?? $this->currentLanguage;
        return $this->languages[$lang]['_info'] ?? [
            'name' => ucfirst($lang),
            'native' => ucfirst($lang)
        ];
    }
}

/**
 * Global translation function
 */
function __($key, $params = [])
{
    return Language::getInstance()->translate($key, $params);
}

/**
 * Global language function
 */
function lang($language = null)
{
    $instance = Language::getInstance();
    if ($language !== null) {
        $instance->setLanguage($language);
    }
    return $instance;
}