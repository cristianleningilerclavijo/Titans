<?php

function titans_admin_upload_image($file, $maxBytes, &$errors)
{
    if ($file === null) {
        return null;
    }

    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        $errors[] = 'No se pudo leer la imagen seleccionada.';
        return null;
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        $errors[] = 'La imagen supera el tamaño máximo permitido.';
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'No se pudo recibir la imagen. Inténtalo de nuevo.';
        return null;
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        $errors[] = 'La imagen seleccionada no es válida.';
        return null;
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize < 1 || $fileSize > $maxBytes) {
        $errors[] = 'La imagen debe pesar entre 1 byte y ' . (int) ceil($maxBytes / 1024 / 1024) . ' MB.';
        return null;
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    $imageInfo = getimagesize($temporaryPath);

    if (!isset($allowedTypes[$mimeType]) || $imageInfo === false || ($imageInfo['mime'] ?? '') !== $mimeType) {
        $errors[] = 'Usa una imagen JPG, PNG o WebP válida.';
        return null;
    }

    return [
        'temporary_path' => $temporaryPath,
        'extension' => $allowedTypes[$mimeType],
    ];
}

function titans_admin_upload_images($files, $maxBytes, $maxFiles, &$errors)
{
    if ($files === null) {
        return [];
    }

    if (!is_array($files)
        || !isset($files['name'], $files['type'], $files['tmp_name'], $files['error'], $files['size'])
        || !is_array($files['name'])
        || !is_array($files['tmp_name'])
        || !is_array($files['error'])
        || !is_array($files['size'])) {
        $errors[] = 'No se pudieron leer las imágenes seleccionadas.';
        return [];
    }

    if (count($files['name']) > $maxFiles) {
        $errors[] = 'Puedes subir hasta ' . $maxFiles . ' imágenes a la vez.';
        return [];
    }

    $uploads = [];
    foreach ($files['name'] as $index => $name) {
        $upload = titans_admin_upload_image([
            'name' => $name,
            'type' => $files['type'][$index] ?? '',
            'tmp_name' => $files['tmp_name'][$index] ?? '',
            'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$index] ?? 0,
        ], $maxBytes, $errors);

        if ($upload !== null) {
            $uploads[] = $upload;
        }
    }

    return $uploads;
}

function titans_admin_store_image_upload($upload, $directory, $relativeDirectory, &$errors)
{
    if ($upload === null) {
        return null;
    }

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        $errors[] = 'No se pudo preparar la carpeta para guardar imágenes.';
        return null;
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $upload['extension'];
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($upload['temporary_path'], $destination)) {
        $errors[] = 'No se pudo guardar la imagen. Verifica los permisos de la carpeta.';
        return null;
    }

    return $relativeDirectory . '/' . $filename;
}

function titans_admin_remove_image($relativePath, $relativeDirectory, $directory)
{
    $pattern = '#\\A' . preg_quote($relativeDirectory, '#') . '/([a-f0-9]{32}\\.(?:jpg|png|webp))\\z#';
    if (!is_string($relativePath) || !preg_match($pattern, $relativePath, $matches)) {
        return true;
    }

    $realDirectory = realpath($directory);
    if ($realDirectory === false) {
        return true;
    }

    $filePath = realpath($realDirectory . DIRECTORY_SEPARATOR . $matches[1]);
    if ($filePath === false) {
        return true;
    }

    if (dirname($filePath) !== $realDirectory || !is_file($filePath)) {
        return false;
    }

    return unlink($filePath);
}
