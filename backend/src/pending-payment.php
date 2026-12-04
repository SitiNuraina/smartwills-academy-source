<?php
declare(strict_types=1);

function ensurePendingCheckoutTable(PDO $db): void
{
    static $ready = false;
    if ($ready) return;
    if (!$db->query("SHOW TABLES LIKE 'pending_checkouts'")->fetchColumn()) {
        if ($db->inTransaction()) throw new RuntimeException('Pending checkout storage must be initialized before starting a transaction.');
        $db->exec('CREATE TABLE IF NOT EXISTS pending_checkouts (
        user_id INT NOT NULL PRIMARY KEY,
        course_id INT NOT NULL,
        intake_date DATE NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
    $ready = true;
}

function pendingCheckout(PDO $db, int $userId): ?array
{
    ensurePendingCheckoutTable($db);
    $query = $db->prepare('SELECT course_id, intake_date FROM pending_checkouts WHERE user_id=?');
    $query->execute([$userId]);
    return $query->fetch() ?: null;
}

function createPendingCheckout(PDO $db, int $userId, int $courseId, ?string $intakeDate = null): void
{
    ensurePendingCheckoutTable($db);
    $ownsTransaction = !$db->inTransaction();
    if ($ownsTransaction) $db->beginTransaction();
    try {
        $user = $db->prepare('SELECT id FROM users WHERE id = ? AND active = 1 FOR UPDATE');
        $user->execute([$userId]);
        if (!$user->fetchColumn()) throw new RuntimeException('Student account not found.', 404);
        $existing = $db->prepare('SELECT course_id FROM pending_checkouts WHERE user_id = ? FOR UPDATE');
        $existing->execute([$userId]);
        $existingCourseId = $existing->fetchColumn();
        if ($existingCourseId !== false && (int) $existingCourseId !== $courseId) {
            throw new RuntimeException('Finish the pending course payment before starting another registration.', 409);
        }
        $insert = $db->prepare('INSERT INTO pending_checkouts (user_id, course_id, intake_date) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE user_id = VALUES(user_id)');
        $insert->execute([$userId, $courseId, $intakeDate]);
        if ($ownsTransaction) $db->commit();
    } catch (Throwable $error) {
        if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function pendingPaymentUrl(array $checkout): string
{
    return 'payment.php?id=' . (int) $checkout['course_id']
        . (!empty($checkout['intake_date']) ? '&intake_date=' . rawurlencode($checkout['intake_date']) : '');
}

function cspsExternalCheckoutUrl(): string
{
    return 'https://app.mysmartwills.com/course/checkout.php?id=TE84AWNHC95TMY2W';
}
