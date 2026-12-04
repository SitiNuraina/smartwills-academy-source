<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/backend/src/smtp.php';

$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Please try again.';
    } else {
        $email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
        if ($email === '' || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } else {
            try {
                $db = database();
                $db->exec('CREATE TABLE IF NOT EXISTS password_reset_tokens (user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, token_hash CHAR(64) NOT NULL, expires_at DATETIME NOT NULL, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
                $query = $db->prepare('SELECT id FROM users WHERE email = ? AND active = 1 LIMIT 1');
                $query->execute([$email]);
                $account = $query->fetch();
                if ($account) {
                    $token = bin2hex(random_bytes(32));
                    $save = $db->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR)) ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash), expires_at = VALUES(expires_at)');
                    $save->execute([(int) $account['id'], hash('sha256', $token)]);
                    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                    $host = preg_replace('/[^a-zA-Z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
                    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
                    $url = $scheme . '://' . $host . ($path ? $path : '') . '/reset-password.php?token=' . rawurlencode($token);
                    $subject = 'Reset your SmartWills Academy password';
                    $body = "We received a request to reset your password. Use this link within one hour:\n\n{$url}\n\nIf you did not request this, you can ignore this email.";
                    sendAcademyEmail($email, $subject, $body);
                }
                $message = 'If an active account matches that email, a password reset link has been sent.';
            } catch (Throwable $exception) {
                error_log('Academy password reset: ' . $exception->getMessage());
                http_response_code(503);
                $error = 'The account service is unavailable. Please try again later.';
            }
        }
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Forgot password · SmartWills Academy</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/auth.css?v=<?= filemtime(__DIR__ . '/assets/css/auth.css') ?>"><link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body class="auth-page"><main class="auth-shell"><section class="auth-panel"><div class="auth-panel-inner"><a class="auth-brand" href="home.php"><img src="assets/image/academy-logo.png" alt="SmartWills RT Academy"></a><form method="post"><span class="auth-access-label">ACCOUNT RECOVERY</span><h1>Forgot password?</h1><p class="auth-intro">Enter the email address linked to your account and we’ll send you a reset link.</p>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert alert-success" role="status"><?= escape($message) ?></div><?php endif; ?>
<input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>"><div class="form-floating mb-3"><input type="email" class="form-control" id="email" name="email" placeholder="Email address" autocomplete="email" maxlength="254" required><label for="email">Email address</label></div><button class="w-100 btn btn-lg btn-danger mb-3" type="submit">Send reset link</button><p class="text-center"><a href="login.php">Back to sign in</a></p></form></div></section></main></body></html>
