<?php
declare(strict_types=1);

namespace Etekafyar\Core;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(array $config): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $db = $config['database'] ?? [];
        foreach (['host', 'name', 'username'] as $key) {
            if (empty($db[$key])) {
                throw new RuntimeException('تنظیمات پایگاه داده کامل نیست.');
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'],
            (int)($db['port'] ?? 3306),
            $db['name'],
            $db['charset'] ?? 'utf8mb4'
        );

        try {
            self::$connection = new PDO($dsn, (string)$db['username'], (string)($db['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
        } catch (PDOException $exception) {
            throw new RuntimeException('اتصال به پایگاه داده برقرار نشد.', 0, $exception);
        }

        return self::$connection;
    }

    private function __construct() {}
}
