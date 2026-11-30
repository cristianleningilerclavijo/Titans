<?php
require_once __DIR__ . '/conexion.php';

$serviceId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$service = false;

if ($serviceId !== false) {
    $stmt = $pdo->prepare(
        'SELECT title, description, icon, image_path
         FROM services
         WHERE id = :id AND is_visible = 1'
    );
    $stmt->execute(['id' => $serviceId]);
    $service = $stmt->fetch();
}

if (!$service) {
    http_response_code(404);
}

$serviceImagePath = $service
    && is_string($service['image_path'])
    && preg_match('#\Auploads/services/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $service['image_path'])
    ? $service['image_path']
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= $service ? htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8') : 'El servicio solicitado no está disponible.' ?>">
  <title><?= $service ? htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8') . ' | Titans' : 'Servicio no encontrado | Titans' ?></title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="header">
    <div class="container header__content">
      <a href="inicio.php#inicio" class="logo" aria-label="Inicio Titans">TITANS</a>
      <a href="inicio.php#servicios" class="btn btn--outline">Volver a servicios</a>
    </div>
  </header>

  <main>
    <section class="service-detail">
      <div class="container">
        <div class="service-detail__card">
          <?php if ($service): ?>
            <p class="section__eyebrow">SERVICIO TITANS</p>
            <?php if ($serviceImagePath !== ''): ?>
              <img class="service-detail__image" src="<?= htmlspecialchars($serviceImagePath, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
            <?php endif; ?>
            <span class="service-card__symbol" aria-hidden="true"><?= htmlspecialchars($service['icon'] ?: '✳', ENT_QUOTES, 'UTF-8') ?></span>
            <h1 class="section__title service-detail__title"><?= htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="service-detail__description"><?= htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php else: ?>
            <p class="section__eyebrow">SERVICIO NO DISPONIBLE</p>
            <h1 class="section__title service-detail__title">No encontramos este servicio.</h1>
            <p class="service-detail__description">Puede que el servicio ya no esté publicado. Regresa a la lista para ver los servicios disponibles.</p>
          <?php endif; ?>
        </div>
      </div>
    </section>
  </main>

  <script src="main.js"></script>
</body>
</html>
