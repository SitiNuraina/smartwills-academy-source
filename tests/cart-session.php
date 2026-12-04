<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../backend/src/cart.php';

$_SESSION['academy_cart'] = ['2' => '2026-11-01', 5 => null, 'invalid' => null, 0 => null];
$expected = [2 => '2026-11-01', 5 => null];
if (academyCart() !== $expected || academyCartCount() !== 2) {
    throw new RuntimeException('Cart session normalization or count failed.');
}

academySetCart([7 => null]);
if (academyCart() !== [7 => null] || academyCartCount() !== 1) {
    throw new RuntimeException('Cart session update failed.');
}

academySetCart([]);
if (academyCartCount() !== 0) {
    throw new RuntimeException('Clearing the cart failed.');
}

echo "PASS: cart items normalize, update, count and clear correctly.\n";
