<?php
require_once __DIR__ . '/conexion.php';

$idInput = $_GET['id'] ?? '';
$projectId = is_string($idInput)
    ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;

if ($projectId === false) {
    http_response_code(404);
    exit('Proyecto no encontrado.');
}

$statement = $pdo->prepare(
    'SELECT p.id, p.title, p.client_name, p.description, p.cover_image, c.name AS category_name
     FROM projects p
     LEFT JOIN portfolio_categories c ON c.id = p.category_id
     WHERE p.id = :id AND p.is_visible = 1
     LIMIT 1'
);
$statement->execute(['id' => $projectId]);
$project = $statement->fetch();

if (!$project) {
    http_response_code(404);
    exit('Proyecto no encontrado.');
}

$imagesStatement = $pdo->prepare(
    'SELECT image_path, alt_text
     FROM project_images
     WHERE project_id = :id
     ORDER BY sort_order, id'
);
$imagesStatement->execute(['id' => $projectId]);
$gallery = $imagesStatement->fetchAll();
$description = is_string($project['description']) ? trim($project['description']) : '';
$hasCover = is_string($project['cover_image'])
    && preg_match('#\Auploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $project['cover_image']);
$metaDescription = $description !== ''
    ? substr(preg_replace('/\s+/', ' ', strip_tags($description)), 0, 155)
    : 'Conoce el proyecto ' . $project['title'] . ' realizado por Titans.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
  <title><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?> | Portafolio Titans</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="header">
    <div class="container header__content">
      <a href="inicio.php#inicio" class="logo" aria-label="Inicio Titans">TITANS</a>
      <button class="menu-toggle" id="menuToggle" aria-label="Abrir menú" aria-expanded="false" aria-controls="mainNav">☰</button>
      <nav class="nav" id="mainNav" aria-label="Navegación principal">
        <ul class="nav__list">
          <li><a href="inicio.php#inicio" class="nav__link">Inicio</a></li>
          <li><a href="inicio.php#servicios" class="nav__link">Servicios</a></li>
          <li><a href="inicio.php#nosotros" class="nav__link">Nosotros</a></li>
          <li><a href="portafolio.php" class="nav__link" aria-current="page">Proyectos</a></li>
          <li><a href="inicio.php#contacto" class="btn btn--primary">Contacto</a></li>
          <li>
            <button type="button" class="theme-toggle" id="themeToggle" aria-label="Cambiar a modo oscuro" aria-pressed="false">
              <span class="theme-toggle__icon" aria-hidden="true">◐</span>
              <span id="themeToggleLabel">Modo oscuro</span>
            </button>
          </li>
        </ul>
      </nav>
    </div>
  </header>

  <main class="portfolio-detail">
    <div class="container">
      <a class="portfolio-detail__back" href="portafolio.php">← Volver al portafolio</a>
      <section class="portfolio-detail__hero<?= $hasCover ? '' : ' portfolio-detail__hero--text-only' ?>">
        <div>
          <p class="section__eyebrow"><?= htmlspecialchars($project['category_name'] ?? 'PORTAFOLIO', ENT_QUOTES, 'UTF-8') ?></p>
          <h1 class="section__title"><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?></h1>
          <?php if (is_string($project['client_name']) && $project['client_name'] !== ''): ?>
            <p class="portfolio-detail__client">Cliente: <?= htmlspecialchars($project['client_name'], ENT_QUOTES, 'UTF-8') ?></p>
          <?php endif; ?>
          <?php if ($description !== ''): ?>
            <div class="portfolio-detail__description"><?= nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8'), false) ?></div>
          <?php endif; ?>
        </div>
        <?php if ($hasCover): ?>
          <img class="portfolio-detail__cover" src="<?= htmlspecialchars($project['cover_image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
      </section>

      <?php if ($gallery): ?>
        <section class="portfolio-detail__gallery" aria-label="Galería del proyecto">
          <h2 class="section__title">Galería</h2>
          <div class="portfolio-grid portfolio-grid--gallery">
            <?php foreach ($gallery as $image): ?>
              <?php if (is_string($image['image_path']) && preg_match('#\Auploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $image['image_path'])): ?>
                <figure class="portfolio-gallery-image">
                  <img src="<?= htmlspecialchars($image['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($image['alt_text'] ?: $project['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                </figure>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">
    <div class="container footer__grid">
      <div><a class="logo" href="inicio.php#inicio">TITANS</a><p class="footer__text">Create &amp; Evolve.</p></div>
      <div>
        <h2 class="footer__heading">Enlaces</h2>
        <ul class="footer__links">
          <li><a href="inicio.php#inicio">Inicio</a></li>
          <li><a href="portafolio.php">Portafolio</a></li>
          <li><a href="inicio.php#contacto">Contacto</a></li>
        </ul>
      </div>
      <div>
        <h2 class="footer__heading">Síguenos</h2>
        <p class="footer__text"><a href="https://www.instagram.com/empresatitans/" target="_blank" rel="noopener noreferrer">@empresatitans en Instagram</a></p>
      </div>
    </div>
    <p class="footer__copy">&copy; 2026 Titans. Todos los derechos reservados.</p>
  </footer>
  <script src="main.js"></script>
</body>
</html>
