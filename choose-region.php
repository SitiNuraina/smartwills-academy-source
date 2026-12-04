<?php
declare(strict_types=1);
require_once __DIR__ . '/backend/includes/bootstrap.php';
header('Cache-Control: no-store');
$user = currentUser();
if (!$user) { header('Location: login.php', true, 303); exit; }
$regions = ['Malaysia', 'Singapore', 'Thailand'];
if (in_array($user['region'] ?? '', $regions, true)) { header('Location: courses-page.php', true, 303); exit; }
$error = '';
$region = is_string($_POST['region'] ?? null) ? $_POST['region'] : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Please try again.';
    } elseif (!in_array($region, $regions, true)) {
        $error = 'Choose a country to continue.';
    } else {
        $query = database()->prepare('UPDATE users SET region=? WHERE id=?');
        $query->execute([$region, $user['id']]);
        header('Location: courses-page.php', true, 303);
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Choose your country | SmartWills Academy</title><link rel="stylesheet" href="assets/css/global.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/region.css"><link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body>
<main class="region-choice">
    <a href="home.php"><img src="assets/image/academy-logo.png" alt="SmartWills Academy" width="180"></a>
    <h1>Choose your country</h1>
    <p>We will show courses for your country each time you sign in. You can change this later in My Profile.</p>
    <?php if ($error !== ''): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?>
    <form method="post" action="choose-region.php">
        <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
        <label for="region">Country</label>
        <select id="region" name="region" required><option value="">Select country</option><?php foreach ($regions as $option): ?><option value="<?= escape($option) ?>" <?= $region === $option ? 'selected' : '' ?>><?= escape($option) ?></option><?php endforeach; ?></select>
        <button class="btn-primary" type="submit">Show my courses →</button>
    </form>
</main>
</body>
</html>
