<?php
/**
 * Shared PDO connection for UFMS (one instance per request).
 */

/**
 * Return the singleton PDO connection using config/config.php.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';

    // Apply app timezone so MySQL CURRENT_TIMESTAMP aligns with PHP.
    date_default_timezone_set($config['timezone']);

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        (int) $config['db_port'],
        $config['db_name']
    );

    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // Match MySQL session time to the configured timezone.
    $pdo->exec('SET time_zone = ' . $pdo->quote(timezone_offset_string($config['timezone'])));

    return $pdo;
}

/**
 * Convert a named timezone to a MySQL-friendly ±HH:MM offset.
 */
function timezone_offset_string(string $timezone): string
{
    $tz  = new DateTimeZone($timezone);
    $now = new DateTime('now', $tz);
    $offsetSeconds = $tz->getOffset($now);
    $sign = $offsetSeconds >= 0 ? '+' : '-';
    $hours = (int) floor(abs($offsetSeconds) / 3600);
    $minutes = (int) ((abs($offsetSeconds) % 3600) / 60);

    return sprintf('%s%02d:%02d', $sign, $hours, $minutes);
}
