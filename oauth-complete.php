<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/backend/src/oauth.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

if (!empty($_SESSION['user_id'])) {
    unset($_SESSION['oauth_pending']);
    header('Location: my-learning.php', true, 303);
    exit;
}

$pending = $_SESSION['oauth_pending'] ?? null;
if (!is_array($pending)
    || !in_array($pending['provider'] ?? null, ['google', 'facebook'], true)
    || !is_string($pending['subject'] ?? null)
    || !is_string($pending['email'] ?? null)
    || !is_string($pending['name'] ?? null)
) {
    $_SESSION['oauth_error'] = 'Please start social sign-up again.';
    header('Location: login.php', true, 303);
    exit;
}

$regions = ['Singapore', 'Malaysia', 'Thailand'];
$error = '';
$region = is_string($_POST['region'] ?? null) ? $_POST['region'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!validCsrf()) {
            http_response_code(403);
            $error = 'Your session expired. Please try again.';
        } elseif (!in_array($region, $regions, true)) {
            $error = 'Choose a valid region.';
        } else {
            $db = database();
            ensureUserSignupMethodColumns($db);
            $existingEmail = $db->prepare('SELECT id FROM users WHERE email = ?');
            $existingEmail->execute([$pending['email']]);
            if ($existingEmail->fetch()) {
                unset($_SESSION['oauth_pending']);
                $_SESSION['oauth_error'] = 'An account already uses this email. Sign in with that account first; accounts are not linked automatically.';
                header('Location: login.php', true, 303);
                exit;
            }

            $insert = $db->prepare("INSERT INTO users (name, email, password_hash, signup_method, oauth_subject, role, region) VALUES (?, ?, ?, ?, ?, 'student', ?)");
            $insert->execute([
                $pending['name'],
                $pending['email'],
                password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                $pending['provider'],
                $pending['subject'],
                $region,
            ]);
            oauthSetUserSession((int) $db->lastInsertId());
            header('Location: my-learning.php', true, 303);
            exit;
        }
    } catch (PDOException $exception) {
        if (($exception->errorInfo[1] ?? null) === 1062) {
            $error = 'An account already uses this email or social identity. Please sign in or try again.';
        } else {
            error_log('Academy OAuth sign-up: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'The account service is unavailable. Please try again later.';
        }
    } catch (Throwable $exception) {
        error_log('Academy OAuth sign-up: ' . $exception->getMessage());
        http_response_code(503);
        $error = 'The account service is unavailable. Please try again later.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartWills Academy · Complete sign up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/auth.css?v=<?= filemtime(__DIR__ . '/assets/css/auth.css') ?>">
<link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body class="auth-page auth-signup">
<main class="auth-shell">
    <section class="auth-panel">
        <div class="auth-panel-inner">
            <a class="auth-brand" href="home.php" aria-label="SmartWills Academy home"><img src="assets/image/academy-logo.png" alt="SmartWills RT Academy"></a>
            <form method="post" action="oauth-complete.php">
                <span class="auth-access-label">ONE LAST STEP</span>
                <h1>Complete your account</h1>
                <p class="auth-intro">Signed in with <?= escape(ucfirst($pending['provider'])) ?> as <?= escape($pending['email']) ?>. Choose your region to continue.</p>
                <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= escape($error) ?></div><?php endif; ?>
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <div class="form-floating mb-3">
                    <select class="form-select" id="region" name="region" required>
                        <option value="" disabled <?= $region === '' ? 'selected' : '' ?>></option>
                        <?php foreach ($regions as $option): ?>
                            <option value="<?= escape($option) ?>" <?= $region === $option ? 'selected' : '' ?>><?= escape($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="region">Region</label>
                </div>
                <button class="w-100 btn btn-lg btn-danger" type="submit">Complete sign up</button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
