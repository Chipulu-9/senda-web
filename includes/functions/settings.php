<?php

declare(strict_types=1);

function getSettings(PDO $db): array
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    $stmt = $db->query('SELECT setting_key, setting_value FROM settings');
    $cache = [];
    foreach ($stmt->fetchAll() as $row) {
        $cache[$row['setting_key']] = $row['setting_value'];
    }

    return $cache;
}

function getSetting(PDO $db, string $key, string $default = ''): string
{
    $settings = getSettings($db);

    return $settings[$key] ?? $default;
}

function getSettingInt(PDO $db, string $key, int $default = 0): int
{
    return (int) getSetting($db, $key, (string) $default);
}

function saveSetting(PDO $db, string $key, string $value): void
{
    $stmt = $db->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute(['key' => $key, 'value' => $value]);
}

function saveSettings(PDO $db, array $settings): void
{
    foreach ($settings as $key => $value) {
        saveSetting($db, $key, (string) $value);
    }
}
