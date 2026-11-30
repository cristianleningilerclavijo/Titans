<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/contacto_helpers.php';

titans_public_session_start();
$contactCsrfToken = titans_contact_csrf_token();
$contactFlash = $_SESSION['contact_flash'] ?? [];
unset($_SESSION['contact_flash']);
$contactErrors = $contactFlash['errors'] ?? [];
$contactValues = $contactFlash['values'] ?? [];
$showContactForm = !empty($contactFlash['success']) || !empty($contactErrors);

$stmt = $pdo->query(
    'SELECT id, title, description, icon, image_path
     FROM services
     WHERE is_visible = 1
     ORDER BY sort_order, id'
);
$services = $stmt->fetchAll();
$teamMembers = $pdo->query(
    'SELECT name, position, biography, photo_path
     FROM team_members
     WHERE is_visible = 1
     ORDER BY sort_order, id'
)->fetchAll();
$testimonials = $pdo->query(
    'SELECT quote, client_name, company
     FROM testimonials
     WHERE is_visible = 1
     ORDER BY sort_order, id'
)->fetchAll();
$featuredProjects = $pdo->query(
    'SELECT p.id, p.title, p.client_name, p.cover_image, c.name AS category_name
     FROM projects p
     LEFT JOIN portfolio_categories c ON c.id = p.category_id
     WHERE p.is_visible = 1 AND p.is_featured = 1
     ORDER BY p.sort_order, p.id
     LIMIT 3'
)->fetchAll();
$serviceThemes = [
    'estrategia' => 'strategy',
    'identidad' => 'identity',
    'redes' => 'social',
    'publicidad' => 'advertising',
    'web' => 'web',
    'evento' => 'events',
    'registro' => 'registration',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Diseño gráfico, branding y marketing digital para impulsar la identidad de tu marca. Conoce los servicios de Titans.">
  <title>Titans | Diseño, branding y marketing</title>
  <link rel="stylesheet" href="styles.css?v=<?= (int) filemtime(__DIR__ . '/styles.css') ?>">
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
          <li><a href="portafolio.php" class="nav__link">Proyectos</a></li>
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

  <main>
    <section class="hero" id="inicio">
      <div class="container hero__layout">
        <div class="hero__content">
          <span class="hero__badge" data-reveal="left">ESTUDIO CREATIVO · TITANS</span>
          <h1 class="hero__title" data-reveal="left">Haz que tu marca<br><span id="heroRotatingWord">destaque</span></h1>
          <p class="hero__text" data-reveal="left">
            Creamos identidades visuales y experiencias digitales para que tu marca conecte con las personas.
          </p>
          <div class="hero__actions" data-reveal="left">
            <a href="#servicios" class="btn btn--primary">Ver servicios</a>
            <a href="#nosotros" class="btn btn--outline">Conocer Titans</a>
          </div>
        </div>
        <div class="hero__visual" aria-hidden="true" data-reveal="right">
          <img class="hero__visual-image" src="uploads/demo/44444444444444444444444444444401.jpg" alt="">
          <div class="hero__visual-orbit"></div>
          <div class="hero__visual-mark">T</div>
          <p class="hero__visual-caption">CREATE<br>&amp; EVOLVE</p>
        </div>
      </div>
    </section>

    <section id="nosotros" class="about">
      <div class="container">
        <p class="section__eyebrow" data-reveal="up">QUIÉNES SOMOS</p>
        <div class="about__content">
          <h2 class="section__title" data-reveal="left">Creatividad con efectividad</h2>
          <p data-reveal="right">
            En Titans convertimos ideas en experiencias visuales. Combinamos creatividad,
            diseño y estrategia para ayudar a las marcas a comunicar lo que las hace únicas.
          </p>
        </div>
        <?php if ($teamMembers): ?>
          <div class="team">
            <h3 class="team__title" data-reveal="up">El equipo detrás de Titans</h3>
            <div class="team__grid">
              <?php foreach ($teamMembers as $member): ?>
                <article class="team-card" data-reveal="up">
                  <?php if (is_string($member['photo_path']) && preg_match('#\Auploads/team/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $member['photo_path'])): ?>
                    <img class="team-card__image" src="<?= htmlspecialchars($member['photo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Foto de <?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                  <?php else: ?>
                    <?php $memberBadge = preg_match('/(\d{2})$/', $member['name'], $badgeMatch) ? $badgeMatch[1] : 'T'; ?>
                    <div class="team-card__avatar" aria-hidden="true"><span><?= htmlspecialchars($memberBadge, ENT_QUOTES, 'UTF-8') ?></span></div>
                  <?php endif; ?>
                  <h4><?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?></h4>
                  <p class="team-card__position"><?= htmlspecialchars($member['position'], ENT_QUOTES, 'UTF-8') ?></p>
                  <?php if (is_string($member['biography']) && trim($member['biography']) !== ''): ?>
                    <p><?= htmlspecialchars($member['biography'], ENT_QUOTES, 'UTF-8') ?></p>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <section id="servicios" class="services">
      <div class="container">
        <p class="section__eyebrow" data-reveal="up">LO QUE HACEMOS</p>
        <h2 class="section__title" data-reveal="up">Soluciones creativas para tu marca</h2>
        <?php if ($services): ?>
          <div class="services__grid">
            <?php foreach ($services as $service): ?>
              <?php
              $serviceThemeClass = '';
              foreach ($serviceThemes as $keyword => $theme) {
                  if (stripos($service['title'], $keyword) !== false) {
                      $serviceThemeClass = ' service-card--' . $theme;
                      break;
                  }
              }
              ?>
              <a
                class="service-card<?= $serviceThemeClass ?>"
                data-reveal="up"
                href="servicio.php?id=<?= (int) $service['id'] ?>"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Más información sobre <?= htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8') ?>"
              >
                <?php if (is_string($service['image_path']) && preg_match('#\Auploads/services/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $service['image_path'])): ?>
                  <img class="service-card__image" src="<?= htmlspecialchars($service['image_path'], ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true" loading="lazy">
                <?php endif; ?>
                <span class="service-card__symbol" aria-hidden="true"><?= htmlspecialchars($service['icon'] ?: '✳', ENT_QUOTES, 'UTF-8') ?></span>
                <h3><?= htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8') ?></p>
              </a>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="empty-state">Estamos preparando nuestros servicios. Vuelve pronto.</p>
        <?php endif; ?>
      </div>
    </section>

    <section id="proyectos" class="projects">
      <div class="container projects__layout">
        <div>
          <p class="section__eyebrow" data-reveal="up">NUESTRO TRABAJO</p>
          <h2 class="section__title" data-reveal="up">Cada idea merece una identidad propia.</h2>
        </div>
        <div class="projects__content" data-reveal="up">
          <p>
            Explora los proyectos de Titans y descubre cómo las ideas se convierten en marcas.
          </p>
          <div class="projects__actions">
            <a href="portafolio.php" class="btn btn--primary">Explorar portafolio</a>
            <a href="https://www.instagram.com/empresatitans/" class="btn btn--outline" target="_blank" rel="noopener noreferrer">
            Ver proyectos en Instagram
            </a>
          </div>
        </div>
      </div>
      <?php if ($featuredProjects): ?>
        <div class="container portfolio-grid projects__featured">
          <?php foreach ($featuredProjects as $project): ?>
            <a class="portfolio-card" data-reveal="scale" href="proyecto.php?id=<?= (int) $project['id'] ?>">
              <?php if (is_string($project['cover_image']) && preg_match('#\Auploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $project['cover_image'])): ?>
                <img class="portfolio-card__image" src="<?= htmlspecialchars($project['cover_image'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
              <?php else: ?>
                <span class="portfolio-card__placeholder" aria-hidden="true">TITANS</span>
              <?php endif; ?>
              <span class="portfolio-card__body">
                <span class="portfolio-card__meta">
                  <span><?= htmlspecialchars($project['category_name'] ?? 'Proyecto', ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="portfolio-card__featured">Destacado</span>
                </span>
                <strong class="portfolio-card__title"><?= htmlspecialchars($project['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                <?php if (is_string($project['client_name']) && $project['client_name'] !== ''): ?>
                  <span class="portfolio-card__client"><?= htmlspecialchars($project['client_name'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <?php if ($testimonials): ?>
      <section class="testimonials" aria-labelledby="testimonials-title">
        <div class="container">
          <p class="section__eyebrow" data-reveal="up">CLIENTES</p>
          <h2 class="section__title" id="testimonials-title" data-reveal="up">Lo que dicen de nuestro trabajo</h2>
          <div class="testimonials__grid">
            <?php foreach ($testimonials as $testimonial): ?>
              <figure class="testimonial-card" data-reveal="up">
                <blockquote><?= htmlspecialchars($testimonial['quote'], ENT_QUOTES, 'UTF-8') ?></blockquote>
                <figcaption>
                  <strong><?= htmlspecialchars($testimonial['client_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                  <?php if (is_string($testimonial['company']) && trim($testimonial['company']) !== ''): ?>
                    <span><?= htmlspecialchars($testimonial['company'], ENT_QUOTES, 'UTF-8') ?></span>
                  <?php endif; ?>
                </figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <section id="contacto" class="contact">
      <div class="container contact__content" data-reveal="up">
        <p class="section__eyebrow">HABLEMOS</p>
        <h2 class="section__title">¿Tienes una idea en mente?</h2>
        <p class="contact__text">Cuéntanos qué quieres crear y conversemos.</p>
        <a href="https://wa.me/593996440836" class="btn btn--primary" target="_blank" rel="noopener noreferrer">
          Escríbenos por WhatsApp · 099 644 0836
        </a>

        <?php if (!empty($contactFlash['success'])): ?>
          <p class="contact__status contact__status--success" role="status"><?= htmlspecialchars($contactFlash['success'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($contactErrors): ?>
          <div class="contact__status contact__status--error" role="alert">
            <p>Revisa estos datos antes de enviar:</p>
            <ul>
              <?php foreach ($contactErrors as $error): ?>
                <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <details class="contact-form-disclosure" id="contactFormDisclosure" <?= $showContactForm ? 'open' : '' ?>>
          <summary class="btn btn--primary contact-form-disclosure__toggle">Contáctanos</summary>
          <form class="contact-form" id="contactForm" method="post" action="contacto.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($contactCsrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <div class="contact-form__field">
              <label for="contactName">Nombre</label>
              <input id="contactName" name="name" type="text" autocomplete="name" minlength="2" maxlength="120" value="<?= htmlspecialchars($contactValues['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" aria-describedby="contactNameError" required>
              <span class="contact-form__error" id="contactNameError" aria-live="polite"></span>
            </div>

            <div class="contact-form__field">
              <label for="contactEmail">Correo electrónico</label>
              <input id="contactEmail" name="email" type="email" autocomplete="email" maxlength="190" value="<?= htmlspecialchars($contactValues['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" aria-describedby="contactEmailError" required>
              <span class="contact-form__error" id="contactEmailError" aria-live="polite"></span>
            </div>

            <div class="contact-form__field">
              <label for="contactSubject">Asunto <span>(opcional)</span></label>
              <input id="contactSubject" name="subject" type="text" maxlength="180" value="<?= htmlspecialchars($contactValues['subject'] ?? '', ENT_QUOTES, 'UTF-8') ?>" aria-describedby="contactSubjectError">
              <span class="contact-form__error" id="contactSubjectError" aria-live="polite"></span>
            </div>

            <div class="contact-form__field">
              <label for="contactMessage">Mensaje</label>
              <textarea id="contactMessage" name="message" minlength="10" maxlength="5000" rows="5" aria-describedby="contactMessageError" required><?= htmlspecialchars($contactValues['message'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
              <span class="contact-form__error" id="contactMessageError" aria-live="polite"></span>
            </div>

            <button class="btn btn--primary contact-form__submit" type="submit">Enviar mensaje</button>
          </form>
        </details>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container footer__grid">
      <div>
        <strong class="logo">TITANS</strong>
        <p class="footer__text">Create &amp; Evolve.</p>
      </div>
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

  <script src="main.js?v=<?= (int) filemtime(__DIR__ . '/main.js') ?>"></script>
</body>
</html>
