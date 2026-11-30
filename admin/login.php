<?php
require_once __DIR__ . '/auth.php';

if (!empty($_SESSION['admin_user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!titans_admin_valid_csrf()) {
        http_response_code(400);
        $error = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
    } else {
        $emailInput = $_POST['email'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';

        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $statement = $pdo->prepare(
                'SELECT id, name, password_hash
                 FROM admin_users
                 WHERE email = :email
                 LIMIT 1'
            );
            $statement->execute(['email' => $email]);
            $admin = $statement->fetch();
        } else {
            $admin = false;
        }

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_user_id'] = (int) $admin['id'];
            $_SESSION['admin_user_name'] = $admin['name'];
            $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));

            header('Location: dashboard.php');
            exit;
        }

        $error = 'Correo o contraseña incorrectos.';
    }
}

$showSetupLink = titans_admin_count() === 0 && titans_admin_is_local_request();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Acceso administrador | Titans</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <main class="auth-card">
    <a class="brand" href="../inicio.php">TITANS</a>
    <p class="eyebrow">PANEL ADMINISTRATIVO</p>
    <h1>Iniciar sesión</h1>

    <?php if (isset($_GET['created'])): ?>
      <p class="message message--success">Cuenta creada. Ya puedes iniciar sesión.</p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
      <p class="message message--error"><?= titans_admin_escape($error) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
      <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
      <label for="email">Correo electrónico</label>
      <input id="email" name="email" type="email" maxlength="190" autocomplete="username" value="<?= titans_admin_escape($email) ?>" required>

      <label for="password">Contraseña</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>

      <button class="button" type="submit">Entrar</button>
    </form>

    <?php if ($showSetupLink): ?>
      <a class="back-link" href="setup.php">Crear la primera cuenta administradora</a>
    <?php endif; ?>
    <a class="back-link" href="../inicio.php">Volver al sitio</a>
  </main>
</body>
</html>
