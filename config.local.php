<?php
// Copy to config.local.php and set your local database credentials.
return [
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'mysmartw_academy',
    'username' => 'smartwill_academy',
    'password' => 'smartwills_academy',

    // SMTP settings for password reset emails (tls = STARTTLS, ssl = implicit TLS).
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