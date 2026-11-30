<?php
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método no permitido.');
}

if (!titans_admin_valid_csrf()) {
    http_response_code(400);
    exit('La solicitud no es válida. Recarga la página e inténtalo de nuevo.');
}

$_SESSION = [];
$cookieParameters = session_get_cookie_params();

if (ini_get('session.use_cookies')) {
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParameters['path'],
        $cookieParameters['domain'],
        $cookieParameters['secure'],
        $cookieParameters['httponly']
    );
}

session_destroy();
header('Location: login.php');
exit;
