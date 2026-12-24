<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
date_default_timezone_set('Africa/Cairo');

function json_response(array $body, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function require_http_method(string $method): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== strtoupper($method)) {
        json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
    }
}

function database_or_error(): PDO
{
    try {
        return get_database_connection();
    } catch (Throwable $error) {
        error_log('Beauty Shop database connection error: ' . $error->getMessage());
        json_response([
            'success' => false,
            'message' => 'The database is not available. Check the MySQL service and database.php.'
        ], 503);
    }
}

function read_json_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);

    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
        json_response(['success' => false, 'message' => 'The request body must contain valid JSON.'], 400);
    }

    return $data;
}

function text_value($value): string
{
    return is_string($value) || is_numeric($value) ? trim((string) $value) : '';
}
