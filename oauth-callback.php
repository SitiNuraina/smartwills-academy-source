<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/backend/src/oauth.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function oauthCallbackFail(string $message): never
{
    unset($_SESSION['oauth_pending']);
    $_SESSION['oauth_error'] = $message;
    header('Location: login.php', true, 303);
    exit;
}

if (!empty($_SESSION['user_id'])) {
    header('Location: my-learning.php', true, 303);
    exit;
}

$state = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
$provider = '';
$pendingAuth = null;
foreach (['google', 'facebook'] as $candidate) {
    $candidateAuth = $_SESSION['oauth'][$candidate] ?? null;
    if (is_array($candidateAuth)
        && is_string($candidateAuth['state'] ?? null)
        && is_string($candidateAuth['verifier'] ?? null)
        && $state !== ''
        && hash_equals($candidateAuth['state'], $state)
    ) {
        $provider = $candidate;
        $pendingAuth = $candidateAuth;
        unset($_SESSION['oauth'][$candidate]);
        break;
    }
}
if ($provider === '' || !is_array($pendingAuth)) {
    oauthCallbackFail('Your social sign-in session expired. Please try again.');
}
if (isset($_GET['error']) || !is_string($_GET['code'] ?? null) || $_GET['code'] === '') {
    oauthCallbackFail('Social sign-in was cancelled or could not be completed.');
}

try {
    $profile = oauthProfile($provider, $_GET['code'], $pendingAuth['verifier']);
    $subject = is_string($profile['subject']) ? trim($profile['subject']) : '';
    $email = is_string($profile['email']) ? strtolower(trim($profile['email'])) : '';
    $name = is_string($profile['name']) ? trim($profile['name']) : '';
    if ($subject === '' || strlen($subject) > 255) {
        throw new RuntimeException('The identity provider returned an invalid account ID.');
    }

    $db = database();
    ensureUserSignupMethodColumns($db);
    $lookup = $db->prepare('SELECT id, active FROM users WHERE signup_method = ? AND oauth_subject = ?');
    $lookup->execute([$provider, $subject]);
    $account = $lookup->fetch();
    if ($account) {
        if ((int) $account['active'] !== 1) {
            oauthCallbackFail('This account is inactive. Please contact support.');
        }
        oauthSetUserSession((int) $account['id']);
        header('Location: my-learning.php', true, 303);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254 || $name === '' || strlen($name) > 150) {
        throw new RuntimeException('The identity provider did not return a usable verified email and name.');
    }
    $existing = $db->prepare('SELECT id FROM users WHERE email = ?');
    $existing->execute([$email]);
    if ($existing->fetch()) {
        oauthCallbackFail('An account already uses this email. Sign in with that account first; accounts are not linked automatically.');
    }

    $_SESSION['oauth_pending'] = [
        'provider' => $provider,
        'subject' => $subject,
        'email' => $email,
        'name' => $name,
    ];
    header('Location: oauth-complete.php', true, 303);
    exit;
} catch (Throwable $exception) {
    error_log('Academy OAuth callback: ' . $exception->getMessage());
    oauthCallbackFail('Social sign-in could not be completed. Please try again or use email and password.');
}
