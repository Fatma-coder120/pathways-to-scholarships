<?php

declare(strict_types=1);

/** Return one reusable PDO connection to the application's MySQL database. */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $database = app_config()['database'] ?? null;
    if (!is_array($database)) {
        throw new RuntimeException('Database settings are missing from config/config.php.');
    }

    foreach (['host', 'name', 'username', 'password'] as $key) {
        if (!array_key_exists($key, $database)) {
            throw new RuntimeException("The database setting '{$key}' is missing.");
        }
    }

    $host = (string) $database['host'];
    $port = (int) ($database['port'] ?? 3306);
    $name = (string) $database['name'];
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $pdo = new PDO(
        $dsn,
        (string) $database['username'],
        (string) $database['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
