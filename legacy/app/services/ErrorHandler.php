<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        ini_set('display_errors', '0');
        error_reporting(E_ALL);

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        self::log(sprintf('%s in %s:%d', $message, $file, $line));

        return true;
    }

    public static function handleException(Throwable $exception): void
    {
        self::log(sprintf(
            '%s: %s in %s:%d%s%s',
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            PHP_EOL,
            $exception->getTraceAsString()
        ));

        self::respond($exception);
    }

    public static function logHandledException(Throwable $exception): void
    {
        self::log(sprintf(
            'Handled %s in %s:%d',
            $exception::class,
            $exception->getFile(),
            $exception->getLine()
        ));
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR], true)) {
            self::log(sprintf('%s in %s:%d', $error['message'], $error['file'], $error['line']));
            self::respond(null);
        }
    }

    private static function respond(?Throwable $exception): void
    {
        if (!headers_sent()) {
            http_response_code(500);
        }

        if (($_ENV['APP_DEBUG'] ?? 'false') === 'true' && $exception !== null) {
            echo '<pre>' . e((string) $exception) . '</pre>';

            return;
        }

        View::render('errors/500', [], 'layouts/main');
    }

    private static function log(string $message): void
    {
        $logFile = SGES_ROOT . '/backend/storage/logs/app.log';
        error_log(sprintf('[%s] %s%s', date('Y-m-d H:i:s'), $message, PHP_EOL), 3, $logFile);
    }
}
