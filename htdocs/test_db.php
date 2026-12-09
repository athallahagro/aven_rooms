<?php

require_once __DIR__ . '/includes/db.php';

try {
    $pdo = db();
    echo "Koneksi database berhasil!";
} catch (Throwable $e) {
    echo "Koneksi database gagal!";
}