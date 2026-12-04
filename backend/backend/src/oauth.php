<?php
declare(strict_types=1);

function oauthProviderConfig(string $provider): array
{
    if (!in_array($provider, ['google', 'facebook'], true)) {
        throw new InvalidArgumentException('Unsupported sign-in provider.');
    }

    $config = databaseConfig();
    $settings = $provider === 'google'
        ? [
            'client_id' => $config['google_client_id'] ?? '',
            'client_secret' => $config['google_client_secret'] ?? '',
            'redirect_uri' => $config['google_redirect_uri'] ?? '',
        ]
        : [
            'client_id' => $config['facebook_app_id'] ?? '',
            'client_secret' => $config['facebook_app_secret'] ?? '',
            'redirect_uri' => $config['facebook_redirect_uri'] ?? '',
        ];

    foreach ($settings as $value) {
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('The OAuth provider is not configured.');
        }
    }

    if (!filter_var($settings['redirect_uri'], FILTER_VALIDATE_URL)
        || !in_array(parse_url($settings['redirect_uri'], PHP_URL_SCHEME), ['http', 'https'], true)
    ) {
        throw new RuntimeException('The OAuth callback URL is invalid.');
    }

    return $settings;
}

function oauthAvailableProviders(): array
{
    $available = [];
    foreach (['google' => 'Google', 'facebook' => 'Facebook'] as $provider => $label) {
        try {
            oauthProviderConfig($provider);
            $available[$provider] = $label;
        } catch (RuntimeException) {
            continue;
        }
    }
    return $available;
}

function oauthHttpJson(string $url, ?array $post = null, ?string $accessToken = null): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The PHP cURL extension is required for OAuth.');
    }

    $headers = ['Accept: application/json'];
    if ($accessToken !== null) {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }

    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Unable to initialize the OAuth request.');
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => $headers,
    ];
    if ($post !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($post);
    }
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    curl_close($curl);

    if ($body === false) {
        error_log('Academy OAuth request failed: ' . $curlError);
        throw new RuntimeException('The identity provider could not be reached.');
    }
    if ($status < 200 || $status >= 300) {
        error_log('Academy OAuth provider returned HTTP ' . $status . '.');
        throw new RuntimeException('The identity provider rejected sign-in.');
    }

    try {
        $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException('The identity provider returned an invalid response.', 0, $exception);
    }
    if (!is_array($data)) {
        throw new RuntimeException('The identity provider returned an invalid response.');
    }

    return $data;
}

function oauthProfile(string $provider, string $code, string $codeVerifier): array
{
    $settings = oauthProviderConfig($provider);
    if ($provider === 'google') {
        $token = oauthHttpJson('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $settings['client_id'],
            'client_secret' => $settings['client_secret'],
            'redirect_uri' => $settings['redirect_uri'],
            'grant_type' => 'authorization_code',
            'code_verifier' => $codeVerifier,
        ]);
        if (!is_string($token['access_token'] ?? null) || $token['access_token'] === '') {
            throw new RuntimeException('Google did not issue an access token.');
        }

        $profile = oauthHttpJson('https://openidconnect.googleapis.com/v1/userinfo', null, $token['access_token']);
        if (($profile['email_verified'] ?? false) !== true) {
            throw new RuntimeException('Google did not verify the account email.');
        }
        return [
            'subject' => $profile['sub'] ?? '',
            'email' => $profile['email'] ?? '',
            'name' => $profile['name'] ?? '',
        ];
    }

    $graphVersion = databaseConfig()['facebook_graph_version'] ?? 'v24.0';
    if (!is_string($graphVersion) || !preg_match('/^v[0-9]+\.[0-9]+$/D', $graphVersion)) {
        throw new RuntimeException('The Facebook Graph API version is invalid.');
    }
    $tokenUrl = 'https://graph.facebook.com/' . $graphVersion . '/oauth/access_token?'
        . http_build_query([
            'client_id' => $settings['client_id'],
            'client_secret' => $settings['client_secret'],
            'redirect_uri' => $settings['redirect_uri'],
            'code' => $code,
        ]);
    $token = oauthHttpJson($tokenUrl);
    if (!is_string($token['access_token'] ?? null) || $token['access_token'] === '') {
        throw new RuntimeException('Facebook did not issue an access token.');
    }

    $profileUrl = 'https://graph.facebook.com/' . $graphVersion . '/me?'
        . http_build_query(['fields' => 'id,name,email']);
    $profile = oauthHttpJson($profileUrl, null, $token['access_token']);
    return [
        'subject' => $profile['id'] ?? '',
        'email' => $profile['email'] ?? '',
        'name' => $profile['name'] ?? '',
    ];
}

function oauthSetUserSession(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    unset($_SESSION['oauth_pending']);
}
