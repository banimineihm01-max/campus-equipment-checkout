<?php
session_start([
    'use_strict_mode' => true,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
$_SESSION['token'] ??= bin2hex(random_bytes(32));

function field(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['token'], field('token'))) {
        http_response_code(403);
        exit('Please reopen the form and try again.');
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function go(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}
