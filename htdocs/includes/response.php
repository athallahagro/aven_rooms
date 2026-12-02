<?php
// Endpoint balas JSON dengan bentuk sama.
function json_ok($data = [], $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error($code, $message, $status = 400, $details = []) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['error' => ['code' => $code, 'message' => $message, 'details' => $details]],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Panggil di awal endpoint. Bug tak terduga: 500 generik, detail ke log.
function install_error_handler() {
    set_exception_handler(function ($e) {
        error_log(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        jeson_error('INTERNAL', 'Terjadi kesalahan server', 500);
    });
}

function require_method($method) {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        json_error('METHOD_NOT_ALLOWED', 'Method tidak diizinkan', 405);
    }
}

function read_json() {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) json_error('INVALID_JSON', 'Body harus JSON', 400);
    return $body;
}