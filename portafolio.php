<?php
require_once __DIR__ . '/conexion.php';

$categories = $pdo->query(
    'SELECT DISTINCT c.id, c.name, c.slug
     FROM portfolio_categories c
     INNER JOIN projects p ON p.category_id = c.id
     WHERE p.is_visible = 1
     ORDER BY c.name'
)->fetchAll();

$categoryInput = $_GET['categoria'] ?? '';
$selectedCategory = null;
$filterError = '';
if (!is_string($categoryInput)) {
    $filterError = 'La categoría seleccionada no es válida.';
} elseif ($categoryInput !== '') {
    $categoryStatement = $pdo->prepare(
        'SELECT c.id, c.name, c.slug
         FROM portfolio_categories c
         WHERE c.slug = :slug
           AND EXISTS (SELECT 1 FROM projects p WHERE p.category_id = c.id AND p.is_visible = 1)
         LIMIT 1'
    );
    $categoryStatement->execute(['slug' => $categoryInput]);
    $selectedCategory = $categoryStatement->fetch();
    if (!$selectedCategory) {
        $filterError = 'No encontramos proyectos para esa categoría.';
    }
}

$projectSql = 'SELECT p.id, p.title, p.client_name, p.description, p.cover_image, p.is_featured,
                      c.name AS category_name
               FROM projects p
               LEFT JOIN portfolio_categories c ON c.id = p.category_id
               WHERE p.is_visible = 1';
$projectParameters = [];
if ($selectedCategory) {
    $projectSql .= ' AND p.category_id = :category_id';
    $projectParameters['category_id'] = $selectedCategory['id'];
} elseif ($categoryInput !== '') {
    $projectSql .= ' AND 1 = 0';
}
$projectSql .= ' ORDER BY p.is_featured DESC, p.sort_order, p.id';
$projectStatement = $pdo->prepare($projectSql);
$projectStatement->execute($projectParameters);
$projects = $projectStatement->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Conoce los proyectos de branding, diseño y comunicación realizados por Titans.">
  <title>Portafolio | Titans</title>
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

  <main class="portfolio-page">
    <section class="portfolio-page__intro">
      <div class="container">
        <p class="section__eyebrow">NUESTRO TRABAJO</p>
        <h1 class="section__title">Proyectos que construyen marcas.</h1>
        <p>Explora una selección de proyectos de diseño, estrategia y comunicación desarrollados por Titans.</p>
      </div>
    </section>

    <section class="container portfolio-page__content" aria-label="Proyectos de Titans">
      <form class="portfolio-filter" method="get" action="portafolio.php">
        <label for="category-filter">Filtrar por categoría</label>
        <select id="category-filter" name="categoria">
          <option value="">Todas las categorías</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= htmlspecialchars($category['slug'], ENT_QUOTES, 'UTF-8') ?>"<?= $selectedCategory && (int) $selectedCategory['id'] === (int) $category['id'] ? ' selected' : '' ?>>
              <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn--primary" type="submit">Filtrar</button>
        <?php if ($selectedCategory): ?>
          <a class="btn btn--outline" href="portafolio.php">Limpiar filtro</a>
        <?php endif; ?>
      </form>

      <?php if ($filterError !== ''): ?>
        <p class="empty-state" role="status"><?= htmlspecialchars($filterError, ENT_QUOTES, 'UTF-8') ?></p>
      <?php elseif ($projects): ?>
        <p class="portfolio-results"><?= count($projects) ?> <?= count($projects) === 1 ? 'proyecto' : 'proyectos' ?><?= $selectedCategory ? ' en ' . htmlspecialchars($selectedCategory['name'], ENT_QUOTES, 'UTF-8') : '' ?></p>
        <div class="portfolio-grid">
          <?php foreach ($projects as $project): ?>
            <a class="portfolio-card" href="proyecto.php?id=<?= (int) $project['id'] ?>">
              <?php if (is_string($project['cover_image']) && preg_match('#\Auploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $project['cover_image'])): ?>
                <img class="portfolio-card__image" src="<?= htmlspecialchars($project['cover_image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
              <?php else: ?>
                <span class="portfolio-card__placeholder" aria-hidden="true">TITANS</span>
              <?php endif; ?>
              <span class="portfolio-card__body">
                <span class="portfolio-card__meta">
                  <span><?= htmlspecialchars($project['category_name'] ?? 'Proyecto', ENT_QUOTES, 'UTF-8') ?></span>
                  <?php if ((int) $project['is_featured'] === 1): ?><span class="portfolio-card__featured">Destacado</span><?php endif; ?>
                </span>
                <strong class="portfolio-card__title"><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                <?php if (is_string($project['client_name']) && $project['client_name'] !== ''): ?>
                  <span class="portfolio-card__client"><?= htmlspecialchars($project['client_name'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <?php if (is_string($project['description']) && $project['description'] !== ''): ?>
                  <span class="portfolio-card__description"><?= htmlspecialchars($project['description'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="empty-state">Estamos preparando nuestros proyectos. Vuelve pronto.</p>
      <?php endif; ?>
    </section>
  </main>

  <footer class="footer">
    <div class="container footer__grid">
      <div><a class="logo" href="inicio.php#inicio">TITANS</a><p class="footer__text">Create &amp; Evolve.</p></div>
      <div>
        <h2 class="footer__heading">Enlaces</h2>
        <ul class="footer__links">
          <li><a href="inicio.php#inicio">Inicio</a></li>
          <li><a href="inicio.php#servicios">Servicios</a></li>
          <li><a href="inicio.php#nosotros">Nosotros</a></li>
          <li><a href="portafolio.php">Proyectos</a></li>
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
