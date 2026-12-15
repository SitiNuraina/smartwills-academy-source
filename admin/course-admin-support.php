<?php
declare(strict_types=1);

function courseAdminLocalDemoAccessEnabled(): bool
{
    $config = databaseConfig();
    $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    return strtolower(trim((string) ($config['environment'] ?? ''))) === 'development'
        && filter_var($config['admin_demo_access'] ?? false, FILTER_VALIDATE_BOOLEAN)
        && in_array($remoteAddress, ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true);
}

function courseAdminEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function courseAdminId($value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT);
    return $id !== false && $id > 0 ? (int) $id : 0;
}

function courseAdminLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function courseAdminField(string $key, int $maximum, string $label, bool $required = true): string
{
    $value = is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    if ($required && $value === '') throw new RuntimeException($label . ' is required.');
    if (courseAdminLength($value) > $maximum) throw new RuntimeException($label . ' is too long.');
    return $value;
}

function courseAdminIniBytes(string $setting): int
{
    $value = trim($setting);
    if ($value === '' || $value === '0') return 0;
    if (!preg_match('/\A([0-9]+)\s*([KMG]?)\z/i', $value, $matches)) return 0;
    $bytes = (float) $matches[1];
    $power = match (strtoupper($matches[2])) {
        'G' => 3,
        'M' => 2,
        'K' => 1,
        default => 0,
    };
    for ($index = 0; $index < $power; $index++) $bytes *= 1024;
    return min((int) $bytes, PHP_INT_MAX);
}

function courseAdminRequestExceedsPostLimit(): bool
{
    $limit = courseAdminIniBytes((string) ini_get('post_max_size'));
    $length = filter_var($_SERVER['CONTENT_LENGTH'] ?? 0, FILTER_VALIDATE_INT);
    return $limit > 0 && $length !== false && $length > $limit;
}

function courseAdminReceiveVideo(bool $required): ?array
{
    $upload = $_FILES['video_file'] ?? null;
    if (!is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        if ($required) throw new RuntimeException('Choose an MP4 video to upload.');
        return null;
    }

    $error = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error !== UPLOAD_ERR_OK) {
        $message = match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The upload exceeds the PHP upload limit. Set upload_max_filesize to 4G and post_max_size above 4G, then restart Apache.',
            UPLOAD_ERR_PARTIAL => 'The video upload was interrupted. Try again.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the uploaded video. Check its temporary folder and disk space.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the video upload.',
            default => 'The MP4 could not be uploaded. Check PHP upload limits and try again.',
        };
        throw new RuntimeException($message);
    }

    $temporaryPath = is_string($upload['tmp_name'] ?? null) ? $upload['tmp_name'] : '';
    $size = (int) ($upload['size'] ?? 0);
    $maximum = 4 * 1024 * 1024 * 1024;
    if (PHP_INT_SIZE < 8 || $size < 1 || $size > $maximum || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('Choose a valid MP4 file no larger than 4 GB.');
    }
    $originalName = is_string($upload['name'] ?? null) ? $upload['name'] : '';
    if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'mp4') {
        throw new RuntimeException('Only MP4 video files are accepted.');
    }
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    if ($fileInfo->file($temporaryPath) !== 'video/mp4') {
        throw new RuntimeException('The uploaded file is not a valid MP4 video.');
    }

    $directory = dirname(__DIR__) . '/uploads/course-videos';
    if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
        error_log('Course admin: video upload directory could not be created.');
        throw new RuntimeException('Video uploads are temporarily unavailable.');
    }
    $filename = bin2hex(random_bytes(16)) . '.mp4';
    $absolutePath = $directory . '/' . $filename;
    if (!move_uploaded_file($temporaryPath, $absolutePath)) {
        throw new RuntimeException('The video could not be saved. Check the server upload folder permissions and available disk space.');
    }

    return [
        'relative' => 'uploads/course-videos/' . $filename,
        'absolute' => $absolutePath,
    ];
}

function courseAdminCleanupUnusedVideos(PDO $db, array $paths): void
{
    try {
        $check = $db->prepare('SELECT COUNT(*) FROM lessons WHERE video_url=?');
    } catch (Throwable $error) {
        error_log('Course admin: could not check for unreferenced video files: ' . $error->getMessage());
        return;
    }
    foreach (array_unique($paths) as $path) {
        if (!is_string($path) || !preg_match('~\Auploads/course-videos/[a-f0-9]{32}\.mp4\z~', $path)) continue;
        try {
            $check->execute([$path]);
        } catch (Throwable $error) {
            error_log('Course admin: could not check video references: ' . $error->getMessage());
            continue;
        }
        if ((int) $check->fetchColumn() !== 0) continue;
        $absolutePath = dirname(__DIR__) . '/' . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (is_file($absolutePath) && !unlink($absolutePath)) {
            error_log('Course admin: could not remove unreferenced video ' . basename($absolutePath) . '.');
        }
    }
}
