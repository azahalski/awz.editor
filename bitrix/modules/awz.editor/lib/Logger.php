<?php
namespace Awz\Editor;

class Logger
{
    public static $requestId;
    const MODULE_ID = 'awz.editor';
    const DEFAULT_LOG_FILE = 'local/php_interface/awz.editor.log';

    /** @var bool|null null — опция журнала не проверялась */
    private static $journalEnabled = null;
    /** @var string|null абсолютный путь к файлу лога */
    private static $logFile = null;
    /** @var int максимальный размер файла лога */
    private static $maxLogSize = 10485760;
    /** @var bool записана ли диагностика о невозможности писать в файл */
    private static $writeErrorLogged = false;

    public static function isJournalEnabled(): bool
    {
        if (self::$journalEnabled === null) {
            self::$journalEnabled = \Bitrix\Main\Config\Option::get(self::MODULE_ID, 'ENABLE_JOURNAL_LOG', 'N') === 'Y';
        }
        return self::$journalEnabled;
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('error', $message, $context);
    }

    public static function debug(string $message, array $context = []): void
    {
        self::log('debug', $message, $context);
    }

    private static function log(string $level, string $message, array $context = []): void
    {
        try {
            if (!self::$requestId) {
                self::$requestId = \Bitrix\Main\Security\Random::getString(16);
            }
        } catch (\Throwable $e) {
            if (!self::$requestId) {
                self::$requestId = uniqid('', true);
            }
        }
        $contextStr = '';
        if (!empty($context)) {
            $encoded = json_encode($context, JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                $encoded = print_r($context, true);
            }
            $contextStr = ' | Context: '.$encoded;
        }
        $line = self::$requestId.' | '.date("c").' | '.$message.$contextStr."\n";
        if (self::writeToFile($line)) {
            return;
        }
        // fallback: журналирование в CEventLog включается опцией; debug не пишем (шумно и дорого)
        if ($level === 'debug' || !self::isJournalEnabled()) {
            return;
        }
        $severityMap = [
            'info' => 'INFO',
            'warning' => 'WARNING',
            'error' => 'ERROR'
        ];
        $auditTypeMap = [
            'info' => 'AWZ_EDITOR_INFO',
            'warning' => 'AWZ_EDITOR_WARNING',
            'error' => 'AWZ_EDITOR_ERROR'
        ];
        $severity = $severityMap[$level] ?? 'INFO';
        $auditType = $auditTypeMap[$level] ?? 'AWZ_EDITOR_INFO';
        try {
            \CEventLog::Add([
                'SEVERITY' => $severity,
                'AUDIT_TYPE_ID' => $auditType,
                'MODULE_ID' => self::MODULE_ID,
                'DESCRIPTION' => $message . $contextStr
            ]);
        } catch (\Throwable $e) {
            // логирование не должно ломать основной поток
        }
    }

    private static function getLogFile(): string
    {
        if (self::$logFile !== null) {
            return self::$logFile;
        }
        $file = '';
        try {
            $loggers = \Bitrix\Main\Config\Configuration::getInstance()->get('loggers');
            if (is_array($loggers) && isset($loggers[self::MODULE_ID]['constructorParams'])) {
                $params = $loggers[self::MODULE_ID]['constructorParams'];
                if (is_array($params) || $params instanceof \Traversable) {
                    $params = array_values($params);
                    if (!empty($params[0])) {
                        $file = (string)$params[0];
                    }
                    if (!empty($params[1])) {
                        self::$maxLogSize = (int)$params[1];
                    }
                }
            }
        } catch (\Throwable $e) {
            // настройки недоступны — используем путь по умолчанию
        }
        if ($file === '') {
            $file = self::DEFAULT_LOG_FILE;
        }
        if (!preg_match('~^([a-zA-Z]:[\\\\/]|/)~', $file)) {
            $root = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/\\');
            if ($root === '') {
                $root = rtrim((string)realpath(__DIR__.'/../../../../'), '/\\');
            }
            if ($root !== '') {
                $file = $root.'/'.ltrim($file, '/\\');
            }
        }
        return self::$logFile = $file;
    }

    private static function writeToFile(string $line): bool
    {
        try {
            $file = self::getLogFile();
            $dir = dirname($file);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (self::$maxLogSize > 0 && is_file($file) && @filesize($file) > self::$maxLogSize) {
                @copy($file, $file.'.old');
                @file_put_contents($file, '');
            }
            $written = @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
            if ($written !== false) {
                return true;
            }
            if (!self::$writeErrorLogged) {
                self::$writeErrorLogged = true;
                $last = error_get_last();
                @error_log('awz.editor Logger: cannot write '.$file.($last && !empty($last['message']) ? ' ('.$last['message'].')' : ''));
            }
        } catch (\Throwable $e) {
            if (!self::$writeErrorLogged) {
                self::$writeErrorLogged = true;
                @error_log('awz.editor Logger: '.$e->getMessage());
            }
        }
        return false;
    }
}
