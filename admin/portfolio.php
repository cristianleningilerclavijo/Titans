<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/media.php';
titans_admin_require_login();

$uploadDirectory = __DIR__ . '/../uploads/portfolio';
$relativeUploadDirectory = 'uploads/portfolio';
$maxImageSize = 5 * 1024 * 1024;
$errors = [];
$editValues = [];
$newProject = [
    'title' => '',
    'client_name' => '',
    'description' => '',
    'category_id' => '',
    'sort_order' => '0',
    'is_visible' => '1',
    'is_featured' => '0',
];
$categoryValues = [];
$newCategoryName = '';

function titans_portfolio_unique_slug($title, $table, $id)
{
    global $pdo;

    $slugSource = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    $baseSlug = strtolower((string) $slugSource);
    $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $baseSlug), '-');
    $maximumLength = $table === 'projects' ? 190 : 130;
    $fallbackSlug = $table === 'projects' ? 'proyecto' : 'categoria';
    $baseSlug = substr($baseSlug !== '' ? $baseSlug : $fallbackSlug, 0, $maximumLength);

    for ($suffix = 1; $suffix < 10000; $suffix++) {
        $slug = $suffix === 1
            ? $baseSlug
            : substr($baseSlug, 0, $maximumLength - strlen((string) $suffix) - 1) . '-' . $suffix;

        if ($id > 0) {
            $statement = $pdo->prepare("SELECT id FROM {$table} WHERE slug = :slug AND id <> :id LIMIT 1");
            $statement->execute(['slug' => $slug, 'id' => $id]);
        } else {
            $statement = $pdo->prepare("SELECT id FROM {$table} WHERE slug = :slug LIMIT 1");
            $statement->execute(['slug' => $slug]);
        }

        if (!$statement->fetchColumn()) {
            return $slug;
        }
    }

    return '';
}

function titans_portfolio_valid_id($value)
{
    return is_string($value)
        ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
        : false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!titans_admin_valid_csrf()) {
        http_response_code(400);
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
    } else {
        $actionInput = $_POST['action'] ?? '';
        $action = is_string($actionInput) ? $actionInput : '';

        if ($action === 'save_category') {
            $idInput = $_POST['category_id'] ?? '';
            $categoryId = '';
            if (!array_key_exists('category_id', $_POST) || !is_string($idInput)) {
                $categoryId = false;
                $errors[] = 'El identificador de la categoría no es válido.';
            } elseif ($idInput !== '') {
                $categoryId = titans_portfolio_valid_id($idInput);
                if ($categoryId === false) {
                    $errors[] = 'El identificador de la categoría no es válido.';
                }
            }

            $nameInput = $_POST['category_name'] ?? '';
            $categoryName = is_string($nameInput) ? trim($nameInput) : '';
            $nameLength = preg_match_all('/./u', $categoryName);
            if ($nameLength === false || $nameLength < 1 || $nameLength > 120) {
                $errors[] = 'El nombre de la categoría es obligatorio y no debe superar 120 caracteres.';
            }

            $newCategoryName = $categoryName;
            if (is_int($categoryId)) {
                $categoryValues[$categoryId] = $categoryName;
            }

            if (!$errors) {
                try {
                    $slug = titans_portfolio_unique_slug($categoryName, 'portfolio_categories', $categoryId === '' ? 0 : $categoryId);
                    if ($slug === '') {
                        $errors[] = 'No se pudo crear un identificador único para la categoría.';
                    } elseif ($categoryId === '') {
                        $statement = $pdo->prepare('INSERT INTO portfolio_categories (name, slug) VALUES (:name, :slug)');
                        $statement->execute(['name' => $categoryName, 'slug' => $slug]);
                    } else {
                        $statement = $pdo->prepare('UPDATE portfolio_categories SET name = :name, slug = :slug WHERE id = :id');
                        $statement->execute(['name' => $categoryName, 'slug' => $slug, 'id' => $categoryId]);
                    }

                    if (!$errors) {
                        header('Location: portfolio.php?category_saved=1');
                        exit;
                    }
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $errors[] = 'No se pudo guardar la categoría. Puede que ya exista otra con ese nombre.';
                }
            }
        } elseif ($action === 'delete_category') {
            $categoryId = titans_portfolio_valid_id($_POST['category_id'] ?? null);
            if ($categoryId === false) {
                $errors[] = 'Selecciona una categoría válida para eliminar.';
            } else {
                try {
                    $statement = $pdo->prepare('DELETE FROM portfolio_categories WHERE id = :id');
                    $statement->execute(['id' => $categoryId]);
                    if ($statement->rowCount() < 1) {
                        $errors[] = 'La categoría que intentas eliminar ya no existe.';
                    } else {
                        header('Location: portfolio.php?category_deleted=1');
                        exit;
                    }
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $errors[] = 'No se pudo eliminar la categoría.';
                }
            }
        } elseif ($action === 'save_project') {
            $idInput = $_POST['id'] ?? '';
            $projectId = '';
            if (!array_key_exists('id', $_POST) || !is_string($idInput)) {
                $projectId = false;
                $errors[] = 'El identificador del proyecto no es válido.';
            } elseif ($idInput !== '') {
                $projectId = titans_portfolio_valid_id($idInput);
                if ($projectId === false) {
                    $errors[] = 'El identificador del proyecto no es válido.';
                }
            }

            $titleInput = $_POST['title'] ?? '';
            $clientInput = $_POST['client_name'] ?? '';
            $descriptionInput = $_POST['description'] ?? '';
            $categoryInput = $_POST['category_id'] ?? '';
            $sortInput = $_POST['sort_order'] ?? '';
            $visibleInput = $_POST['is_visible'] ?? '0';
            $featuredInput = $_POST['is_featured'] ?? '0';

            $title = is_string($titleInput) ? trim($titleInput) : '';
            $clientName = is_string($clientInput) ? trim($clientInput) : '';
            $description = is_string($descriptionInput) ? trim($descriptionInput) : '';
            $categoryId = '';
            if (!is_string($categoryInput)) {
                $categoryId = false;
                $errors[] = 'La categoría seleccionada no es válida.';
            } elseif ($categoryInput !== '') {
                $categoryId = titans_portfolio_valid_id($categoryInput);
                if ($categoryId === false) {
                    $errors[] = 'La categoría seleccionada no es válida.';
                }
            }

            $sortOrder = is_string($sortInput) ? filter_var($sortInput, FILTER_VALIDATE_INT) : false;
            $isVisible = is_string($visibleInput) && in_array($visibleInput, ['0', '1'], true)
                ? (int) $visibleInput
                : -1;
            $isFeatured = is_string($featuredInput) && in_array($featuredInput, ['0', '1'], true)
                ? (int) $featuredInput
                : -1;
            $titleLength = preg_match_all('/./u', $title);
            $clientLength = preg_match_all('/./u', $clientName);
            $descriptionLength = preg_match_all('/./u', $description);

            if ($titleLength === false || $titleLength < 1 || $titleLength > 180) {
                $errors[] = 'El título es obligatorio y no debe superar 180 caracteres.';
            }
            if ($clientLength === false || $clientLength > 160) {
                $errors[] = 'El nombre del cliente no debe superar 160 caracteres.';
            }
            if ($descriptionLength === false || $descriptionLength > 5000) {
                $errors[] = 'La descripción no debe superar 5000 caracteres.';
            }
            if ($sortOrder === false || $sortOrder < 0 || $sortOrder > 2147483647) {
                $errors[] = 'El orden debe ser un entero entre 0 y 2147483647.';
            }
            if ($isVisible < 0 || $isFeatured < 0) {
                $errors[] = 'El estado del proyecto no es válido.';
            }
            if (is_int($categoryId)) {
                $categoryStatement = $pdo->prepare('SELECT id FROM portfolio_categories WHERE id = :id');
                $categoryStatement->execute(['id' => $categoryId]);
                if (!$categoryStatement->fetchColumn()) {
                    $errors[] = 'La categoría seleccionada ya no existe.';
                }
            }

            $newProject = [
                'title' => $title,
                'client_name' => $clientName,
                'description' => $description,
                'category_id' => is_int($categoryId) ? (string) $categoryId : '',
                'sort_order' => is_string($sortInput) ? $sortInput : '',
                'is_visible' => (string) $isVisible,
                'is_featured' => (string) $isFeatured,
            ];
            if (is_int($projectId)) {
                $editValues[$projectId] = $newProject;
            }

            $currentStatement = null;
            $currentProject = null;
            if (is_int($projectId)) {
                $currentStatement = $pdo->prepare('SELECT cover_image FROM projects WHERE id = :id');
                $currentStatement->execute(['id' => $projectId]);
                $currentProject = $currentStatement->fetch();
                if (!$currentProject) {
                    $errors[] = 'El proyecto que intentas editar ya no existe.';
                }
            }

            $coverUpload = titans_admin_upload_image($_FILES['cover_image'] ?? null, $maxImageSize, $errors);
            $galleryUploads = titans_admin_upload_images($_FILES['gallery_images'] ?? null, $maxImageSize, 10, $errors);

            if (!$errors) {
                $createdPaths = [];
                $newCoverPath = null;
                try {
                    $slug = titans_portfolio_unique_slug($title, 'projects', $projectId === '' ? 0 : $projectId);
                    if ($slug === '') {
                        $errors[] = 'No se pudo crear un identificador único para el proyecto.';
                    }

                    $coverPath = $currentProject ? $currentProject['cover_image'] : null;
                    if (!$errors && $coverUpload !== null) {
                        $newCoverPath = titans_admin_store_image_upload(
                            $coverUpload,
                            $uploadDirectory,
                            $relativeUploadDirectory,
                            $errors
                        );
                        if ($newCoverPath !== null) {
                            $createdPaths[] = $newCoverPath;
                            $coverPath = $newCoverPath;
                        }
                    }

                    $galleryPaths = [];
                    if (!$errors) {
                        foreach ($galleryUploads as $galleryUpload) {
                            $galleryPath = titans_admin_store_image_upload(
                                $galleryUpload,
                                $uploadDirectory,
                                $relativeUploadDirectory,
                                $errors
                            );
                            if ($galleryPath !== null) {
                                $createdPaths[] = $galleryPath;
                                $galleryPaths[] = $galleryPath;
                            }
                            if ($errors) {
                                break;
                            }
                        }
                    }

                    if (!$errors) {
                        $pdo->beginTransaction();
                        $values = [
                            'category_id' => $categoryId === '' ? null : $categoryId,
                            'title' => $title,
                            'slug' => $slug,
                            'client_name' => $clientName !== '' ? $clientName : null,
                            'description' => $description !== '' ? $description : null,
                            'cover_image' => $coverPath,
                            'is_featured' => $isFeatured,
                            'is_visible' => $isVisible,
                            'sort_order' => $sortOrder,
                        ];

                        if ($projectId === '') {
                            $statement = $pdo->prepare(
                                'INSERT INTO projects
                                 (category_id, title, slug, client_name, description, cover_image, is_featured, is_visible, sort_order)
                                 VALUES
                                 (:category_id, :title, :slug, :client_name, :description, :cover_image, :is_featured, :is_visible, :sort_order)'
                            );
                            $statement->execute($values);
                            $projectId = (int) $pdo->lastInsertId();
                        } else {
                            $values['id'] = $projectId;
                            $statement = $pdo->prepare(
                                'UPDATE projects
                                 SET category_id = :category_id, title = :title, slug = :slug,
                                     client_name = :client_name, description = :description,
                                     cover_image = :cover_image, is_featured = :is_featured,
                                     is_visible = :is_visible, sort_order = :sort_order
                                 WHERE id = :id'
                            );
                            $statement->execute($values);
                        }

                        if ($galleryPaths) {
                            $sortStatement = $pdo->prepare(
                                'SELECT COALESCE(MAX(sort_order), -1) + 1
                                 FROM project_images
                                 WHERE project_id = :project_id'
                            );
                            $sortStatement->execute(['project_id' => $projectId]);
                            $nextImageOrder = (int) $sortStatement->fetchColumn();
                            $imageStatement = $pdo->prepare(
                                'INSERT INTO project_images (project_id, image_path, alt_text, sort_order)
                                 VALUES (:project_id, :image_path, :alt_text, :sort_order)'
                            );
                            foreach ($galleryPaths as $index => $galleryPath) {
                                $imageStatement->execute([
                                    'project_id' => $projectId,
                                    'image_path' => $galleryPath,
                                    'alt_text' => $title,
                                    'sort_order' => $nextImageOrder + $index,
                                ]);
                            }
                        }

                        $pdo->commit();
                        if ($newCoverPath !== null && $currentProject && $currentProject['cover_image']
                            && !titans_admin_remove_image($currentProject['cover_image'], $relativeUploadDirectory, $uploadDirectory)) {
                            error_log('No se pudo eliminar la portada anterior del proyecto ' . $projectId);
                        }

                        header('Location: portfolio.php?project_saved=1');
                        exit;
                    }
                } catch (PDOException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log($exception->getMessage());
                    $errors[] = 'No se pudo guardar el proyecto. Revisa si ya existe otro con el mismo título.';
                }

                foreach ($createdPaths as $createdPath) {
                    titans_admin_remove_image($createdPath, $relativeUploadDirectory, $uploadDirectory);
                }
            }
        } elseif ($action === 'delete_image') {
            $imageId = titans_portfolio_valid_id($_POST['image_id'] ?? null);
            if ($imageId === false) {
                $errors[] = 'Selecciona una imagen válida para eliminar.';
            } else {
                $statement = $pdo->prepare('SELECT image_path FROM project_images WHERE id = :id');
                $statement->execute(['id' => $imageId]);
                $image = $statement->fetch();

                if (!$image) {
                    $errors[] = 'La imagen que intentas eliminar ya no existe.';
                } else {
                    $deleteStatement = $pdo->prepare('DELETE FROM project_images WHERE id = :id');
                    $deleteStatement->execute(['id' => $imageId]);
                    if (!titans_admin_remove_image($image['image_path'], $relativeUploadDirectory, $uploadDirectory)) {
                        error_log('No se pudo eliminar la imagen de galería ' . $imageId);
                    }
                    header('Location: portfolio.php?image_deleted=1');
                    exit;
                }
            }
        } elseif ($action === 'delete_project') {
            $projectId = titans_portfolio_valid_id($_POST['id'] ?? null);
            if ($projectId === false) {
                $errors[] = 'Selecciona un proyecto válido para eliminar.';
            } else {
                $statement = $pdo->prepare('SELECT cover_image FROM projects WHERE id = :id');
                $statement->execute(['id' => $projectId]);
                $project = $statement->fetch();

                if (!$project) {
                    $errors[] = 'El proyecto que intentas eliminar ya no existe.';
                } else {
                    try {
                        $imagesStatement = $pdo->prepare('SELECT image_path FROM project_images WHERE project_id = :id');
                        $imagesStatement->execute(['id' => $projectId]);
                        $galleryPaths = $imagesStatement->fetchAll(PDO::FETCH_COLUMN);
                        $deleteStatement = $pdo->prepare('DELETE FROM projects WHERE id = :id');
                        $deleteStatement->execute(['id' => $projectId]);

                        if ($project['cover_image']
                            && !titans_admin_remove_image($project['cover_image'], $relativeUploadDirectory, $uploadDirectory)) {
                            error_log('No se pudo eliminar la portada del proyecto ' . $projectId);
                        }
                        foreach ($galleryPaths as $galleryPath) {
                            if (!titans_admin_remove_image($galleryPath, $relativeUploadDirectory, $uploadDirectory)) {
                                error_log('No se pudo eliminar una imagen del proyecto ' . $projectId);
                            }
                        }
                        header('Location: portfolio.php?project_deleted=1');
                        exit;
                    } catch (PDOException $exception) {
                        error_log($exception->getMessage());
                        $errors[] = 'No se pudo eliminar el proyecto.';
                    }
                }
            }
        } else {
            $errors[] = 'La acción solicitada no es válida.';
        }
    }
}

$categories = $pdo->query('SELECT id, name, slug FROM portfolio_categories ORDER BY name, id')->fetchAll();
$projects = $pdo->query(
    'SELECT p.id, p.category_id, p.title, p.slug, p.client_name, p.description, p.cover_image,
            p.is_featured, p.is_visible, p.sort_order, c.name AS category_name
     FROM projects p
     LEFT JOIN portfolio_categories c ON c.id = p.category_id
     ORDER BY p.sort_order, p.id'
)->fetchAll();
$galleryByProject = [];
foreach ($pdo->query(
    'SELECT id, project_id, image_path, alt_text, sort_order
     FROM project_images
     ORDER BY project_id, sort_order, id'
)->fetchAll() as $image) {
    $galleryByProject[$image['project_id']][] = $image;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrar portafolio | Titans</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <main class="dashboard dashboard--wide">
    <header class="dashboard__header">
      <a class="brand" href="dashboard.php">TITANS</a>
      <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
        <button class="button button--secondary" type="submit">Cerrar sesión</button>
      </form>
    </header>

    <section class="dashboard__content">
      <p class="eyebrow">PANEL ADMINISTRATIVO</p>
      <h1>Portafolio</h1>
      <p class="intro">Administra proyectos, categorías y galerías. Las imágenes JPG, PNG y WebP deben pesar hasta 5 MB cada una.</p>

      <?php if (isset($_GET['category_saved'])): ?><p class="message message--success">La categoría se guardó correctamente.</p><?php endif; ?>
      <?php if (isset($_GET['category_deleted'])): ?><p class="message message--success">La categoría se eliminó correctamente.</p><?php endif; ?>
      <?php if (isset($_GET['project_saved'])): ?><p class="message message--success">El proyecto se guardó correctamente.</p><?php endif; ?>
      <?php if (isset($_GET['project_deleted'])): ?><p class="message message--success">El proyecto se eliminó correctamente.</p><?php endif; ?>
      <?php if (isset($_GET['image_deleted'])): ?><p class="message message--success">La imagen se eliminó correctamente.</p><?php endif; ?>
      <?php foreach ($errors as $error): ?>
        <p class="message message--error"><?= titans_admin_escape($error) ?></p>
      <?php endforeach; ?>

      <h2>Categorías</h2>
      <?php if ($categories): ?>
        <div class="portfolio-category-list">
          <?php foreach ($categories as $category): ?>
            <div class="portfolio-category">
              <form class="service-form" method="post" action="portfolio.php">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="save_category">
                <input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>">
                <label for="category-<?= (int) $category['id'] ?>">Nombre</label>
                <input id="category-<?= (int) $category['id'] ?>" name="category_name" type="text" maxlength="120" value="<?= titans_admin_escape($categoryValues[$category['id']] ?? $category['name']) ?>" required>
                <button class="button" type="submit">Guardar categoría</button>
              </form>
              <form class="service-form" method="post" action="portfolio.php">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_category">
                <input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>">
                <button class="button button--danger" type="submit">Eliminar categoría</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="intro">Aún no hay categorías. Crea una para clasificar tus proyectos.</p>
      <?php endif; ?>

      <details class="service-item portfolio-add-category">
        <summary>Agregar categoría</summary>
        <form class="service-form" method="post" action="portfolio.php">
          <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
          <input type="hidden" name="action" value="save_category">
          <input type="hidden" name="category_id" value="">
          <label for="new-category">Nombre de la categoría</label>
          <input id="new-category" name="category_name" type="text" maxlength="120" value="<?= titans_admin_escape($newCategoryName) ?>" required>
          <button class="button" type="submit">Crear categoría</button>
        </form>
      </details>

      <h2>Proyectos existentes</h2>
      <?php if ($projects): ?>
        <div class="service-list">
          <?php foreach ($projects as $project): ?>
            <?php $formProject = $editValues[$project['id']] ?? $project; ?>
            <details class="service-item"<?= isset($editValues[$project['id']]) ? ' open' : '' ?>>
              <summary>
                <?= titans_admin_escape($project['title']) ?>
                · <?= titans_admin_escape($project['category_name'] ?? 'Sin categoría') ?>
                · <?= (int) $project['sort_order'] ?>
                · <?= (int) $project['is_visible'] === 1 ? 'Visible' : 'Oculto' ?>
                <?= (int) $project['is_featured'] === 1 ? ' · Destacado' : '' ?>
              </summary>
              <form class="service-form" method="post" action="portfolio.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="save_project">
                <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">

                <label for="title-<?= (int) $project['id'] ?>">Título</label>
                <input id="title-<?= (int) $project['id'] ?>" name="title" type="text" maxlength="180" value="<?= titans_admin_escape($formProject['title']) ?>" required>

                <label for="client-<?= (int) $project['id'] ?>">Cliente</label>
                <input id="client-<?= (int) $project['id'] ?>" name="client_name" type="text" maxlength="160" value="<?= titans_admin_escape($formProject['client_name'] ?? '') ?>">

                <label for="category-project-<?= (int) $project['id'] ?>">Categoría</label>
                <select id="category-project-<?= (int) $project['id'] ?>" name="category_id">
                  <option value="">Sin categoría</option>
                  <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>"<?= (string) ($formProject['category_id'] ?? '') === (string) $category['id'] ? ' selected' : '' ?>>
                      <?= titans_admin_escape($category['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>

                <label for="description-<?= (int) $project['id'] ?>">Descripción</label>
                <textarea id="description-<?= (int) $project['id'] ?>" name="description" maxlength="5000"><?= titans_admin_escape($formProject['description'] ?? '') ?></textarea>

                <label for="order-<?= (int) $project['id'] ?>">Orden</label>
                <input id="order-<?= (int) $project['id'] ?>" name="sort_order" type="number" min="0" max="2147483647" step="1" value="<?= (int) $formProject['sort_order'] ?>" required>

                <label class="service-form__visibility" for="visible-<?= (int) $project['id'] ?>">
                  <input type="hidden" name="is_visible" value="0">
                  <input id="visible-<?= (int) $project['id'] ?>" name="is_visible" type="checkbox" value="1"<?= (int) $formProject['is_visible'] === 1 ? ' checked' : '' ?>>
                  Visible en el portafolio
                </label>
                <label class="service-form__visibility" for="featured-<?= (int) $project['id'] ?>">
                  <input type="hidden" name="is_featured" value="0">
                  <input id="featured-<?= (int) $project['id'] ?>" name="is_featured" type="checkbox" value="1"<?= (int) $formProject['is_featured'] === 1 ? ' checked' : '' ?>>
                  Proyecto destacado
                </label>

                <?php if (is_string($project['cover_image']) && preg_match('#\Auploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $project['cover_image'])): ?>
                  <img class="service-preview" src="../<?= titans_admin_escape($project['cover_image']) ?>" alt="">
                <?php endif; ?>
                <label for="cover-<?= (int) $project['id'] ?>">Cambiar portada (opcional)</label>
                <input id="cover-<?= (int) $project['id'] ?>" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp">
                <label for="gallery-<?= (int) $project['id'] ?>">Agregar imágenes a la galería (máximo 10 por envío)</label>
                <input id="gallery-<?= (int) $project['id'] ?>" name="gallery_images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>

                <div class="service-form__actions">
                  <button class="button" type="submit">Guardar cambios</button>
                </div>
              </form>

              <?php if (!empty($galleryByProject[$project['id']])): ?>
                <div class="portfolio-gallery-manage">
                  <h3>Galería actual</h3>
                  <div class="portfolio-gallery-manage__grid">
                    <?php foreach ($galleryByProject[$project['id']] as $image): ?>
                      <?php if (preg_match('#\Auploads/portfolio/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $image['image_path'])): ?>
                        <div class="portfolio-gallery-manage__item">
                          <img src="../<?= titans_admin_escape($image['image_path']) ?>" alt="">
                          <form method="post" action="portfolio.php">
                            <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_image">
                            <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
                            <button class="button button--danger" type="submit">Eliminar imagen</button>
                          </form>
                        </div>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>

              <form class="service-form" method="post" action="portfolio.php">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_project">
                <input type="hidden" name="id" value="<?= (int) $project['id'] ?>">
                <div class="service-form__actions">
                  <button class="button button--danger" type="submit">Eliminar proyecto</button>
                  <a class="button button--secondary" href="../proyecto.php?id=<?= (int) $project['id'] ?>" target="_blank" rel="noopener noreferrer">Ver detalle público</a>
                </div>
              </form>
            </details>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="intro">Todavía no hay proyectos registrados.</p>
      <?php endif; ?>

      <h2 id="new-project">Agregar proyecto</h2>
      <form class="service-form portfolio-project-form" method="post" action="portfolio.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save_project">
        <input type="hidden" name="id" value="">

        <label for="new-title">Título</label>
        <input id="new-title" name="title" type="text" maxlength="180" value="<?= titans_admin_escape($newProject['title']) ?>" required>

        <label for="new-client">Cliente</label>
        <input id="new-client" name="client_name" type="text" maxlength="160" value="<?= titans_admin_escape($newProject['client_name']) ?>">

        <label for="new-category">Categoría</label>
        <select id="new-category" name="category_id">
          <option value="">Sin categoría</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>"<?= $newProject['category_id'] === (string) $category['id'] ? ' selected' : '' ?>>
              <?= titans_admin_escape($category['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label for="new-description">Descripción</label>
        <textarea id="new-description" name="description" maxlength="5000"><?= titans_admin_escape($newProject['description']) ?></textarea>

        <label for="new-order">Orden</label>
        <input id="new-order" name="sort_order" type="number" min="0" max="2147483647" step="1" value="<?= titans_admin_escape($newProject['sort_order']) ?>" required>

        <label class="service-form__visibility" for="new-visible">
          <input type="hidden" name="is_visible" value="0">
          <input id="new-visible" name="is_visible" type="checkbox" value="1"<?= $newProject['is_visible'] === '1' ? ' checked' : '' ?>>
          Visible en el portafolio
        </label>
        <label class="service-form__visibility" for="new-featured">
          <input type="hidden" name="is_featured" value="0">
          <input id="new-featured" name="is_featured" type="checkbox" value="1"<?= $newProject['is_featured'] === '1' ? ' checked' : '' ?>>
          Proyecto destacado
        </label>

        <label for="new-cover">Imagen de portada (JPG, PNG o WebP; hasta 5 MB)</label>
        <input id="new-cover" name="cover_image" type="file" accept="image/jpeg,image/png,image/webp">
        <label for="new-gallery">Galería (hasta 10 imágenes por envío, 5 MB cada una)</label>
        <input id="new-gallery" name="gallery_images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>

        <div class="service-form__actions">
          <button class="button" type="submit">Crear proyecto</button>
        </div>
      </form>

      <a class="back-link" href="dashboard.php">Volver al panel</a>
    </section>
  </main>
</body>
</html>
