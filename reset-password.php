<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/includes/bootstrap.php';

$token = is_string($_GET['token'] ?? $_POST['token'] ?? null) ? (string) ($_GET['token'] ?? $_POST['token']) : '';
$validToken = preg_match('/^[a-f0-9]{64}$/D', $token) === 1;
$error = '';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Please try again.';
    } elseif (!$validToken) {
        $error = 'This reset link is invalid or has expired. Request a new one.';
    } else {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
        if (strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Use a password between 8 and 72 characters.';
        } elseif ($password !== $confirmation) {
            $error = 'Your passwords do not match.';
        } else {
            try {
                $db = database();
                $db->beginTransaction();
                $find = $db->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
                $find->execute([hash('sha256', $token)]);
                $accountId = $find->fetchColumn();
                if (!$accountId) {
                    $db->rollBack();
                    $error = 'This reset link is invalid or has expired. Request a new one.';
                } else {
                    $update = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND active = 1');
                    $update->execute([password_hash($password, PASSWORD_DEFAULT), (int) $accountId]);
                    $delete = $db->prepare('DELETE FROM password_reset_tokens WHERE user_id = ?');
                    $delete->execute([(int) $accountId]);
                    $db->commit();
                    $validToken = false;
                    $message = 'Your password has been changed. You can now sign in.';
                }
            } catch (Throwable $exception) {
                if (isset($db) && $db->inTransaction()) $db->rollBack();
                error_log('Academy password reset: ' . $exception->getMessage());
                http_response_code(503);
                $error = 'The account service is unavailable. Please try again later.';
            }
        }
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Reset password · SmartWills Academy</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="assets/css/auth.css?v=<?= filemtime(__DIR__ . '/assets/css/auth.css') ?>"><link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body class="auth-page"><main class="auth-shell"><section class="auth-panel"><div class="auth-panel-inner"><a class="auth-brand" href="home.php"><img src="assets/image/academy-logo.png" alt="SmartWills RT Academy"></a><form method="post"><span class="auth-access-label">ACCOUNT RECOVERY</span><h1>Reset password</h1><p class="auth-intro">Choose a new password for your account.</p>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>
<?php if ($message): ?><div class="alert alert-success" role="status"><?= escape($message) ?></div><p class="text-center"><a href="login.php">Sign in</a></p><?php elseif (!$validToken): ?><div class="alert alert-warning" role="alert">This reset link is invalid or has expired. <a href="forgot-password.php">Request a new link</a>.</div><?php else: ?>
<input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>"><input type="hidden" name="token" value="<?= escape($token) ?>"><div class="form-floating mb-3"><input type="password" class="form-control" id="password" name="password" placeholder="New password" autocomplete="new-password" minlength="8" maxlength="72" required><label for="password">New password</label></div><div class="form-floating mb-3"><input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Confirm password" autocomplete="new-password" minlength="8" maxlength="72" required><label for="password_confirmation">Confirm password</label></div><button class="w-100 btn btn-lg btn-danger mb-3" type="submit">Update password</button><?php endif; ?><p class="text-center"><a href="login.php">Back to sign in</a></p></form></div></section></main></body></html>
