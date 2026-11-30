<?php
require_once __DIR__ . '/auth.php';
titans_admin_require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!titans_admin_valid_csrf()) {
        http_response_code(400);
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
    } else {
        $actionInput = $_POST['action'] ?? '';
        $idInput = $_POST['id'] ?? '';
        $action = is_string($actionInput) ? $actionInput : '';
        $messageId = is_string($idInput)
            ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;

        if ($action !== 'mark_read' || $messageId === false) {
            $errors[] = 'La acción solicitada no es válida.';
        } else {
            try {
                $checkStatement = $pdo->prepare('SELECT id FROM contact_messages WHERE id = :id');
                $checkStatement->execute(['id' => $messageId]);
                if (!$checkStatement->fetchColumn()) {
                    $errors[] = 'El mensaje que intentas actualizar ya no existe.';
                } else {
                    $updateStatement = $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = :id');
                    $updateStatement->execute(['id' => $messageId]);
                    header('Location: messages.php?updated=1');
                    exit;
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $errors[] = 'No se pudo actualizar el mensaje. Inténtalo de nuevo.';
            }
        }
    }
}

$unreadCount = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
$messages = $pdo->query(
    'SELECT id, name, email, subject, message, is_read, created_at
     FROM contact_messages
     ORDER BY is_read ASC, created_at DESC, id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mensajes de contacto | Titans</title>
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
      <h1>Mensajes de contacto</h1>
      <p class="intro"><?= $unreadCount ?> <?= $unreadCount === 1 ? 'mensaje nuevo' : 'mensajes nuevos' ?></p>

      <?php if (isset($_GET['updated'])): ?>
        <p class="message message--success">El mensaje se marcó como leído.</p>
      <?php endif; ?>
      <?php foreach ($errors as $error): ?>
        <p class="message message--error"><?= titans_admin_escape($error) ?></p>
      <?php endforeach; ?>

      <?php if ($messages): ?>
        <div class="service-list">
          <?php foreach ($messages as $message): ?>
            <?php $createdAt = strtotime($message['created_at'] ?? ''); ?>
            <details class="service-item message-item">
              <summary>
                <?= titans_admin_escape($message['subject'] ?: 'Sin asunto') ?>
                · <?= titans_admin_escape($message['name']) ?>
                · <?= (int) $message['is_read'] === 1 ? 'Leído' : 'Nuevo' ?>
                · <?= $createdAt ? date('Y-m-d H:i', $createdAt) : 'Fecha no disponible' ?>
              </summary>
              <div class="message-item__content">
                <p><strong>De:</strong> <?= titans_admin_escape($message['name']) ?></p>
                <p><strong>Correo:</strong> <a href="mailto:<?= titans_admin_escape($message['email']) ?>"><?= titans_admin_escape($message['email']) ?></a></p>
                <p><strong>Asunto:</strong> <?= titans_admin_escape($message['subject'] ?: 'Sin asunto') ?></p>
                <p class="message-item__body"><?= nl2br(titans_admin_escape($message['message']), false) ?></p>
                <?php if ((int) $message['is_read'] !== 1): ?>
                  <form method="post" action="messages.php">
                    <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
                    <input type="hidden" name="action" value="mark_read">
                    <input type="hidden" name="id" value="<?= (int) $message['id'] ?>">
                    <button class="button" type="submit">Marcar como leído</button>
                  </form>
                <?php endif; ?>
              </div>
            </details>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="intro">Todavía no han llegado mensajes.</p>
      <?php endif; ?>

      <a class="back-link" href="dashboard.php">Volver al panel</a>
    </section>
  </main>
</body>
</html>
