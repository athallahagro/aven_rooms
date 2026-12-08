
<?php

require_once __DIR__ . '/response.php';

function start_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS'])
        ]);

        session_start();
    }
}

function require_login() {
    start_session();

    if (empty($_SESSION['user_id'])) {
        json_error('UNAUTHENTICATED', 'Silakan login', 401);
    }

    return (int) $_SESSION['user_id'];
}

function require_admin() {
    $id = require_login();

    if (($_SESSION['role'] ?? '') !== 'admin') {
        json_error('FORBIDDEN', 'Khusus admin', 403);
    }

    return $id;
}
