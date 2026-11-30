<?php
require_once __DIR__ . '/auth.php';
titans_admin_require_login();

$errors = [];
$editValues = [];
$newTestimonial = [
    'quote' => '',
    'client_name' => '',
    'company' => '',
    'sort_order' => '0',
    'is_visible' => '1',
];

function titans_testimonial_valid_id($value)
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
            $testimonialId = titans_testimonial_valid_id($_POST['id'] ?? null);
            if ($testimonialId === false) {
                $errors[] = 'Selecciona un testimonio válido para eliminar.';
            } else {
                try {
                    $statement = $pdo->prepare('DELETE FROM testimonials WHERE id = :id');
                    $statement->execute(['id' => $testimonialId]);
                    if ($statement->rowCount() < 1) {
                        $errors[] = 'El testimonio que intentas eliminar ya no existe.';
                    } else {
                        header('Location: testimonials.php?deleted=1');
                        exit;
                    }
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $errors[] = 'No se pudo eliminar el testimonio. Inténtalo de nuevo.';
                }
            }
        } elseif ($action === 'save') {
            $idInput = $_POST['id'] ?? '';
            $testimonialId = '';
            if (!array_key_exists('id', $_POST) || !is_string($idInput)) {
                $testimonialId = false;
                $errors[] = 'El identificador del testimonio no es válido.';
            } elseif ($idInput !== '') {
                $testimonialId = titans_testimonial_valid_id($idInput);
                if ($testimonialId === false) {
                    $errors[] = 'El identificador del testimonio no es válido.';
                }
            }

            $quoteInput = $_POST['quote'] ?? '';
            $clientInput = $_POST['client_name'] ?? '';
            $companyInput = $_POST['company'] ?? '';
            $sortInput = $_POST['sort_order'] ?? '';
            $visibleInput = $_POST['is_visible'] ?? '0';
            $quote = is_string($quoteInput) ? trim($quoteInput) : '';
            $clientName = is_string($clientInput) ? trim($clientInput) : '';
            $company = is_string($companyInput) ? trim($companyInput) : '';
            $sortOrder = is_string($sortInput) ? filter_var($sortInput, FILTER_VALIDATE_INT) : false;
            $isVisible = is_string($visibleInput) && in_array($visibleInput, ['0', '1'], true)
                ? (int) $visibleInput
                : -1;
            $quoteLength = preg_match_all('/./u', $quote);
            $clientLength = preg_match_all('/./u', $clientName);
            $companyLength = preg_match_all('/./u', $company);

            if ($quoteLength === false || $quoteLength < 1 || $quoteLength > 5000) {
                $errors[] = 'El testimonio es obligatorio y no debe superar 5000 caracteres.';
            }
            if ($clientLength === false || $clientLength < 1 || $clientLength > 140) {
                $errors[] = 'El nombre del cliente es obligatorio y no debe superar 140 caracteres.';
            }
            if ($companyLength === false || $companyLength > 160) {
                $errors[] = 'La empresa no debe superar 160 caracteres.';
            }
            if ($sortOrder === false || $sortOrder < 0 || $sortOrder > 2147483647) {
                $errors[] = 'El orden debe ser un entero entre 0 y 2147483647.';
            }
            if ($isVisible < 0) {
                $errors[] = 'El estado de visibilidad no es válido.';
            }

            $newTestimonial = [
                'quote' => $quote,
                'client_name' => $clientName,
                'company' => $company,
                'sort_order' => is_string($sortInput) ? $sortInput : '',
                'is_visible' => (string) $isVisible,
            ];
            if (is_int($testimonialId)) {
                $editValues[$testimonialId] = $newTestimonial;
                $checkStatement = $pdo->prepare('SELECT id FROM testimonials WHERE id = :id');
                $checkStatement->execute(['id' => $testimonialId]);
                if (!$checkStatement->fetchColumn()) {
                    $errors[] = 'El testimonio que intentas editar ya no existe.';
                }
            }

            if (!$errors) {
                try {
                    $values = [
                        'quote' => $quote,
                        'client_name' => $clientName,
                        'company' => $company !== '' ? $company : null,
                        'sort_order' => $sortOrder,
                        'is_visible' => $isVisible,
                    ];

                    if ($testimonialId === '') {
                        $statement = $pdo->prepare(
                            'INSERT INTO testimonials (quote, client_name, company, sort_order, is_visible)
                             VALUES (:quote, :client_name, :company, :sort_order, :is_visible)'
                        );
                        $statement->execute($values);
                    } else {
                        $values['id'] = $testimonialId;
                        $statement = $pdo->prepare(
                            'UPDATE testimonials
                             SET quote = :quote, client_name = :client_name, company = :company,
                                 sort_order = :sort_order, is_visible = :is_visible
                             WHERE id = :id'
                        );
                        $statement->execute($values);
                    }

                    header('Location: testimonials.php?saved=1');
                    exit;
                } catch (PDOException $exception) {
                    error_log($exception->getMessage());
                    $errors[] = 'No se pudo guardar el testimonio. Inténtalo de nuevo.';
                }
            }
        } else {
            $errors[] = 'La acción solicitada no es válida.';
        }
    }
}

$testimonials = $pdo->query(
    'SELECT id, quote, client_name, company, is_visible, sort_order
     FROM testimonials
     ORDER BY sort_order, id'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Administrar testimonios | Titans</title>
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
      <h1>Testimonios</h1>
      <p class="intro">Administra las opiniones autorizadas que aparecen en el sitio público.</p>

      <?php if (isset($_GET['saved'])): ?><p class="message message--success">El testimonio se guardó correctamente.</p><?php endif; ?>
      <?php if (isset($_GET['deleted'])): ?><p class="message message--success">El testimonio se eliminó correctamente.</p><?php endif; ?>
      <?php foreach ($errors as $error): ?><p class="message message--error"><?= titans_admin_escape($error) ?></p><?php endforeach; ?>

      <h2>Testimonios existentes</h2>
      <?php if ($testimonials): ?>
        <div class="service-list">
          <?php foreach ($testimonials as $testimonial): ?>
            <?php $formTestimonial = $editValues[$testimonial['id']] ?? $testimonial; ?>
            <details class="service-item"<?= isset($editValues[$testimonial['id']]) ? ' open' : '' ?>>
              <summary><?= titans_admin_escape($testimonial['client_name']) ?> · <?= (int) $testimonial['is_visible'] === 1 ? 'Visible' : 'Oculto' ?></summary>
              <form class="service-form" method="post" action="testimonials.php">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $testimonial['id'] ?>">
                <label for="quote-<?= (int) $testimonial['id'] ?>">Testimonio</label>
                <textarea id="quote-<?= (int) $testimonial['id'] ?>" name="quote" maxlength="5000" required><?= titans_admin_escape($formTestimonial['quote']) ?></textarea>
                <label for="client-<?= (int) $testimonial['id'] ?>">Nombre del cliente</label>
                <input id="client-<?= (int) $testimonial['id'] ?>" name="client_name" type="text" maxlength="140" value="<?= titans_admin_escape($formTestimonial['client_name']) ?>" required>
                <label for="company-<?= (int) $testimonial['id'] ?>">Empresa (opcional)</label>
                <input id="company-<?= (int) $testimonial['id'] ?>" name="company" type="text" maxlength="160" value="<?= titans_admin_escape($formTestimonial['company'] ?? '') ?>">
                <label for="order-<?= (int) $testimonial['id'] ?>">Orden</label>
                <input id="order-<?= (int) $testimonial['id'] ?>" name="sort_order" type="number" min="0" max="2147483647" step="1" value="<?= (int) $formTestimonial['sort_order'] ?>" required>
                <label class="service-form__visibility" for="visible-<?= (int) $testimonial['id'] ?>">
                  <input type="hidden" name="is_visible" value="0">
                  <input id="visible-<?= (int) $testimonial['id'] ?>" name="is_visible" type="checkbox" value="1"<?= (int) $formTestimonial['is_visible'] === 1 ? ' checked' : '' ?>>
                  Visible en el sitio
                </label>
                <div class="service-form__actions"><button class="button" type="submit">Guardar cambios</button></div>
              </form>
              <form class="service-form" method="post" action="testimonials.php">
                <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $testimonial['id'] ?>">
                <div class="service-form__actions"><button class="button button--danger" type="submit">Eliminar testimonio</button></div>
              </form>
            </details>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="intro">Todavía no hay testimonios registrados.</p>
      <?php endif; ?>

      <h2>Agregar testimonio</h2>
      <form class="service-form" method="post" action="testimonials.php">
        <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="">
        <label for="new-quote">Testimonio</label>
        <textarea id="new-quote" name="quote" maxlength="5000" required><?= titans_admin_escape($newTestimonial['quote']) ?></textarea>
        <label for="new-client">Nombre del cliente</label>
        <input id="new-client" name="client_name" type="text" maxlength="140" value="<?= titans_admin_escape($newTestimonial['client_name']) ?>" required>
        <label for="new-company">Empresa (opcional)</label>
        <input id="new-company" name="company" type="text" maxlength="160" value="<?= titans_admin_escape($newTestimonial['company']) ?>">
        <label for="new-order">Orden</label>
        <input id="new-order" name="sort_order" type="number" min="0" max="2147483647" step="1" value="<?= titans_admin_escape($newTestimonial['sort_order']) ?>" required>
        <label class="service-form__visibility" for="new-visible">
          <input type="hidden" name="is_visible" value="0">
          <input id="new-visible" name="is_visible" type="checkbox" value="1"<?= $newTestimonial['is_visible'] === '1' ? ' checked' : '' ?>>
          Visible en el sitio
        </label>
        <div class="service-form__actions"><button class="button" type="submit">Crear testimonio</button></div>
      </form>

      <a class="back-link" href="dashboard.php">Volver al panel</a>
    </section>
  </main>
</body>
</html>
