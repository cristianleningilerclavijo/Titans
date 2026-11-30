<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/contacto_helpers.php';

titans_public_session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método no permitido.');
}

$submittedToken = $_POST['csrf_token'] ?? '';
if (!is_string($submittedToken)
    || !isset($_SESSION['contact_csrf_token'])
    || !hash_equals($_SESSION['contact_csrf_token'], $submittedToken)) {
    $_SESSION['contact_flash'] = [
        'errors' => ['La sesión del formulario venció. Recarga la página e inténtalo otra vez.'],
        'values' => [],
    ];
    header('Location: inicio.php#contacto', true, 303);
    exit;
}

$nameInput = $_POST['name'] ?? '';
$emailInput = $_POST['email'] ?? '';
$subjectInput = $_POST['subject'] ?? '';
$messageInput = $_POST['message'] ?? '';

$name = is_string($nameInput) ? trim($nameInput) : '';
$email = is_string($emailInput) ? strtolower(trim($emailInput)) : '';
$subject = is_string($subjectInput) ? trim($subjectInput) : '';
$message = is_string($messageInput) ? trim($messageInput) : '';
$nameLength = titans_contact_character_length($name);
$subjectLength = titans_contact_character_length($subject);
$messageLength = titans_contact_character_length($message);
$errors = [];

if ($nameLength === false || $nameLength < 2 || $nameLength > 120) {
    $errors[] = 'Escribe tu nombre (entre 2 y 120 caracteres).';
}
if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Escribe un correo electrónico válido.';
}
if ($subjectLength === false || $subjectLength > 180) {
    $errors[] = 'El asunto no debe superar 180 caracteres.';
}
if ($messageLength === false || $messageLength < 10 || $messageLength > 5000) {
    $errors[] = 'El mensaje debe tener entre 10 y 5000 caracteres.';
}

if ($errors) {
    $_SESSION['contact_flash'] = [
        'errors' => $errors,
        'values' => [
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
        ],
    ];
    header('Location: inicio.php#contacto', true, 303);
    exit;
}

try {
    $statement = $pdo->prepare(
        'INSERT INTO contact_messages (name, email, subject, message)
         VALUES (:name, :email, :subject, :message)'
    );
    $statement->execute([
        'name' => $name,
        'email' => $email,
        'subject' => $subject !== '' ? $subject : null,
        'message' => $message,
    ]);
    $_SESSION['contact_flash'] = ['success' => 'Gracias. Recibimos tu mensaje y pronto nos pondremos en contacto.'];
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $_SESSION['contact_flash'] = [
        'errors' => ['No pudimos enviar tu mensaje. Inténtalo nuevamente más tarde.'],
        'values' => [
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
        ],
    ];
}

header('Location: inicio.php#contacto', true, 303);
exit;
