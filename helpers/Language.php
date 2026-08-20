<?php
class Language {
    private static $lang = 'th';
    private static $dictionary = [];

    public static function setLang($langCode) {
        $allowed = ['th', 'en'];
        if (in_array($langCode, $allowed)) {
            self::$lang = $langCode;
        }
        self::loadDictionary();
    }

    private static function loadDictionary() {
        $file = __DIR__ . '/../lang/' . self::$lang . '.php';
        if (file_exists($file)) {
            self::$dictionary = require $file;
        }
    }

    public static function translate($key) {
        if (empty(self::$dictionary)) {
            self::loadDictionary();
        }
        return self::$dictionary[$key] ?? $key;
    }
}

// Helper function for view files
function __($key) {
    return Language::translate($key);
}
