<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/media.php';
titans_admin_require_login();

$uploadDirectory = __DIR__ . '/../uploads/services';
$maxImageSize = 5 * 1024 * 1024;
$errors = [];
$newService = [
    'title' => '',
    'description' => '',
    'icon' => '✳',
    'sort_order' => '0',
    'is_visible' => '1',
];
$editValues = [];

function titans_service_unique_slug($title, $serviceId)
{
    global $pdo;

    $slugSource = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    $baseSlug = strtolower((string) $slugSource);
    $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $baseSlug), '-');
    $baseSlug = substr($baseSlug !== '' ? $baseSlug : 'servicio', 0, 160);

    for ($suffix = 1; $suffix < 10000; $suffix++) {
        $slug = $suffix === 1
            ? $baseSlug
            : substr($baseSlug, 0, 170 - strlen((string) $suffix) - 1) . '-' . $suffix;

        if ($serviceId > 0) {
            $statement = $pdo->prepare('SELECT id FROM services WHERE slug = :slug AND id <> :id LIMIT 1');
            $statement->execute(['slug' => $slug, 'id' => $serviceId]);
        } else {
            $statement = $pdo->prepare('SELECT id FROM services WHERE slug = :slug LIMIT 1');
            $statement->execute(['slug' => $slug]);
        }

        if (!$statement->fetchColumn()) {
            return $slug;
        }
    }

    return '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!titans_admin_valid_csrf()) {
        http_response_code(400);
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
    } else {
        $actionInput = $_POST['action'] ?? '';
        $action = is_string($actionInput) ? $actionInput : '';

        if ($action === 'delete') {
            $idInput = $_POST['id'] ?? '';
            $serviceId = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

            if ($serviceId === false) {
                $errors[] = 'Selecciona un servicio válido para eliminar.';
            } else {
                $statement = $pdo->prepare('SELECT image_path FROM services WHERE id = :id');
                $statement->execute(['id' => $serviceId]);
                $service = $statement->fetch();

                if (!$service) {
                    $errors[] = 'El servicio que intentas eliminar ya no existe.';
                } else {
                    try {
                        $deleteStatement = $pdo->prepare('DELETE FROM services WHERE id = :id');
                        $deleteStatement->execute(['id' => $serviceId]);

                        if (!titans_admin_remove_image($service['image_path'], 'uploads/services', $uploadDirectory)) {
                            error_log('No se pudo eliminar la imagen del servicio ' . $serviceId);
                        }

                        header('Location: services.php?deleted=1');
                        exit;
                    } catch (PDOException $exception) {
                        error_log($exception->getMessage());
                        $errors[] = 'No se pudo eliminar el servicio. Inténtalo de nuevo.';
                    }
                }
            }
        } elseif ($action === 'save') {
            $idInput = $_POST['id'] ?? '';
            $serviceId = '';
            if (!array_key_exists('id', $_POST) || !is_string($idInput)) {
                $serviceId = false;
                $errors[] = 'El identificador del servicio no es válido.';
            } elseif ($idInput !== '') {
                $serviceId = filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($serviceId === false) {
                    $errors[] = 'El identificador del servicio no es válido.';
                }
            }

            $titleInput = $_POST['title'] ?? '';
            $descriptionInput = $_POST['description'] ?? '';
            $iconInput = $_POST['icon'] ?? '';
            $sortOrderInput = $_POST['sort_order'] ?? '';
            $visibleInput = $_POST['is_visible'] ?? '0';

            $title = is_string($titleInput) ? trim($titleInput) : '';
            $description = is_string($descriptionInput) ? trim($descriptionInput) : '';
            $icon = is_string($iconInput) ? trim($iconInput) : '';
            $sortOrder = is_string($sortOrderInput) ? filter_var($sortOrderInput, FILTER_VALIDATE_INT) : false;
            $isVisible = is_string($visibleInput) && in_array($visibleInput, ['0', '1'], true)
                ? (int) $visibleInput
                : -1;
            $titleLength = preg_match_all('/./u', $title);
            $descriptionLength = preg_match_all('/./u', $description);
            $iconLength = preg_match_all('/./u', $icon);

            if ($titleLength === false || $titleLength < 1 || $titleLength > 160) {
                $errors[] = 'El título es obligatorio y no debe superar 160 caracteres.';
            }

            if ($descriptionLength === false || $descriptionLength < 1 || $descriptionLength > 5000) {
                $errors[] = 'La descripción es obligatoria y no debe superar 5000 caracteres.';
            }

            if ($iconLength === false || $iconLength > 100) {
                $errors[] = 'El icono no debe superar 100 caracteres.';
            }

            if ($sortOrder === false || $sortOrder < 0) {
                $errors[] = 'El orden debe ser un número entero igual o mayor que cero.';
            }

            if ($isVisible < 0) {
                $errors[] = 'El estado de visibilidad no es válido.';
            }

            $newService = [
                'title' => $title,
                'description' => $description,
                'icon' => $icon,
                'sort_order' => is_string($sortOrderInput) ? $sortOrderInput : '',
                'is_visible' => (string) $isVisible,
            ];

            if (is_int($serviceId)) {
                $editValues[$serviceId] = $newService;
            }

            $currentImagePath = null;
            if ($serviceId !== '' && $serviceId !== false) {
                $currentStatement = $pdo->prepare('SELECT image_path FROM services WHERE id = :id');
                $currentStatement->execute(['id' => $serviceId]);
                $currentService = $currentStatement->fetch();

                if (!$currentService) {
                    $errors[] = 'El servicio que intentas editar ya no existe.';
                } else {
                    $currentImagePath = $currentService['image_path'];
                }
            }

            $uploadedImage = titans_admin_upload_image($_FILES['image'] ?? null, $maxImageSize, $errors);
            if (!$errors) {
                try {
                    $slug = titans_service_unique_slug($title, $serviceId === '' ? 0 : $serviceId);
                    if ($slug === '') {
                        $errors[] = 'No se pudo crear un identificador único para el servicio.';
                    } else {
                        $imagePath = $currentImagePath;
                        $newImagePath = null;

                        if ($uploadedImage !== null) {
                            $newImagePath = titans_admin_store_image_upload(
                                $uploadedImage,
                                $uploadDirectory,
                                'uploads/services',
                                $errors
                            );
                            $imagePath = $newImagePath ?? $currentImagePath;
                        }

                        if (!$errors) {
                            $values = [
                                'title' => $title,
                                'slug' => $slug,
                                'description' => $description,
                                'icon' => $icon !== '' ? $icon : null,
                                'image_path' => $imagePath,
                                'sort_order' => $sortOrder,
                                'is_visible' => $isVisible,
                            ];

                            if ($serviceId === '') {
                                $statement = $pdo->prepare(
                                    'INSERT INTO services (title, slug, description, icon, image_path, sort_order, is_visible)
                                     VALUES (:title, :slug, :description, :icon, :image_path, :sort_order, :is_visible)'
                                );
                                $statement->execute($values);
                            } else {
                                $values['id'] = $serviceId;
                                $statement = $pdo->prepare(
                                    'UPDATE services
                                     SET title = :title, slug = :slug, description = :description,
                                         icon = :icon, image_path = :image_path,
                                         sort_order = :sort_order, is_visible = :is_visible
                                     WHERE id = :id'
                                );
                                $statement->execute($values);
                            }

                            if ($newImagePath !== null && $currentImagePath
                                && !titans_admin_remove_image($currentImagePath, 'uploads/services', $uploadDirectory)) {
                                error_log('No se pudo eliminar la imagen anterior del servicio ' . $serviceId);
                            }

                            header('Location: services.php?saved=1');
                            exit;
                        }

                        if (isset($newImagePath) && $newImagePath !== null) {
                            titans_admin_remove_image($newImagePath, 'uploads/services', $uploadDirectory);
                        }
                    }
                } catch (PDOException $exception) {
                    if (isset($newImagePath) && $newImagePath !== null) {
                        titans_admin_remove_image($newImagePath, 'uploads/services', $uploadDirectory);
                    }

                    error_log($exception->getMessage());
                    $errors[] = 'No se pudo guardar el servicio. Revisa si ya existe otro con el mismo título.';
                }
            }
        } else {
            $errors[] = 'La acción solicitada no es válida.';
        }
    }
}

$services = $pdo->query(
    'SELECT id, title, slug, description, icon, image_path, sort_order, is_visible
     FROM services
     ORDER BY sort_order, id'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrar servicios | Titans</title>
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
      <h1>Servicios</h1>
      <p class="intro">Crea y edita los servicios que aparecen en el sitio. Las imágenes JPG, PNG y WebP deben pesar hasta 5 MB.</p>

      <?php if (isset($_GET['saved'])): ?>
        <p class="message message--success">El servicio se guardó correctamente.</p>
      <?php endif; ?>
      <?php if (isset($_GET['deleted'])): ?>
        <p class="message message--success">El servicio se eliminó correctamente.</p>
      <?php endif; ?>
      <?php foreach ($errors as $error): ?>
        <p class="message message--error"><?= titans_admin_escape($error) ?></p>
      <?php endforeach; ?>

      <h2>Servicios existentes</h2>
      <?php if ($services): ?>
        <div class="service-list">
          <?php foreach ($services as $service): ?>
            <?php $formService = $editValues[$service['id']] ?? $service; ?>
            <details class="service-item"<?= isset($editValues[$service['id']]) ? ' open' : '' ?>>
              <summary>
                <?= titans_admin_escape($service['title']) ?>
                · <?= (int) $service['sort_order'] ?>
                · <?= (int) $service['is_visible'] === 1 ? 'Visible' : 'Oculto' ?>
              </summary>
              <form class="service-form" method="post" action="services.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">

                <label for="title-<?= (int) $service['id'] ?>">Título</label>
                <input id="title-<?= (int) $service['id'] ?>" name="title" type="text" maxlength="160" value="<?= titans_admin_escape($formService['title']) ?>" required>

                <label for="description-<?= (int) $service['id'] ?>">Descripción</label>
                <textarea id="description-<?= (int) $service['id'] ?>" name="description" maxlength="5000" required><?= titans_admin_escape($formService['description']) ?></textarea>

                <label for="icon-<?= (int) $service['id'] ?>">Icono (emoji o símbolo)</label>
                <input id="icon-<?= (int) $service['id'] ?>" name="icon" type="text" maxlength="100" value="<?= titans_admin_escape($formService['icon'] ?? '') ?>">

                <label for="order-<?= (int) $service['id'] ?>">Orden</label>
                <input id="order-<?= (int) $service['id'] ?>" name="sort_order" type="number" min="0" step="1" value="<?= (int) $formService['sort_order'] ?>" required>

                <label class="service-form__visibility" for="visible-<?= (int) $service['id'] ?>">
                  <input type="hidden" name="is_visible" value="0">
                  <input id="visible-<?= (int) $service['id'] ?>" name="is_visible" type="checkbox" value="1"<?= (int) $formService['is_visible'] === 1 ? ' checked' : '' ?>>
                  Visible en el sitio
                </label>

                <?php if (is_string($service['image_path']) && preg_match('#\Auploads/services/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $service['image_path'])): ?>
                  <img class="service-preview" src="../<?= titans_admin_escape($service['image_path']) ?>" alt="">
                <?php endif; ?>
                <label for="image-<?= (int) $service['id'] ?>">Cambiar imagen (opcional)</label>
                <input id="image-<?= (int) $service['id'] ?>" name="image" type="file" accept="image/jpeg,image/png,image/webp">

                <div class="service-form__actions">
                  <button class="button" type="submit">Guardar cambios</button>
                </div>
              </form>

              <form class="service-form" method="post" action="services.php">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $service['id'] ?>">
                <div class="service-form__actions">
                  <button class="button button--danger" type="submit">Eliminar servicio</button>
                </div>
              </form>
            </details>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="intro">Todavía no hay servicios registrados.</p>
      <?php endif; ?>

      <h2>Agregar servicio</h2>
      <form class="service-form" method="post" action="services.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">

        <label for="new-title">Título</label>
        <input id="new-title" name="title" type="text" maxlength="160" value="<?= titans_admin_escape($newService['title']) ?>" required>

        <label for="new-description">Descripción</label>
        <textarea id="new-description" name="description" maxlength="5000" required><?= titans_admin_escape($newService['description']) ?></textarea>

        <label for="new-icon">Icono (emoji o símbolo)</label>
        <input id="new-icon" name="icon" type="text" maxlength="100" value="<?= titans_admin_escape($newService['icon']) ?>">

        <label for="new-order">Orden</label>
        <input id="new-order" name="sort_order" type="number" min="0" step="1" value="<?= titans_admin_escape($newService['sort_order']) ?>" required>

        <label class="service-form__visibility" for="new-visible">
          <input type="hidden" name="is_visible" value="0">
          <input id="new-visible" name="is_visible" type="checkbox" value="1"<?= $newService['is_visible'] === '1' ? ' checked' : '' ?>>
          Visible en el sitio
        </label>

        <label for="new-image">Imagen (opcional)</label>
        <input id="new-image" name="image" type="file" accept="image/jpeg,image/png,image/webp">

        <div class="service-form__actions">
          <button class="button" type="submit">Crear servicio</button>
        </div>
      </form>

      <a class="back-link" href="dashboard.php">Volver al panel</a>
    </section>
  </main>
</body>
</html>
