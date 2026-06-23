<?php

function getConfig(): array
{
    static $config = null;

    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }

    return $config;
}

function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isPasswordProtectionEnabled(): bool
{
    $password = getConfig()['site_password'] ?? '';

    return is_string($password) && $password !== '';
}

function isAuthenticated(): bool
{
    if (!isPasswordProtectionEnabled()) {
        return true;
    }

    startSession();

    return !empty($_SESSION['site_authenticated']);
}

function requireAuth(): void
{
    if (isAuthenticated()) {
        return;
    }

    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

function attemptLogin(string $password): bool
{
    if (!isPasswordProtectionEnabled()) {
        return true;
    }

    if ($password !== getConfig()['site_password']) {
        return false;
    }

    startSession();
    $_SESSION['site_authenticated'] = true;

    return true;
}

function logout(): void
{
    startSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}
