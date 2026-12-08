<?php
require_once __DIR__ . '/response.php';

function db() {
    static $pdo = null;
    if ($pdo) return $pdo;

    $cfg = require __DIR__ . '/../config/config.php';
    $dsn = "mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4";
    try {
        $pdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
            PDO::ATTR_ERRMODE               => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE    => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES      => false,
        ]);
    } catch (PDOException $e) {
        error_log('DB connect gagal: ' . $e->getMessage()); // detail ke log, bukan ke user
        json_error('INTERNAL'. 'Terjadi kesalahan server', 500);
    }
    return $pdo;
}