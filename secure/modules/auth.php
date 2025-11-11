<?php
// Simple auth helper for secure modules
// Provides UUID + session token login and a require_auth() guard.

if (session_status() === PHP_SESSION_NONE) {
    // start session with safer defaults
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => $cookieParams['lifetime'],
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => false, // local dev; set to true on HTTPS
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function uuid_v4()
{
    $data = random_bytes(16);
    // set version to 0100
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    // set bits 6-7 to 10
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function login_user(array $user)
{
    // normalize expected fields
    $id = $user['id'] ?? null;
    $username = $user['username'] ?? ($user['user'] ?? '');
    $full_name = $user['full_name'] ?? '';

    if (!$id) return false;

    session_regenerate_id(true);
    $uuid = $user['uuid'] ?? uuid_v4();
    $token = bin2hex(random_bytes(32));

    $_SESSION['user'] = [
        'id' => $id,
        'username' => $username,
        'full_name' => $full_name,
        'uuid' => $uuid,
        'token' => $token,
    ];

    // set a httpOnly cookie for the session token
    // use PHP 7.3+ style options where available
    setcookie('session_token', $token, [
        'expires' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => false
    ]);

    return true;
}

function require_auth()
{
    // ensure session running
    if (session_status() === PHP_SESSION_NONE) session_start();

    $user = $_SESSION['user'] ?? null;
    $cookie = $_COOKIE['session_token'] ?? null;

    if (empty($user) || empty($cookie) || !hash_equals((string)($user['token'] ?? ''), (string)$cookie)) {
        // clear any stale session/cookie
        if (isset($_COOKIE['session_token'])) {
            setcookie('session_token', '', time() - 3600, '/');
            unset($_COOKIE['session_token']);
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();

    // redirect to login page inside secure modules (relative to module subfolders)
    header('Location: ../sql_Injection/login_safe.php');
        exit;
    }
}

function current_user()
{
    return $_SESSION['user'] ?? null;
}
