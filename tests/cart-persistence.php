<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../backend/src/bootstrap.php';
require_once __DIR__ . '/../backend/src/cart.php';

$db = database();
$tag = bin2hex(random_bytes(8));
$userId = null;
$courseId = null;

try {
    $db->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)')->execute([
        'Cart persistence test',
        'cart-persist-' . $tag,
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
    ]);
    $userId = (int) $db->lastInsertId();

    $db->prepare("INSERT INTO courses (code, title, price, status) VALUES (?, 'Cart persistence test course', 1, 'published')")->execute([
        'CART-PERSIST-' . strtoupper($tag),
    ]);
    $courseId = (int) $db->lastInsertId();

    $_SESSION['user_id'] = $userId;
    academySetCart([$courseId => '2026-11-01']);
    unset($_SESSION['academy_cart']);

    if (academyCart() !== [$courseId => '2026-11-01']) {
        throw new RuntimeException('Cart item did not persist for the signed-in user.');
    }

    academySetCart([]);
    $_SESSION['academy_cart'] = [$courseId => null];
    if (academyCart() !== [$courseId => null]) {
        throw new RuntimeException('Existing session cart did not migrate to persistent storage.');
    }
    unset($_SESSION['academy_cart']);
    if (academyCart() !== [$courseId => null]) {
        throw new RuntimeException('Migrated cart did not persist after session loss.');
    }

    academySetCart([]);
    if (academyCart() !== []) {
        throw new RuntimeException('Persisted cart did not clear correctly.');
    }

    echo "PASS: cart items persist per user across session loss and clear correctly.\n";
} finally {
    $_SESSION = [];
    if ($userId !== null) $db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
    if ($courseId !== null) $db->prepare('DELETE FROM courses WHERE id = ?')->execute([$courseId]);
}
