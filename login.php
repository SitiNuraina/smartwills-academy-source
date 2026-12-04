<?php
declare(strict_types=1);
ob_start();

// Bootstrap starts the shared Academy session before any output.
require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/backend/src/oauth.php';
require_once __DIR__ . '/backend/controller/auth.php';

$pageTitle = 'SmartWills Academy · Sign in';

echo '<!DOCTYPE html>';
echo '<html lang="en" class="h-100">';
echo '<head>';
echo '<meta charset="UTF-8">';
echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
echo '<title>' . escape($pageTitle) . '</title>';
echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">';
echo '<link rel="stylesheet" href="assets/css/auth.css?v=' . filemtime(__DIR__ . '/assets/css/auth.css') . '">';
echo '<link rel="stylesheet" href="assets/css/typography.css?v=1">';
echo '</head>';
echo '<body class="auth-page auth-login">';
echo '<main class="auth-shell">';
echo '<aside class="auth-promo" aria-label="SmartWills Academy">';
echo '<svg class="auth-promo__motifs" viewBox="0 0 240 64" aria-hidden="true" focusable="false"><g class="auth-motif-item auth-motif-item--one"><title>Wills and estate planning</title><circle cx="32" cy="32" r="24"/><path d="M24 23h16v19H24zM27 28h10M27 33h10M27 38h7"/></g><g class="auth-motif-item auth-motif-item--two"><title>Protecting loved ones</title><circle cx="120" cy="32" r="24"/><circle cx="114" cy="28" r="4"/><circle cx="127" cy="30" r="3"/><path d="M106 42c1-7 4-10 9-10s8 3 9 10M122 38c1-4 3-6 6-6s5 2 6 6"/></g><g class="auth-motif-item auth-motif-item--three"><title>Planning for the future</title><circle cx="208" cy="32" r="24"/><path d="M199 39c10-1 17-8 18-18-10 1-17 8-18 18ZM199 39l12-12"/></g></svg>';
echo '<div class="auth-promo__motif-hints" aria-label="Icon descriptions"><span tabindex="0" role="img" aria-label="Wills and estate planning" data-tooltip="Wills and estate planning"></span><span tabindex="0" role="img" aria-label="Protecting loved ones" data-tooltip="Protecting loved ones"></span><span tabindex="0" role="img" aria-label="Planning for the future" data-tooltip="Planning for the future"></span></div>';
echo '<svg class="auth-promo__art" viewBox="0 0 240 220" aria-hidden="true" focusable="false"><path d="M120 116V67M120 91c-4-17-17-28-34-32M120 81c5-20 19-32 39-35M120 105c-12-12-25-16-39-14M120 98c12-13 26-17 41-16"/><path d="M86 59c-1-13 9-22 21-19 1 12-8 21-21 19ZM159 46c2-13-8-22-20-20-2 12 7 21 20 20ZM80 91c-1-11 7-18 18-16 1 10-6 17-18 16ZM162 82c2-11-6-18-17-16-1 10 6 17 17 16Z"/><path d="M34 135c25-15 54-14 86 4 32-18 61-19 86-4v42c-27-15-55-15-86 2-31-17-59-17-86-2v-42Z"/><path d="M46 145c20-10 42-8 66 5M128 150c24-13 46-15 66-5M46 160c20-10 42-8 66 5M128 165c24-13 46-15 66-5M120 139v40"/><path d="m58 98 4 10 10 4-10 4-4 10-4-10-10-4 10-4 4-10ZM185 91l3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7Z"/></svg>';
echo '<div class="auth-promo__content">';
echo '<span class="auth-promo__eyebrow">SMARTWILLS RT ACADEMY</span>';
echo '<h2>Make your next move.<br>Learn with confidence.</h2>';
echo '<p class="auth-promo__description">Explore wills, trusts and legacy planning at your own pace.</p>';
echo '</div>';
echo '</aside>';
echo '<section class="auth-panel">';
echo '<div class="auth-panel-inner">';
echo '<a class="auth-brand" href="home.php" aria-label="SmartWills Academy home"><img src="assets/image/academy-logo.png" alt=""><span class="auth-brand__name" aria-hidden="true"><strong>SMARTWILLS</strong><span>RT ACADEMY</span></span></a>';
echo '<form id="login_form" method="POST" action="login.php">';
echo '<span class="auth-access-label">YOUR LEARNING SPACE</span>';
echo '<h1>' . ($user ? 'Your account' : 'Welcome back') . '</h1>';
echo '<p class="auth-intro">' . ($user ? 'You’re signed in and ready to continue.' : 'Sign in to continue your learning journey.') . '</p>';
echo '<div id="alert_box" class="mb-3" aria-live="polite">';
if ($error !== '') echo '<div class="alert alert-danger" role="alert">' . escape($error) . '</div>';
if ($notice !== '') echo '<div class="alert alert-success" role="status">' . escape($notice) . '</div>';
echo '</div>';
echo '<input type="hidden" name="csrf" value="' . escape($_SESSION['csrf']) . '">';
if ($user) {
    echo '<p class="text-center">Welcome, ' . escape($user['name']) . '</p>';
    echo '<a href="my-learning.php" class="w-100 btn btn-lg btn-danger mb-3">My Learning</a>';
    echo '<button class="w-100 btn btn-outline-secondary mb-3" type="submit" name="action" value="logout">Sign out</button>';
} else {
    foreach (oauthAvailableProviders() as $provider => $label) {
        echo '<a class="w-100 btn btn-oauth mb-2" href="oauth-start.php?provider=' . escape($provider) . '">Continue with ' . escape($label) . '</a>';
    }
    if (oauthAvailableProviders()) echo '<div class="auth-divider"><span>or sign in with email</span></div>';
    echo '<div class="form-floating mb-3">';
    echo '<input type="text" class="form-content form-control" id="email" name="email" placeholder="Email address or username" autocomplete="username" maxlength="254" required>';
    echo '<label for="email" class="text-dark">Email address or username</label>';
    echo '</div>';
    echo '<div class="form-floating mb-3">';
    echo '<input type="password" class="form-content form-control" id="password" name="password" placeholder="Password" autocomplete="current-password" required>';
    echo '<label for="password" class="text-dark">Password</label>';
    echo '<button class="password-toggle" type="button" aria-label="Show password" aria-controls="password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="password-eye-slash" d="m4 4 16 16"/></svg></button>';
    echo '</div>';
    echo '<p class="password-caps-warning" id="password_caps_warning" aria-live="polite" hidden><span aria-hidden="true">!</span> Caps Lock is on</p>';
    echo '<p class="text-start mb-3"><a href="forgot-password.php">Forgot password?</a></p>';
    echo '<button class="w-100 btn btn-lg btn-danger mb-3" type="submit" name="action" value="login">Sign in</button>';
}
if (!$user) echo '<p class="text-center">New to SmartWills Academy? <a href="courses-page.php">Start enrolling in a course</a></p>';
echo '<p class="text-center auth-back-link"><a href="home.php">Back to Academy</a></p>';
echo '</form>';
echo '</div>';
echo '</section>';
echo '</main>';
echo '<script src="assets/js/auth.js" defer></script>';
echo '</body>';
echo '</html>';
