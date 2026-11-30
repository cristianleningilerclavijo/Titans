<?php
require_once __DIR__ . '/auth.php';

if (!titans_admin_is_local_request()) {
    http_response_code(403);
    exit('La configuración inicial solo se permite desde este equipo.');
}

if (titans_admin_count() > 0) {
    header('Location: login.php');
    exit;
}

$errors = [];
$name = '';
$email = '';
$accountCreated = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!titans_admin_valid_csrf()) {
        http_response_code(400);
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo otra vez.';
    } else {
        $nameInput = $_POST['name'] ?? '';
        $emailInput = $_POST['email'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $passwordConfirmationInput = $_POST['password_confirmation'] ?? '';
        $name = is_string($nameInput) ? trim($nameInput) : '';
        $email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $passwordConfirmation = is_string($passwordConfirmationInput) ? $passwordConfirmationInput : '';

        if ($name === '' || strlen($name) > 120) {
            $errors[] = 'Escribe un nombre de hasta 120 caracteres.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Escribe un correo electrónico válido.';
        }

        if (strlen($password) < 12) {
            $errors[] = 'La contraseña debe tener al menos 12 caracteres.';
        }

        if (!hash_equals($password, $passwordConfirmation)) {
            $errors[] = 'Las contraseñas no coinciden.';
        }

        if (!$errors) {
            try {
                $lockAcquired = (int) $pdo
                    ->query("SELECT GET_LOCK('titans_first_admin_setup', 5)")
                    ->fetchColumn() === 1;

                if (!$lockAcquired) {
                    $errors[] = 'No se pudo iniciar la configuración. Inténtalo de nuevo.';
                } else {
                    try {
                        if (titans_admin_count() > 0) {
                            $errors[] = 'La cuenta inicial ya fue creada.';
                        } else {
                            $statement = $pdo->prepare(
                                'INSERT INTO admin_users (name, email, password_hash)
                                 VALUES (:name, :email, :password_hash)'
                            );
                            $statement->execute([
                                'name' => $name,
                                'email' => $email,
                                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                            ]);
                            $accountCreated = true;
                        }
                    } catch (PDOException $exception) {
                        error_log($exception->getMessage());
                        $errors[] = 'No se pudo crear la cuenta. Verifica los datos e inténtalo de nuevo.';
                    } finally {
                        $pdo->query("SELECT RELEASE_LOCK('titans_first_admin_setup')");
                    }
                }
            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                $errors[] = 'No se pudo iniciar la configuración. Inténtalo de nuevo.';
            }
        }
    }
}

if ($accountCreated) {
    header('Location: login.php?created=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Crear administrador | Titans</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
  <main class="auth-card">
    <a class="brand" href="../inicio.php">TITANS</a>
    <p class="eyebrow">CONFIGURACIÓN INICIAL</p>
    <h1>Crear administrador</h1>
    <p class="intro">Esta opción solo funciona desde este equipo y se bloquea después de crear la primera cuenta.</p>

    <?php foreach ($errors as $error): ?>
      <p class="message message--error"><?= titans_admin_escape($error) ?></p>
    <?php endforeach; ?>

    <form method="post" action="setup.php">
      <input type="hidden" name="csrf_token" value="<?= titans_admin_escape(titans_admin_csrf_token()) ?>">
      <label for="name">Nombre</label>
      <input id="name" name="name" type="text" maxlength="120" autocomplete="name" value="<?= titans_admin_escape($name) ?>" required>

      <label for="email">Correo del administrador</label>
      <input id="email" name="email" type="email" maxlength="190" autocomplete="email" value="<?= titans_admin_escape($email) ?>" required>

      <label for="password">Contraseña (mínimo 12 caracteres)</label>
      <input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required>

      <label for="password_confirmation">Confirmar contraseña</label>
      <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required>

      <button class="button" type="submit">Crear cuenta segura</button>
    </form>

    <a class="back-link" href="../inicio.php">Volver al sitio</a>
  </main>
</body>
</html>
