<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $config = require SGES_ROOT . '/backend/config/database.php';

            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                $config['host'],
                $config['port'],
                $config['database']
            );

            try {
                self::$connection = new PDO($dsn, $config['username'], $config['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch (PDOException $exception) {
                self::logError($exception);

                throw new RuntimeException('Connexion a la base de donnees indisponible.', previous: $exception);
            }
        }

        return self::$connection;
    }

    private static function logError(PDOException $exception): void
    {
        $logFile = SGES_ROOT . '/backend/storage/logs/database.log';
        $message = sprintf('[%s] %s%s', date('Y-m-d H:i:s'), $exception->getMessage(), PHP_EOL);
        error_log($message, 3, $logFile);
    }
}
