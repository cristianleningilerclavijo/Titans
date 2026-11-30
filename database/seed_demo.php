<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../conexion.php';

$serviceSeeds = [
    ['Diseño gráfico', 'demo-diseno-grafico', 'Servicio de demostración para piezas gráficas y comunicación visual.', '✳'],
    ['Branding', 'demo-branding', 'Servicio de demostración para construir una identidad de marca.', '◈'],
    ['Gestión de redes sociales', 'demo-redes-sociales', 'Servicio de demostración para planificación y contenido digital.', '◎'],
    ['Marketing digital', 'demo-marketing-digital', 'Servicio de demostración para campañas y comunicación digital.', '↗'],
    ['Diseño web', 'demo-diseno-web', 'Servicio de demostración para experiencias web de marca.', '⌘'],
    ['Fotografía de producto', 'demo-fotografia-producto', 'Servicio de demostración para imágenes de productos y catálogos.', '▧'],
    ['Diseño editorial', 'demo-diseno-editorial', 'Servicio de demostración para publicaciones y piezas editoriales.', '▤'],
];

$categorySeeds = [
    'identidad' => ['Identidad de marca', 'identidad-de-marca'],
    'marketing' => ['Marketing digital', 'marketing-digital'],
    'editorial' => ['Diseño editorial', 'diseno-editorial'],
    'web' => ['Diseño web', 'diseno-web'],
    'campanas' => ['Campañas', 'campanas'],
];

$projectSeeds = [
    ['Identidad visual demo 01', 'identidad-visual-demo-01', 'Cliente demo 01', 'Proyecto de demostración para mostrar una propuesta de identidad visual. Reemplazar por un caso autorizado antes de publicar.', 'identidad', 1],
    ['Campaña digital demo 02', 'campana-digital-demo-02', 'Cliente demo 02', 'Proyecto de demostración para una campaña digital y sus piezas de comunicación.', 'marketing', 1],
    ['Diseño editorial demo 03', 'diseno-editorial-demo-03', 'Cliente demo 03', 'Proyecto de demostración de diseño editorial para una publicación de marca.', 'editorial', 1],
    ['Sitio web demo 04', 'sitio-web-demo-04', 'Cliente demo 04', 'Proyecto de demostración para una experiencia web informativa.', 'web', 0],
    ['Lanzamiento demo 05', 'lanzamiento-demo-05', 'Cliente demo 05', 'Proyecto de demostración para materiales de lanzamiento y promoción.', 'campanas', 0],
    ['Sistema gráfico demo 06', 'sistema-grafico-demo-06', 'Cliente demo 06', 'Proyecto de demostración de recursos gráficos para una marca.', 'identidad', 0],
    ['Contenido social demo 07', 'contenido-social-demo-07', 'Cliente demo 07', 'Proyecto de demostración de contenido para canales sociales.', 'marketing', 0],
    ['Catálogo demo 08', 'catalogo-demo-08', 'Cliente demo 08', 'Proyecto de demostración para un catálogo de productos.', 'editorial', 0],
];

$teamSeeds = [
    ['Integrante demo 01', 'Perfil de demostración', 'Registro ficticio para probar la sección del equipo. Reemplazar por información autorizada antes de publicar.'],
    ['Integrante demo 02', 'Perfil de demostración', 'Registro ficticio para probar la sección del equipo. Reemplazar por información autorizada antes de publicar.'],
    ['Integrante demo 03', 'Perfil de demostración', 'Registro ficticio para probar la sección del equipo. Reemplazar por información autorizada antes de publicar.'],
];

$testimonialSeeds = [
    ['Testimonio de demostración 01: texto ficticio para probar el diseño; no corresponde a un cliente real.', 'Cliente demo 01', 'Marca de ejemplo 01'],
    ['Testimonio de demostración 02: texto ficticio para probar el diseño; no corresponde a un cliente real.', 'Cliente demo 02', 'Marca de ejemplo 02'],
    ['Testimonio de demostración 03: texto ficticio para probar el diseño; no corresponde a un cliente real.', 'Cliente demo 03', 'Marca de ejemplo 03'],
    ['Testimonio de demostración 04: texto ficticio para probar el diseño; no corresponde a un cliente real.', 'Cliente demo 04', 'Marca de ejemplo 04'],
];

$serviceImageSeeds = [
    ['estrategia-de-marca', 'uploads/services/11111111111111111111111111111101.jpg'],
    ['identidad-visual-diseno', 'uploads/services/11111111111111111111111111111102.jpg'],
    ['gestion-redes-sociales', 'uploads/services/11111111111111111111111111111103.jpg'],
    ['publicidad-digital', 'uploads/services/11111111111111111111111111111104.jpg'],
    ['diseno-web', 'uploads/services/11111111111111111111111111111105.jpg'],
    ['activaciones-eventos', 'uploads/services/11111111111111111111111111111106.jpg'],
    ['registro-proteccion-marca', 'uploads/services/11111111111111111111111111111107.jpg'],
];

$projectImageSeeds = [
    ['identidad-visual-demo-01', 'uploads/portfolio/22222222222222222222222222222201.jpg'],
    ['campana-digital-demo-02', 'uploads/portfolio/22222222222222222222222222222202.jpg'],
    ['diseno-editorial-demo-03', 'uploads/portfolio/22222222222222222222222222222203.jpg'],
    ['sitio-web-demo-04', 'uploads/portfolio/22222222222222222222222222222204.jpg'],
    ['lanzamiento-demo-05', 'uploads/portfolio/22222222222222222222222222222205.jpg'],
    ['sistema-grafico-demo-06', 'uploads/portfolio/22222222222222222222222222222206.jpg'],
    ['contenido-social-demo-07', 'uploads/portfolio/22222222222222222222222222222207.jpg'],
    ['catalogo-demo-08', 'uploads/portfolio/22222222222222222222222222222208.jpg'],
];

$galleryImageSeeds = [
    ['identidad-visual-demo-01', 'uploads/portfolio/33333333333333333333333333333301.jpg', 'Gráfica abstracta de demostración para identidad visual'],
    ['campana-digital-demo-02', 'uploads/portfolio/33333333333333333333333333333302.jpg', 'Espacio de trabajo de demostración para campaña digital'],
    ['diseno-editorial-demo-03', 'uploads/portfolio/33333333333333333333333333333303.jpg', 'Composición visual de demostración para diseño editorial'],
];

$added = [
    'services' => 0,
    'categories' => 0,
    'projects' => 0,
    'team_members' => 0,
    'testimonials' => 0,
    'service_images' => 0,
    'project_covers' => 0,
    'gallery_images' => 0,
];

try {
    $pdo->beginTransaction();

    $serviceCount = (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
    foreach ($serviceSeeds as $index => $service) {
        if ($serviceCount >= 6) {
            break;
        }

        $check = $pdo->prepare('SELECT id FROM services WHERE slug = :slug LIMIT 1');
        $check->execute(['slug' => $service[1]]);
        if ($check->fetchColumn()) {
            continue;
        }

        $insert = $pdo->prepare(
            'INSERT INTO services (title, slug, description, icon, sort_order, is_visible)
             VALUES (:title, :slug, :description, :icon, :sort_order, 1)'
        );
        $insert->execute([
            'title' => $service[0],
            'slug' => $service[1],
            'description' => $service[2],
            'icon' => $service[3],
            'sort_order' => $serviceCount,
        ]);
        $serviceCount++;
        $added['services']++;
    }

    $projectCount = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
    $categoryIds = [];
    if ($projectCount < 8) {
        foreach ($categorySeeds as $key => $category) {
            $check = $pdo->prepare('SELECT id FROM portfolio_categories WHERE slug = :slug LIMIT 1');
            $check->execute(['slug' => $category[1]]);
            $categoryId = $check->fetchColumn();

            if (!$categoryId) {
                $insert = $pdo->prepare(
                    'INSERT INTO portfolio_categories (name, slug) VALUES (:name, :slug)'
                );
                $insert->execute(['name' => $category[0], 'slug' => $category[1]]);
                $categoryId = $pdo->lastInsertId();
                $added['categories']++;
            }

            $categoryIds[$key] = (int) $categoryId;
        }

        foreach ($projectSeeds as $index => $project) {
            if ($projectCount >= 8) {
                break;
            }

            $check = $pdo->prepare('SELECT id FROM projects WHERE slug = :slug LIMIT 1');
            $check->execute(['slug' => $project[1]]);
            if ($check->fetchColumn()) {
                continue;
            }

            $insert = $pdo->prepare(
                'INSERT INTO projects
                 (category_id, title, slug, client_name, description, is_featured, is_visible, sort_order)
                 VALUES (:category_id, :title, :slug, :client_name, :description, :is_featured, 1, :sort_order)'
            );
            $insert->execute([
                'category_id' => $categoryIds[$project[4]],
                'title' => $project[0],
                'slug' => $project[1],
                'client_name' => $project[2],
                'description' => $project[3],
                'is_featured' => $project[5],
                'sort_order' => $projectCount,
            ]);
            $projectCount++;
            $added['projects']++;
        }
    }

    $teamCount = (int) $pdo->query('SELECT COUNT(*) FROM team_members')->fetchColumn();
    foreach ($teamSeeds as $index => $member) {
        if ($teamCount >= 3) {
            break;
        }

        $check = $pdo->prepare('SELECT id FROM team_members WHERE name = :name LIMIT 1');
        $check->execute(['name' => $member[0]]);
        if ($check->fetchColumn()) {
            continue;
        }

        $insert = $pdo->prepare(
            'INSERT INTO team_members (name, position, biography, sort_order, is_visible)
             VALUES (:name, :position, :biography, :sort_order, 1)'
        );
        $insert->execute([
            'name' => $member[0],
            'position' => $member[1],
            'biography' => $member[2],
            'sort_order' => $teamCount,
        ]);
        $teamCount++;
        $added['team_members']++;
    }

    $testimonialCount = (int) $pdo->query('SELECT COUNT(*) FROM testimonials')->fetchColumn();
    foreach ($testimonialSeeds as $index => $testimonial) {
        if ($testimonialCount >= 4) {
            break;
        }

        $check = $pdo->prepare(
            'SELECT id FROM testimonials WHERE quote = :quote AND client_name = :client_name LIMIT 1'
        );
        $check->execute([
            'quote' => $testimonial[0],
            'client_name' => $testimonial[1],
        ]);
        if ($check->fetchColumn()) {
            continue;
        }

        $insert = $pdo->prepare(
            'INSERT INTO testimonials (quote, client_name, company, is_visible, sort_order)
             VALUES (:quote, :client_name, :company, 1, :sort_order)'
        );
        $insert->execute([
            'quote' => $testimonial[0],
            'client_name' => $testimonial[1],
            'company' => $testimonial[2],
            'sort_order' => $testimonialCount,
        ]);
        $testimonialCount++;
        $added['testimonials']++;
    }

    $serviceImageStatement = $pdo->prepare(
        'UPDATE services SET image_path = :image_path
         WHERE slug = :slug AND (image_path IS NULL OR image_path = :empty_path)'
    );
    foreach ($serviceImageSeeds as $serviceImage) {
        $serviceImageStatement->execute([
            'image_path' => $serviceImage[1],
            'slug' => $serviceImage[0],
            'empty_path' => '',
        ]);
        $added['service_images'] += $serviceImageStatement->rowCount();
    }

    $projectImageStatement = $pdo->prepare(
        'UPDATE projects SET cover_image = :cover_image
         WHERE slug = :slug AND (cover_image IS NULL OR cover_image = :empty_path)'
    );
    foreach ($projectImageSeeds as $projectImage) {
        $projectImageStatement->execute([
            'cover_image' => $projectImage[1],
            'slug' => $projectImage[0],
            'empty_path' => '',
        ]);
        $added['project_covers'] += $projectImageStatement->rowCount();
    }

    $projectIdStatement = $pdo->prepare('SELECT id FROM projects WHERE slug = :slug LIMIT 1');
    $galleryCountStatement = $pdo->prepare('SELECT COUNT(*) FROM project_images WHERE project_id = :project_id');
    $galleryInsertStatement = $pdo->prepare(
        'INSERT INTO project_images (project_id, image_path, alt_text, sort_order)
         VALUES (:project_id, :image_path, :alt_text, 0)'
    );
    foreach ($galleryImageSeeds as $galleryImage) {
        $projectIdStatement->execute(['slug' => $galleryImage[0]]);
        $projectId = $projectIdStatement->fetchColumn();
        if (!$projectId) {
            continue;
        }

        $galleryCountStatement->execute(['project_id' => $projectId]);
        if ((int) $galleryCountStatement->fetchColumn() > 0) {
            continue;
        }

        $galleryInsertStatement->execute([
            'project_id' => $projectId,
            'image_path' => $galleryImage[1],
            'alt_text' => $galleryImage[2],
        ]);
        $added['gallery_images']++;
    }

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($exception->getMessage());
    fwrite(STDERR, "No se pudo completar la carga demo. Revisa el registro de errores.\n");
    exit(1);
}

echo "Carga demo completada. Registros agregados: "
    . 'servicios=' . $added['services']
    . ', categorías=' . $added['categories']
    . ', proyectos=' . $added['projects']
    . ', equipo=' . $added['team_members']
    . ', testimonios=' . $added['testimonials']
    . ', imágenes de servicios=' . $added['service_images']
    . ', portadas de proyectos=' . $added['project_covers']
    . ', imágenes de galerías=' . $added['gallery_images']
    . PHP_EOL;
