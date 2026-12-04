<?php

require_once dirname(__DIR__) . '/backend/src/learning.php';
require_once dirname(__DIR__) . '/backend/controller/course-catalog.php';
try {
    $courses = loadAcademyCatalog(database());
} catch (Throwable $error) {
    if (!empty($allowUnavailableCatalog)) {
        // Public landing content remains readable during a catalog outage.
        error_log('Academy catalog: ' . $error->getMessage());
        $catalogUnavailable = true;
        $courses = [];
    } else {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Academy catalog unavailable: ' . $error->getMessage() . PHP_EOL);
        exit(1);
    }
    error_log('Academy catalog: ' . $error->getMessage());
    http_response_code(503);
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Academy unavailable</title><body style="margin:0;padding:48px 24px;font:16px/1.6 Segoe UI,Arial,sans-serif;color:#183047;background:#f3f5f8"><main style="max-width:560px;margin:8vh auto;padding:36px;background:#fff;border:1px solid #e5e9ef;border-radius:18px;box-shadow:0 16px 50px #172d4218"><h1 style="margin:0 0 12px">Courses are temporarily unavailable</h1><p>Please try again shortly.</p><p><a href="login.php" style="color:#b30707;font-weight:600">Go to sign in</a></p></main></body></html>';
    exit;
    }
}

function courseDetails($course) {
    return $course['details'];
}

function courseIsLocked($course, ?array $states = null) {
    // Singapore's CSPS is a direct-entry certification.
    if (in_array($course['code'] ?? '', ['CSPS', 'CSPM'], true)) return false;
    global $courses;
    $stateFor = static function ($courseId) use ($states): array {
        if ($states !== null) return $states[$courseId] ?? [];
        return academySignedIn() ? academyState($courseId) : [];
    };
    $required = $course['prerequisite'] ?? null;
    if (!$required) return false;
    $progress = $stateFor($course['prerequisite_id']);
    return empty($progress['passed']);
}

function courseIdByCode($code) {
    global $courses;
    foreach ($courses as $course) {
        if (($course['code'] ?? '') === $code) return $course['id'];
    }
    return null;
}

function courseById(int $courseId): ?array {
    global $courses;
    $course = $courses[$courseId] ?? null;
    return is_array($course) && (int) ($course['id'] ?? 0) === $courseId ? $course : null;
}

function escapeHtml($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function academyProfilePhoto(?array $user = null): ?string {
    $user ??= currentUser();
    if (!$user) return null;

    $relativePath = $user['profile_photo'] ?? null;
    if (is_string($relativePath) && preg_match('~^uploads/profile/' . (int) $user['id'] . '(?:-[a-f0-9]{16})?\.(?:jpg|png|webp)$~D', $relativePath)) {
        $photoFile = dirname(__DIR__) . '/' . $relativePath;
        if (is_file($photoFile)) {
            return $relativePath . '?v=' . filemtime($photoFile);
        }
    }

    foreach (['webp', 'jpg', 'png'] as $extension) {
        $legacyPath = 'uploads/profile/' . (int) $user['id'] . '.' . $extension;
        if (is_file(dirname(__DIR__) . '/' . $legacyPath)) {
            return $legacyPath . '?v=' . filemtime(dirname(__DIR__) . '/' . $legacyPath);
        }
    }

    return null;
}

function hasImage($path) {
    return is_file(dirname(__DIR__) . '/' . $path);
}

function brandMark() {
    echo '<span class="brand-mark"><span class="brand-crest" aria-hidden="true">♛<b>A</b><small>AITI</small></span><span class="brand-wordmark"><strong>AITI</strong><span>A S I A</span><small>INFORMATION TECHNOLOGY CERTIFIED</small><b>INSTITUTE</b></span></span>';
}

function courseIsFreeTraining(array $course): bool {
    return ($course['category'] ?? '') !== 'Certification' && (float) ($course['payment_amount'] ?? 0) === 0.0;
}

function courseDisplayPrice(array $course): string {
    return (string) ($course['price'] ?? 'Price to be announced');
}

function isClpaModule(array $course): bool {
    return ($course['parent_program_code'] ?? '') === 'CLPA';
}
