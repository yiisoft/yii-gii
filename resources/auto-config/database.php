<?php

declare(strict_types=1);

use Yiisoft\Db\Connection\ConnectionInterface;
use Yiisoft\Db\Mysql\Connection;
use Yiisoft\Db\Mysql\Driver;

return [
    ConnectionInterface::class => static function (): Connection {
        $file = \dirname(__DIR__, 2) . '/gii-local/mysql.json';
        $settings = is_file($file) ? json_decode(file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR) : [];
        $database = $settings['database'] ?? $_ENV['DB_NAME'] ?? getenv('DB_NAME');
        $user = $settings['user'] ?? $_ENV['DB_USER'] ?? getenv('DB_USER');
        $password = $settings['password'] ?? $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD');
        if ($database === false || $user === false || $password === false) {
            throw new RuntimeException('Set DB_NAME, DB_USER and DB_PASSWORD.');
        }
        if (!\is_string($database) || !preg_match('/^[\w-]+$/D', $database)) {
            throw new RuntimeException('Invalid database name.');
        }
        return new Connection(new Driver("mysql:host=localhost;dbname=$database", $user, $password));
    },
];
