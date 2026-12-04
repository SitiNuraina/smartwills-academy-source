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

function pendingPaymentUrl(array $checkout): string
{
    return 'payment.php?id=' . (int) $checkout['course_id']
        . (!empty($checkout['intake_date']) ? '&intake_date=' . rawurlencode($checkout['intake_date']) : '');
}

function cspsExternalCheckoutUrl(): string
{
    return 'https://app.mysmartwills.com/course/checkout.php?id=TE84AWNHC95TMY2W';
}
