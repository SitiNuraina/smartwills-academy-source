<?php
declare(strict_types=1);

// Keep registration and external payment as separate steps.
if (empty($_GET['id'])) { header('Location: courses-page.php', true, 303); exit; }
$checkoutSignup = true;
require __DIR__ . '/payment.php';
