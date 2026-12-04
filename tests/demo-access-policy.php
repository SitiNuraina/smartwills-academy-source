<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/backend/src/learning.php';

$check = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

$check(!academyDemoEnvironmentAllowed('production', true), 'Production must reject demo mode even when its flag is true.');
$check(!academyDemoEnvironmentAllowed('development', false), 'Demo mode must remain disabled by default.');
$check(academyDemoEnvironmentAllowed('development', true), 'Explicit development demo mode should be allowed.');
$check(academyDemoEnvironmentAllowed('staging', true), 'Explicit staging demo mode should be allowed.');
$check(!academyDemoEnvironmentAllowed('production-like', true), 'Unknown environments must reject demo mode.');
$check(academyDemoIdentityAllowed(['email' => 'demo@smartwills.com', 'demo_privileged' => 1]), 'The privileged demo account should be accepted.');
$check(!academyDemoIdentityAllowed(['email' => 'other@smartwills.com', 'demo_privileged' => 1]), 'Another address must not inherit demo access.');
$check(!academyDemoIdentityAllowed(['email' => 'demo@smartwills.com', 'demo_privileged' => 0]), 'The email alone must not grant demo access.');

echo "PASS: demo environment and identity policy rejects production, disabled mode, other emails, and unprivileged accounts.\n";
