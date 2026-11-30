<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/media.php';
titans_admin_require_login();

$uploadDirectory = __DIR__ . '/../uploads/team';
$relativeUploadDirectory = 'uploads/team';
$maxImageSize = 5 * 1024 * 1024;
$errors = [];
$editValues = [];
$newMember = [
    'name' => '',
    'position' => '',
    'biography' => '',
    'sort_order' => '0',
    'is_visible' => '1',
];

function titans_team_valid_id($value)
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

        if ($action === 'delete') {
            $memberId = titans_team_valid_id($_POST['id'] ?? null);
            if ($memberId === false) {
                $errors[] = 'Selecciona un integrante válido para eliminar.';
            } else {
                $statement = $pdo->prepare('SELECT photo_path FROM team_members WHERE id = :id');
                $statement->execute(['id' => $memberId]);
                $member = $statement->fetch();

                if (!$member) {
                    $errors[] = 'El integrante que intentas eliminar ya no existe.';
                } else {
                    try {
                        $deleteStatement = $pdo->prepare('DELETE FROM team_members WHERE id = :id');
                        $deleteStatement->execute(['id' => $memberId]);
                        if (!titans_admin_remove_image($member['photo_path'], $relativeUploadDirectory, $uploadDirectory)) {
                            error_log('No se pudo eliminar la foto del integrante ' . $memberId);
                        }
                        header('Location: team.php?deleted=1');
                        exit;
                    } catch (PDOException $exception) {
                        error_log($exception->getMessage());
                        $errors[] = 'No se pudo eliminar el integrante. Inténtalo de nuevo.';
                    }
                }
            }
        } elseif ($action === 'save') {
            $idInput = $_POST['id'] ?? '';
            $memberId = '';
            if (!array_key_exists('id', $_POST) || !is_string($idInput)) {
                $memberId = false;
                $errors[] = 'El identificador del integrante no es válido.';
            } elseif ($idInput !== '') {
                $memberId = titans_team_valid_id($idInput);
                if ($memberId === false) {
                    $errors[] = 'El identificador del integrante no es válido.';
                }
            }

            $nameInput = $_POST['name'] ?? '';
            $positionInput = $_POST['position'] ?? '';
            $biographyInput = $_POST['biography'] ?? '';
            $sortInput = $_POST['sort_order'] ?? '';
            $visibleInput = $_POST['is_visible'] ?? '0';
            $name = is_string($nameInput) ? trim($nameInput) : '';
            $position = is_string($positionInput) ? trim($positionInput) : '';
            $biography = is_string($biographyInput) ? trim($biographyInput) : '';
            $sortOrder = is_string($sortInput) ? filter_var($sortInput, FILTER_VALIDATE_INT) : false;
            $isVisible = is_string($visibleInput) && in_array($visibleInput, ['0', '1'], true)
                ? (int) $visibleInput
                : -1;
            $nameLength = preg_match_all('/./u', $name);
            $positionLength = preg_match_all('/./u', $position);
            $biographyLength = preg_match_all('/./u', $biography);

            if ($nameLength === false || $nameLength < 1 || $nameLength > 140) {
                $errors[] = 'El nombre es obligatorio y no debe superar 140 caracteres.';
            }
            if ($positionLength === false || $positionLength < 1 || $positionLength > 140) {
                $errors[] = 'El cargo es obligatorio y no debe superar 140 caracteres.';
            }
            if ($biographyLength === false || $biographyLength > 5000) {
                $errors[] = 'La biografía no debe superar 5000 caracteres.';
            }
            if ($sortOrder === false || $sortOrder < 0 || $sortOrder > 2147483647) {
                $errors[] = 'El orden debe ser un entero entre 0 y 2147483647.';
            }
            if ($isVisible < 0) {
                $errors[] = 'El estado de visibilidad no es válido.';
            }

            $newMember = [
                'name' => $name,
                'position' => $position,
                'biography' => $biography,
                'sort_order' => is_string($sortInput) ? $sortInput : '',
                'is_visible' => (string) $isVisible,
            ];
            if (is_int($memberId)) {
                $editValues[$memberId] = $newMember;
            }

            $currentMember = null;
            if (is_int($memberId)) {
                $currentStatement = $pdo->prepare('SELECT photo_path FROM team_members WHERE id = :id');
                $currentStatement->execute(['id' => $memberId]);
                $currentMember = $currentStatement->fetch();
                if (!$currentMember) {
                    $errors[] = 'El integrante que intentas editar ya no existe.';
                }
            }

            if (!$errors) {
                $upload = titans_admin_upload_image($_FILES['photo'] ?? null, $maxImageSize, $errors);
                $newPhotoPath = null;

                if (!$errors) {
                    try {
                        $photoPath = $currentMember ? $currentMember['photo_path'] : null;
                        if ($upload !== null) {
                            $newPhotoPath = titans_admin_store_image_upload(
                                $upload,
                                $uploadDirectory,
                                $relativeUploadDirectory,
                                $errors
                            );
                            if ($newPhotoPath !== null) {
                                $photoPath = $newPhotoPath;
                            }
                        }

                        if (!$errors) {
                            $values = [
                                'name' => $name,
                                'position' => $position,
                                'biography' => $biography !== '' ? $biography : null,
                                'photo_path' => $photoPath,
                                'sort_order' => $sortOrder,
                                'is_visible' => $isVisible,
                            ];

                            if ($memberId === '') {
                                $statement = $pdo->prepare(
                                    'INSERT INTO team_members
                                     (name, position, biography, photo_path, sort_order, is_visible)
                                     VALUES (:name, :position, :biography, :photo_path, :sort_order, :is_visible)'
                                );
                                $statement->execute($values);
                            } else {
                                $values['id'] = $memberId;
                                $statement = $pdo->prepare(
                                    'UPDATE team_members
                                     SET name = :name, position = :position, biography = :biography,
                                         photo_path = :photo_path, sort_order = :sort_order, is_visible = :is_visible
                                     WHERE id = :id'
                                );
                                $statement->execute($values);
                            }

                            if ($newPhotoPath !== null && $currentMember
                                && !titans_admin_remove_image($currentMember['photo_path'], $relativeUploadDirectory, $uploadDirectory)) {
                                error_log('No se pudo eliminar la foto anterior del integrante ' . $memberId);
                            }

                            header('Location: team.php?saved=1');
                            exit;
                        }
                    } catch (PDOException $exception) {
                        if ($newPhotoPath !== null) {
                            titans_admin_remove_image($newPhotoPath, $relativeUploadDirectory, $uploadDirectory);
                        }
                        error_log($exception->getMessage());
                        $errors[] = 'No se pudo guardar el integrante. Inténtalo de nuevo.';
                    }
                }
            }
        } else {
            $errors[] = 'La acción solicitada no es válida.';
        }
    }
}

$members = $pdo->query(
    'SELECT id, name, position, biography, photo_path, sort_order, is_visible
     FROM team_members
     ORDER BY sort_order, id'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrar equipo | Titans</title>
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
      <h1>Equipo</h1>
      <p class="intro">Administra los perfiles que aparecen en la sección Nosotros. Las fotos JPG, PNG y WebP pueden pesar hasta 5 MB.</p>

      <?php if (isset($_GET['saved'])): ?><p class="message message--success">El integrante se guardó correctamente.</p><?php endif; ?>
      <?php if (isset($_GET['deleted'])): ?><p class="message message--success">El integrante se eliminó correctamente.</p><?php endif; ?>
      <?php foreach ($errors as $error): ?><p class="message message--error"><?= titans_admin_escape($error) ?></p><?php endforeach; ?>

      <h2>Integrantes existentes</h2>
      <?php if ($members): ?>
        <div class="service-list">
          <?php foreach ($members as $member): ?>
            <?php $formMember = $editValues[$member['id']] ?? $member; ?>
            <details class="service-item"<?= isset($editValues[$member['id']]) ? ' open' : '' ?>>
              <summary><?= titans_admin_escape($member['name']) ?> · <?= titans_admin_escape($member['position']) ?> · <?= (int) $member['is_visible'] === 1 ? 'Visible' : 'Oculto' ?></summary>
              <form class="service-form" method="post" action="team.php" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
                <label for="name-<?= (int) $member['id'] ?>">Nombre</label>
                <input id="name-<?= (int) $member['id'] ?>" name="name" type="text" maxlength="140" value="<?= titans_admin_escape($formMember['name']) ?>" required>
                <label for="position-<?= (int) $member['id'] ?>">Cargo</label>
                <input id="position-<?= (int) $member['id'] ?>" name="position" type="text" maxlength="140" value="<?= titans_admin_escape($formMember['position']) ?>" required>
                <label for="biography-<?= (int) $member['id'] ?>">Biografía (opcional)</label>
                <textarea id="biography-<?= (int) $member['id'] ?>" name="biography" maxlength="5000"><?= titans_admin_escape($formMember['biography'] ?? '') ?></textarea>
                <label for="order-<?= (int) $member['id'] ?>">Orden</label>
                <input id="order-<?= (int) $member['id'] ?>" name="sort_order" type="number" min="0" max="2147483647" step="1" value="<?= (int) $formMember['sort_order'] ?>" required>
                <label class="service-form__visibility" for="visible-<?= (int) $member['id'] ?>">
                  <input type="hidden" name="is_visible" value="0">
                  <input id="visible-<?= (int) $member['id'] ?>" name="is_visible" type="checkbox" value="1"<?= (int) $formMember['is_visible'] === 1 ? ' checked' : '' ?>>
                  Visible en el sitio
                </label>
                <?php if (is_string($member['photo_path']) && preg_match('#\Auploads/team/[a-f0-9]{32}\.(?:jpg|png|webp)\z#', $member['photo_path'])): ?>
                  <img class="service-preview" src="../<?= titans_admin_escape($member['photo_path']) ?>" alt="">
                <?php endif; ?>
                <label for="photo-<?= (int) $member['id'] ?>">Cambiar foto (opcional)</label>
                <input id="photo-<?= (int) $member['id'] ?>" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
                <div class="service-form__actions"><button class="button" type="submit">Guardar cambios</button></div>
              </form>
              <form class="service-form" method="post" action="team.php">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
                <div class="service-form__actions"><button class="button button--danger" type="submit">Eliminar integrante</button></div>
              </form>
            </details>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="intro">Todavía no hay integrantes registrados.</p>
      <?php endif; ?>

      <h2>Agregar integrante</h2>
      <form class="service-form" method="post" action="team.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <label for="new-name">Nombre</label>
        <input id="new-name" name="name" type="text" maxlength="140" value="<?= titans_admin_escape($newMember['name']) ?>" required>
        <label for="new-position">Cargo</label>
        <input id="new-position" name="position" type="text" maxlength="140" value="<?= titans_admin_escape($newMember['position']) ?>" required>
        <label for="new-biography">Biografía (opcional)</label>
        <textarea id="new-biography" name="biography" maxlength="5000"><?= titans_admin_escape($newMember['biography']) ?></textarea>
        <label for="new-order">Orden</label>
        <input id="new-order" name="sort_order" type="number" min="0" max="2147483647" step="1" value="<?= titans_admin_escape($newMember['sort_order']) ?>" required>
        <label class="service-form__visibility" for="new-visible">
          <input type="hidden" name="is_visible" value="0">
          <input id="new-visible" name="is_visible" type="checkbox" value="1"<?= $newMember['is_visible'] === '1' ? ' checked' : '' ?>>
          Visible en el sitio
        </label>
        <label for="new-photo">Foto (opcional)</label>
        <input id="new-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        <div class="service-form__actions"><button class="button" type="submit">Crear integrante</button></div>
      </form>

      <a class="back-link" href="dashboard.php">Volver al panel</a>
    </section>
  </main>
</body>
</html>
