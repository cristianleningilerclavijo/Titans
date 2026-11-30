<?php

function titans_public_session_start()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $cookiePath = rtrim($scriptDirectory, '/') . '/';
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_name('TITANS_PUBLIC');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

function titans_contact_csrf_token()
{
    if (empty($_SESSION['contact_csrf_token'])) {
        $_SESSION['contact_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['contact_csrf_token'];
}

function titans_contact_character_length($value)
{
    return preg_match_all('/./us', $value);
}
