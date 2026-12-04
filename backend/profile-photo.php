<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$user = currentUser();
if (!$user) {
    header('Location: ../login.php', true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$redirect = static function (string $type, string $message): void {
    $_SESSION['profile_message'] = ['type' => $type, 'text' => $message];
    header('Location: ../profile.php', true, 303);
    exit;
};

if (!validCsrf()) $redirect('error', 'Your session expired. Please try again.');
$upload = $_FILES['profile_photo'] ?? null;
if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $redirect('error', 'Choose a photo to upload. Files must be 3 MB or smaller.');
}
if (!is_uploaded_file($upload['tmp_name'] ?? '') || (int) ($upload['size'] ?? 0) > 3 * 1024 * 1024) {
    $redirect('error', 'The photo must be 3 MB or smaller.');
}

$imageInfo = @getimagesize($upload['tmp_name']);
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($upload['tmp_name']);
$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!$imageInfo || !isset($extensions[$mime]) || ($imageInfo['mime'] ?? '') !== $mime) {
    $redirect('error', 'Upload a valid JPG, PNG or WebP image.');
}
$width = (int) ($imageInfo[0] ?? 0);
$height = (int) ($imageInfo[1] ?? 0);
if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || $width * $height > 30000000) {
    $redirect('error', 'The image dimensions are too large. Choose a smaller photo.');
}

$directory = dirname(__DIR__) . '/uploads/profile';
if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
    error_log('Profile photo: upload directory could not be created.');
    $redirect('error', 'Photo upload is temporarily unavailable.');
}
$userId = (int) $user['id'];
$extension = $extensions[$mime];
$filename = $userId . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
$destination = $directory . '/' . $filename;
$temporary = $directory . '/.' . $userId . '-' . bin2hex(random_bytes(8)) . '.upload';
if (!move_uploaded_file($upload['tmp_name'], $temporary)) {
    $redirect('error', 'The photo could not be saved. Please try again.');
}
if (!rename($temporary, $destination)) {
    if (is_file($temporary)) unlink($temporary);
    $redirect('error', 'The photo could not be saved. Please try again.');
}

$relativePath = 'uploads/profile/' . $filename;
try {
    $update = database()->prepare('UPDATE users SET profile_photo = ? WHERE id = ? AND active = 1');
    $update->execute([$relativePath, $userId]);
    if ($update->rowCount() !== 1) {
        throw new RuntimeException('Profile photo database update did not affect one active user.');
    }
} catch (PDOException $error) {
    error_log('Profile photo: database update failed: ' . $error->getMessage());
    if (is_file($destination) && !unlink($destination)) {
        error_log('Profile photo: could not remove unreferenced upload after database update failed.');
    }
    $redirect('error', 'The photo could not be saved to your account. Please try again.');
} catch (RuntimeException $error) {
    error_log('Profile photo: ' . $error->getMessage());
    if (is_file($destination) && !unlink($destination)) {
        error_log('Profile photo: could not remove unreferenced upload after database update failed.');
    }
    $redirect('error', 'The photo could not be saved to your account. Please try again.');
}

$oldPhotoPaths = glob($directory . '/' . $userId . '.*');
$versionedPhotoPaths = glob($directory . '/' . $userId . '-*');
foreach (array_merge($oldPhotoPaths ?: [], $versionedPhotoPaths ?: []) as $oldPhoto) {
    if ($oldPhoto !== $destination && is_file($oldPhoto) && !unlink($oldPhoto)) {
        error_log('Profile photo: could not remove replaced image ' . basename($oldPhoto) . '.');
    }
}
$redirect('success', 'Your profile photo has been updated.');
