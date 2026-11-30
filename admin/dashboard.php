<?php
require_once __DIR__ . '/auth.php';
titans_admin_require_login();

$serviceCount = (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
$projectCount = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$unreadMessageCount = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel administrativo | Titans</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <main class="dashboard">
    <header class="dashboard__header">
      <a class="brand" href="../inicio.php">TITANS</a>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
        <button class="button button--secondary" type="submit">Cerrar sesión</button>
      </form>
    </header>

    <section class="dashboard__content">
      <p class="eyebrow">PANEL ADMINISTRATIVO</p>
      <h1>Hola, <?= titans_admin_escape($_SESSION['admin_user_name'] ?? 'administrador') ?></h1>
      <p class="intro">Hay <?= $serviceCount ?> servicios, <?= $projectCount ?> proyectos y <?= $unreadMessageCount ?> mensajes nuevos.</p>
      <a class="button dashboard__link" href="services.php">Administrar servicios</a>
      <a class="button dashboard__link" href="portfolio.php">Administrar portafolio</a>
      <a class="button dashboard__link" href="team.php">Administrar equipo</a>
      <a class="button dashboard__link" href="testimonials.php">Administrar testimonios</a>
      <a class="button dashboard__link" href="messages.php">Ver mensajes de contacto</a>
      <a class="button dashboard__link" href="../inicio.php">Ver sitio público</a>
    </section>
  </main>
</body>
</html>
