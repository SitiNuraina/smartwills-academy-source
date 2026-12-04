<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

if (PHP_SAPI !== 'cli') startSession();

require_once dirname(__DIR__) . '/src/pending-payment.php';
if (PHP_SAPI !== 'cli' && !empty($_SESSION['user_id'])) {
    $entry = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
    $root = dirname(__DIR__, 2);
    $allowed = array_map('realpath', [$root . '/payment.php', $root . '/signup.php', $root . '/pending-payment.php', $root . '/login.php']);
    if (!in_array($entry, $allowed, true) && pendingCheckout(database(), (int) $_SESSION['user_id'])) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        $relative = str_replace('\\', '/', substr((string) $entry, strlen($root) + 1));
        $depth = substr_count($relative, '/');
        for ($i = 0; $i < $depth; $i++) $base = str_replace('\\', '/', dirname($base));
        header('Location: ' . rtrim($base, '/') . '/pending-payment.php', true, 303);
        exit;
    }
}
