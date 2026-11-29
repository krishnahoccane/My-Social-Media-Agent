<?php

namespace App\Services\Installation;

use PDO;
use Throwable;

class DatabaseConnectionTester
{
    /**
     * @param  array{driver: string, host: string, port: int|string, database: string, username: string, password: ?string}  $config
     * @return array{success: bool, engine: ?string, version: ?string, message: string}
     */
    public function test(array $config): array
    {
        $driver = $config['driver'] ?? 'mysql';
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            return [
                'success' => false,
                'engine' => null,
                'version' => null,
                'message' => 'Only MySQL 8+ and MariaDB 10.11+ are supported.',
            ];
        }

        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (int) ($config['port'] ?? 3306);
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $database);

        try {
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            $versionString = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $isMariaDb = stripos($versionString, 'mariadb') !== false;
            $numericVersion = preg_replace('/[^0-9.].*/', '', $versionString) ?: '0.0.0';

            if ($isMariaDb) {
                $minMaria = (string) config('installer.min_mariadb_version', '10.11.0');
                if (version_compare($numericVersion, $minMaria, '<')) {
                    return [
                        'success' => false,
                        'engine' => 'MariaDB',
                        'version' => $versionString,
                        'message' => "MariaDB {$minMaria}+ is required. Detected: {$versionString}.",
                    ];
                }

                return [
                    'success' => true,
                    'engine' => 'MariaDB',
                    'version' => $versionString,
                    'message' => "Connected to MariaDB ({$versionString}).",
                ];
            }

            $minMysql = (string) config('installer.min_mysql_version', '8.0.0');
            if (version_compare($numericVersion, $minMysql, '<')) {
                return [
                    'success' => false,
                    'engine' => 'MySQL',
                    'version' => $versionString,
                    'message' => "MySQL {$minMysql}+ is required. Detected: {$versionString}.",
                ];
            }

            return [
                'success' => true,
                'engine' => 'MySQL',
                'version' => $versionString,
                'message' => "Connected to MySQL ({$versionString}).",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'engine' => null,
                'version' => null,
                'message' => 'Database connection failed: ' . $e->getMessage(),
            ];
        }
    }
}
