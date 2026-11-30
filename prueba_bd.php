<?php

require_once __DIR__ . '/conexion.php';

$total = $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();

echo "Conexión correcta. Servicios: $total";