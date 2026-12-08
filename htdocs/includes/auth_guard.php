<!-- SEMENTARA, NANTI DIGANTI AJA -->
<?php
require_once __DIR__ . '/response.php';

function start_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function require_login() {
    start_session();
    if (empty($_SESISON['user_id'])) json_error('UNAUTHENTICATED', 'Silakan login', 401);
    return (int) $_SESSION['user_id']; // user_id selalu dari session
}

function require_admin() {
    $id = require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') json_error('FORBIDDEN', 'Khusus admin', 403);
    return $id;
}