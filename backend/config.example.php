<?php
// Copy to config.local.php and set your local database credentials.
return [
    'host' => '127.0.0.1',
    'port' => 8889,
    'database' => 'smartwills_academy',
    'username' => 'root',
    'password' => 'root',

    // Demo bypass is disabled unless explicitly enabled in development/staging.
    'environment' => 'production',
    'demo_mode' => false,
    // Login-free course admin preview is restricted to development and loopback requests.
    'admin_demo_access' => false,

    // SMTP settings for password reset and workshop notification emails (tls = STARTTLS, ssl = implicit TLS).
    'mail_host' => 'smtp.gmail.com',
    'mail_port' => 587,
    'mail_username' => 'your-account@gmail.com',
    'mail_password' => 'your-16-character-app-password',
    'mail_from' => 'your-account@gmail.com',
    'mail_encryption' => 'tls',

    // OAuth callback URLs must exactly match the URLs registered with each provider.
    'google_client_id' => '',
    'google_client_secret' => '',
    'google_redirect_uri' => 'http://localhost/smartwills%20academy/oauth-callback.php',
    'facebook_app_id' => '',
    'facebook_app_secret' => '',
    'facebook_redirect_uri' => 'http://localhost/smartwills%20academy/oauth-callback.php',
    'facebook_graph_version' => 'v24.0',
];
