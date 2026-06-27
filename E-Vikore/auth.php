<?php
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function validate_session(): bool
{
    if (!is_logged_in()) {
        return false;
    }

    $remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
    $remoteAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

    if (empty($_SESSION['ip']) || $_SESSION['ip'] !== $remoteIp) {
        return false;
    }
    if (empty($_SESSION['user_agent']) || $_SESSION['user_agent'] !== $remoteAgent) {
        return false;
    }

    $maxIdle = 1800;
    $lastActivity = $_SESSION['last_activity'] ?? $_SESSION['login_time'] ?? 0;
    if (time() - (int)$lastActivity > $maxIdle) {
        return false;
    }

    $_SESSION['last_activity'] = time();
    return true;
}

function get_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token(string $token = ''): bool
{
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_login(): void
{
    if (!validate_session()) {
        logout_user();
        header('Location: login.php');
        exit;
    }
}

function redirect_if_logged_in(): void
{
    if (validate_session()) {
        header('Location: dashboard.php');
        exit;
    }
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}
