<?php

declare(strict_types=1);

/**
 * One-time database setup helper.
 * Usage: php scripts/setup_database.php
 */

$root = dirname(__DIR__);
require_once $root . '/includes/config.php';

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';
$name = getenv('DB_NAME') ?: 'senda_inventory';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $schema = file_get_contents($root . '/database/schema.sql');
    $seed = file_get_contents($root . '/database/seed.sql');

    if ($schema === false || $seed === false) {
        throw new RuntimeException('Could not read SQL files.');
    }

    foreach (explode(';', $schema) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    foreach (explode(';', $seed) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    echo "Database setup complete: $name\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Setup failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
