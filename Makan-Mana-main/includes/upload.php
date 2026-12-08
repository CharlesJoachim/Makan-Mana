<?php
/*
 * includes/upload.php
 * -------------------
 * Save an uploaded photo (avatar, food spot photo, dish photo) safely.
 *
 * In the form:  <form method="post" enctype="multipart/form-data">
 *                 <input type="file" name="photo" accept="image/*">
 * In PHP:
 *     $path = save_uploaded_image('photo', 'spots', $errors);
 *     // $path is e.g. "uploads/spots/9f2c...jpg" (store this in the DB)
 *     // or null when no file was chosen / it was invalid (see $errors['photo'])
 * Show it:  <img src="<?= e(url($spot['photo_path'])) ?>">
 */

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

function save_uploaded_image(string $field, string $subFolder, array &$errors): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // no file chosen - that's fine for optional photos
    }
    $file = $_FILES[$field];
    if (!is_int($file['error'] ?? null)) {
        $errors[$field] = 'Please upload one photo only.'; // e.g. name="photo[]"
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[$field] = upload_error_message($file['error']);
        return null;
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $errors[$field] = upload_error_message(UPLOAD_ERR_FORM_SIZE);
        return null;
    }

    // Check the REAL file type (not the name the user gave it).
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        $errors[$field] = 'Only JPG, PNG or WEBP photos are allowed.';
        return null;
    }

    // Random file name so users cannot overwrite each other's files.
    $subFolder = preg_replace('/[^a-z0-9_-]/i', '', $subFolder);
    $dir = APP_ROOT . '/uploads/' . $subFolder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
        $errors[$field] = 'Could not save the photo.';
        return null;
    }
    return "uploads/$subFolder/$name";
}

/**
 * The real size limit in bytes: our UPLOAD_MAX_BYTES, or php.ini's
 * upload_max_filesize if the server is set lower (e.g. "1M").
 */
function upload_max_bytes(): int
{
    $ini = trim((string) ini_get('upload_max_filesize'));
    $bytes = (int) $ini;
    switch (strtoupper(substr($ini, -1))) {
        case 'G': $bytes *= 1024; // falls through
        case 'M': $bytes *= 1024; // falls through
        case 'K': $bytes *= 1024;
    }
    return $bytes > 0 ? min($bytes, UPLOAD_MAX_BYTES) : UPLOAD_MAX_BYTES;
}

/**
 * A friendly message for each PHP upload error code.
 * UPLOAD_ERR_INI_SIZE  = bigger than upload_max_filesize in php.ini
 * UPLOAD_ERR_FORM_SIZE = bigger than the form's MAX_FILE_SIZE field
 * Note: if the whole request is bigger than post_max_size, PHP empties
 * $_POST and $_FILES completely, so it looks like "no file chosen".
 */
function upload_error_message(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $maxMb = round(upload_max_bytes() / (1024 * 1024), 1);
            return 'File is too large (max ' . $maxMb . ' MB).';
        case UPLOAD_ERR_PARTIAL:
            return 'The photo was only partly uploaded. Please try again.';
        case UPLOAD_ERR_NO_FILE:
            return 'Please choose a photo.';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
            return 'The server could not save the upload. Please try again later.';
        case UPLOAD_ERR_EXTENSION:
            return 'The upload was blocked by the server.';
        default:
            return 'Upload failed. Please try another photo.';
    }
}

/**
 * Delete an old photo file when it is replaced or its record is deleted.
 * Seed photos (uploads/seed/) are shared by several spots and shipped with
 * the app, so they are never deleted.
 */
function delete_uploaded_image(?string $path): void
{
    if ($path && strpos($path, 'uploads/') === 0 && strpos($path, 'uploads/seed/') !== 0
        && strpos($path, '..') === false) {
        $full = APP_ROOT . '/' . $path;
        if (is_file($full)) {
            unlink($full);
        }
    }
}
