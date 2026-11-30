<?php

$localConfigPath = __DIR__ . '/conexion.local.php';
$requestHost = strtolower($_SERVER['HTTP_HOST'] ?? '');
$isLocalHost = in_array($requestHost, ['localhost', '127.0.0.1'], true)
    || strpos($requestHost, 'localhost:') === 0
    || strpos($requestHost, '127.0.0.1:') === 0;

if ($isLocalHost) {
    $databaseConfig = [
        'host' => '127.0.0.1',
        'port' => 3307,
        'dbname' => 'titans',
        'username' => 'root',
        'password' => '',
    ];
} elseif (is_file($localConfigPath)) {
    $databaseConfig = require $localConfigPath;
} else {
    error_log('Database configuration file is missing.');
    http_response_code(500);
    exit('La configuración de base de datos no está completa.');
}

$requiredStringKeys = ['host', 'dbname', 'username', 'password'];
foreach ($requiredStringKeys as $key) {
    if (!is_array($databaseConfig) || !isset($databaseConfig[$key]) || !is_string($databaseConfig[$key])) {
        error_log('Invalid database configuration.');
        http_response_code(500);
        exit('La configuración de base de datos no es válida.');
    }
}

if (!isset($databaseConfig['port']) || !is_int($databaseConfig['port'])) {
    error_log('Invalid database port configuration.');
    http_response_code(500);
    exit('La configuración de base de datos no es válida.');
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $databaseConfig['host'],
    $databaseConfig['port'],
    $databaseConfig['dbname']
);

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $databaseConfig['username'], $databaseConfig['password'], $options);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('No se pudo conectar a la base de datos.');
}

