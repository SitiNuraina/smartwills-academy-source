<?php
declare(strict_types=1);

require_once __DIR__ . '/schema.php';

function databaseConfig(): array
{
    $path = dirname(__DIR__) . '/config.local.php';
    if (!is_file($path)) {
        throw new RuntimeException('Copy config.example.php to config.local.php and configure the database first.');
    }
    return require $path;
}

function database(): PDO
{
    static $connection;
    if (!$connection) {
        $config = databaseConfig();
        $connection = new PDO(
            "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset=utf8mb4",
            $config['username'], $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
    return $connection;
}

function startSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_name('academy_session');
        session_start([
            'use_strict_mode' => true,
            'cookie_httponly' => true,
            'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'cookie_samesite' => 'Lax',
        ]);
    }
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validCsrf(): bool
{
    return is_string($_POST['csrf'] ?? null) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function courseRegistrationComingSoon(array $course): bool
{
    return in_array($course['code'] ?? '', ['CLPA', 'HELP'], true);
}

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) return null;
    static $userProfileColumnsReady = false;
    if (!$userProfileColumnsReady) {
        ensureUserRegionColumn(database());
        ensureUserSignupMethodColumns(database());
        ensureProfilePhotoColumn(database());
        ensureBillingAddressColumns(database());
        ensureDemoAccessSchema(database());
        $userProfileColumnsReady = true;
    }
    $query = database()->prepare('SELECT id, name, email, username, role, demo_privileged, region, profile_photo, billing_address_line1, billing_address_line2, billing_city, billing_state, billing_postcode, billing_country, created_at FROM users WHERE id = ? AND active = 1');
    $query->execute([$_SESSION['user_id']]);
    return $query->fetch() ?: null;
}

function requireRole(string $role): array
{
    $user = currentUser();
    if (!$user || $user['role'] !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
    return $user;
}
