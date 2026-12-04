<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/backend/src/oauth.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

function oauthStartError(): never
{
    $_SESSION['oauth_error'] = 'Social sign-in is unavailable. Please try again or use email and password.';
    header('Location: login.php', true, 303);
    exit;
}

if (!empty($_SESSION['user_id'])) {
    header('Location: my-learning.php', true, 303);
    exit;
}

$provider = is_string($_GET['provider'] ?? null) ? $_GET['provider'] : '';
try {
    $settings = oauthProviderConfig($provider);
    $state = bin2hex(random_bytes(32));
    $verifier = rtrim(strtr(base64_encode(random_bytes(64)), '+/', '-_'), '=');
    $_SESSION['oauth'][$provider] = [
        'state' => $state,
        'verifier' => $verifier,
    ];

    if ($provider === 'google') {
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $parameters = [
            'client_id' => $settings['client_id'],
            'redirect_uri' => $settings['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ];
        header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($parameters), true, 302);
        exit;
    }

    $graphVersion = databaseConfig()['facebook_graph_version'] ?? 'v24.0';
    if (!is_string($graphVersion) || !preg_match('/^v[0-9]+\.[0-9]+$/D', $graphVersion)) {
        throw new RuntimeException('The Facebook Graph API version is invalid.');
    }
    $parameters = [
        'client_id' => $settings['client_id'],
        'redirect_uri' => $settings['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'email,public_profile',
        'state' => $state,
    ];
    header('Location: https://www.facebook.com/' . $graphVersion . '/dialog/oauth?' . http_build_query($parameters), true, 302);
    exit;
} catch (Throwable $exception) {
    error_log('Academy OAuth start: ' . $exception->getMessage());
    oauthStartError();
}
