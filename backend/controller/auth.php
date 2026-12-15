<?php

declare(strict_types=1);

header('Cache-Control: no-store');

header('X-Content-Type-Options: nosniff');

header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

$error = '';
$notice = '';
$user = null;
function academyLoginDestination(PDO $db, int $userId): string
{
    $workshopReturn = $_SESSION['academy_workshop_return'] ?? '';
    unset($_SESSION['academy_workshop_return']);
    $roleQuery = $db->prepare('SELECT role FROM users WHERE id = ? AND active = 1');
    $roleQuery->execute([$userId]);
    if ($roleQuery->fetchColumn() === 'admin') return 'admin/course-management.php';
    if (pendingCheckout($db, $userId)) return 'pending-payment.php';
    return is_string($workshopReturn) && preg_match('/\Aworkshop-registration\.php\?session=[1-9][0-9]*\z/', $workshopReturn) ? $workshopReturn : 'my-learning.php';
}
if (!empty($_SESSION['payment_checkout_complete'])) {
    unset($_SESSION['payment_checkout_complete']);
    $notice = 'Your demo payment is complete. Sign in to start learning.';
}
if (isset($_SESSION['oauth_error'])) {
    $error = (string) $_SESSION['oauth_error'];
    unset($_SESSION['oauth_error']);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && currentUser()) {
        header('Location: ' . academyLoginDestination(database(), (int) $_SESSION['user_id']), true, 303);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validCsrf()) {
            http_response_code(403);
            $error = 'Your session expired. Please try again.';
        } 
        elseif (($_POST['action'] ?? '') === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: login.php', true, 303);
            exit;
        } 
        elseif (($_POST['action'] ?? '') === 'login') {
            $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if (strlen($email) > 254 || $email === '' || $password === '' || strlen($password) > 72) {
                $error = 'Email or password is incorrect.';
            } 
            else {
                $db = database();
                ensureUserSignupMethodColumns($db);
                // Count attempts atomically per email and IP, including concurrent requests.
                $keys = [hash('sha256', 'email:' . $email), hash('sha256', 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'))];
                $blocked = false;
                foreach ($keys as $key) {
                    $limit = $db->prepare('INSERT INTO login_limits (identity_hash, attempts, window_started) VALUES (?, 1, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE attempts = IF(window_started < UTC_TIMESTAMP() - INTERVAL 15 MINUTE, 1, attempts + 1), window_started = IF(window_started < UTC_TIMESTAMP() - INTERVAL 15 MINUTE, UTC_TIMESTAMP(), window_started)');
                    $limit->execute([$key]);
                    $read = $db->prepare('SELECT attempts FROM login_limits WHERE identity_hash = ?');
                    $read->execute([$key]);
                    if ((int) $read->fetchColumn() > 10) $blocked = true;
                }
                if ($blocked) {
                    http_response_code(429);
                    $error = 'Too many sign-in attempts. Please try again in 15 minutes.';
                } 
                else {
                    $query = $db->prepare('SELECT id, password_hash, active FROM users WHERE email = ? OR username = ?');
                    $query->execute([$email, $email]);
                    $account = $query->fetch();
                    $hash = $account['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
                    $verified = password_verify($password, $hash);
                    if ($account && $verified && (int) $account['active'] === 1) {
                        session_regenerate_id(true);
                        $_SESSION['user_id'] = (int) $account['id'];
                        $_SESSION['csrf'] = bin2hex(random_bytes(32));
                        header('Location: ' . academyLoginDestination($db, (int) $account['id']), true, 303);
                        exit;
                    }
                    $error = 'Email or password is incorrect.';
                }
            }
        } 
        else {
            http_response_code(400);
            $error = 'Invalid action.';
        }
    }

    $user = currentUser();
    
} catch (Throwable $exception) {
    error_log('Academy backend: ' . $exception->getMessage());
    http_response_code(503);
    $error = 'The account service is unavailable. Please complete database setup or try again later.';
}
