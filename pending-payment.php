<?php
require_once __DIR__ . '/backend/includes/bootstrap.php';
header('Cache-Control: no-store');
$user = currentUser();
if (!$user) { header('Location: login.php', true, 303); exit; }
$checkout = pendingCheckout(database(), (int) $user['id']);
if (!$checkout) { header('Location: my-learning.php', true, 303); exit; }
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment pending | SmartWills Academy</title>
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/pending-payment.css">
<link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body>
    <main class="pending-backdrop">
        <section class="pending-dialog" role="alertdialog" aria-modal="true" aria-labelledby="pending-title" aria-describedby="pending-description">
            <span class="pending-icon" aria-hidden="true">⌛</span>
            <h1 id="pending-title">Your payment is still pending.</h1>
            <p id="pending-description">Your account has been registered. Continue payment to complete your enrolment. Access to My Learning will be available after your payment has been verified. You do not need to register again.</p>
            <a class="btn-primary" href="<?= escape(pendingPaymentUrl($checkout)) ?>">Continue Payment →</a>
            <form method="post" action="login.php">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <button type="submit" name="action" value="logout">Sign out</button>
            </form>
        </section>
    </main>
</body>
</html>
