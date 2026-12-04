<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/backend/src/bootstrap.php';
$db = database();
$ids = [];
$limitKeys = [];
$ipKey = hash('sha256', 'ip:127.0.0.1');
$readIp = $db->prepare('SELECT * FROM login_limits WHERE identity_hash=?');
$readIp->execute([$ipKey]);
$priorIp = $readIp->fetch();
$base = 'http://127.0.0.1/smartwills-academy/';
function regionRequest($client, string $path, ?array $post = null): array {
    global $base;
    curl_setopt_array($client, [CURLOPT_URL => $base . $path, CURLOPT_POST => $post !== null]);
    if ($post !== null) curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($post));
    $body = curl_exec($client);
    if ($body === false) throw new RuntimeException(curl_error($client));
    return [(int) curl_getinfo($client, CURLINFO_HTTP_CODE), $body, curl_getinfo($client, CURLINFO_REDIRECT_URL)];
}
function regionCheck(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
try {
    foreach (['Malaysia', 'Singapore', null] as $region) {
        $email = 'region-test-' . bin2hex(random_bytes(8)) . '@example.com';
        $password = 'Test!Aa123';
        $db->prepare('INSERT INTO users(name,email,password_hash,region) VALUES (?,?,?,?)')->execute(['Region test', $email, password_hash($password, PASSWORD_DEFAULT), $region]);
        $ids[] = (int) $db->lastInsertId();
        $limitKeys[] = hash('sha256', 'email:' . $email);
        $client = curl_init();
        curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 15]);
        [, $body] = regionRequest($client, 'login.php');
        regionCheck((bool) preg_match('/name="csrf" value="([^"]+)"/', $body, $match), 'Missing login CSRF');
        [$status] = regionRequest($client, 'login.php', ['action' => 'login', 'email' => $email, 'password' => $password, 'csrf' => $match[1]]);
        regionCheck($status === 303, 'Login failed');
        [$status, $body, $redirect] = regionRequest($client, 'courses-page.php');
        if ($region === null) {
            regionCheck($status === 303 && str_ends_with($redirect, '/choose-region.php'), 'Legacy account must choose a region');
            [, $body] = regionRequest($client, 'choose-region.php');
            preg_match('/name="csrf" value="([^"]+)"/', $body, $match);
            regionCheck(regionRequest($client, 'choose-region.php', ['region' => 'Singapore', 'csrf' => 'invalid'])[0] === 403, 'Invalid CSRF accepted');
            regionCheck(regionRequest($client, 'choose-region.php', ['region' => 'Singapore', 'csrf' => $match[1]])[0] === 303, 'Region save failed');
            [, $body] = regionRequest($client, 'courses-page.php');
            $region = 'Singapore';
        }
        regionCheck(str_contains($body, 'id="region-filter" value="' . $region . '"'), 'Incorrect default region');
        regionCheck(str_contains($body, 'Explore ' . $region . ' Courses'), 'Incorrect country heading');
        preg_match_all('/<article class="card course-card catalog-card" ([^>]+)>/', $body, $cards);
        $visible = 0;
        foreach ($cards[1] as $attributes) {
            if (str_contains($attributes, 'hidden')) continue;
            regionCheck(str_contains($attributes, 'data-region="' . $region . '"'), 'Wrong country course initially visible');
            $visible++;
        }
        regionCheck($visible > 0, 'No country courses visible');
        if ($region === 'Singapore') {
            $cspsId = (int) $db->query("SELECT id FROM courses WHERE code='CSPS'")->fetchColumn();
            [, $courseBody] = regionRequest($client, 'course/course.php?id=' . $cspsId);
            regionCheck(str_contains($courseBody, 'id="course-enrol-form" method="get" action="../payment.php"'), 'Enrol must go directly to payment');
            regionCheck(!str_contains($courseBody, 'add-to-cart-dialog') && !str_contains($courseBody, 'class="header-cart"'), 'Cart UI still present');
            $intake = $db->query("SELECT intake_date FROM course_intakes WHERE course_id=$cspsId AND status='open' AND intake_date >= CURRENT_DATE ORDER BY intake_date LIMIT 1")->fetchColumn();
            [$paymentStatus, $paymentBody] = regionRequest($client, 'payment.php?id=' . $cspsId . ($intake ? '&intake_date=' . rawurlencode($intake) : ''));
            regionCheck($paymentStatus === 200 && str_contains($paymentBody, 'Complete your enrolment'), 'Direct payment page unavailable');
        }
        regionCheck(regionRequest($client, 'home.php')[0] === 303, 'Signed-in home must route to country courses');
        curl_close($client);
    }
    echo "PASS: Malaysia/Singapore login routing, country course visibility, and legacy country selection with CSRF.\n";
} finally {
    foreach ($ids as $id) $db->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    foreach ($limitKeys as $key) $db->prepare('DELETE FROM login_limits WHERE identity_hash=?')->execute([$key]);
    if ($priorIp) {
        $db->prepare('UPDATE login_limits SET attempts=?,window_started=? WHERE identity_hash=?')->execute([$priorIp['attempts'], $priorIp['window_started'], $ipKey]);
    } else {
        $db->prepare('DELETE FROM login_limits WHERE identity_hash=?')->execute([$ipKey]);
    }
}
