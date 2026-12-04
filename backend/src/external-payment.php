<?php
declare(strict_types=1);
require_once __DIR__ . '/pending-payment.php';

function ensureExternalPaymentTable(PDO $db): void
{
    $db->exec('CREATE TABLE IF NOT EXISTS external_payment_confirmations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id BIGINT UNSIGNED NOT NULL,
        course_id BIGINT UNSIGNED NOT NULL,
        reference VARCHAR(190) NOT NULL UNIQUE,
        verified_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY learner_course (user_id, course_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

// Only called by the CLI after an operator verifies the external payment.
function confirmExternalCspsPayment(PDO $db, string $email, string $reference): void
{
    if (PHP_SAPI !== 'cli') throw new RuntimeException('Manual payment confirmation requires CLI access.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || trim($reference) === '' || strlen($reference) > 190) throw new RuntimeException('Provide a valid account email and verified payment reference.');
    ensurePendingCheckoutTable($db);
    ensureDemoAccessSchema($db);
    ensureExternalPaymentTable($db);
    $db->beginTransaction();
    try {
        $q = $db->prepare("SELECT u.id AS user_id, c.id AS course_id, p.course_id AS pending_course_id, p.intake_date, x.reference AS confirmed_reference FROM users u JOIN courses c ON c.code='CSPS' LEFT JOIN pending_checkouts p ON p.user_id=u.id AND p.course_id=c.id LEFT JOIN external_payment_confirmations x ON x.user_id=u.id AND x.course_id=c.id WHERE u.email=? AND u.active=1 FOR UPDATE");
        $q->execute([$email]);
        $pending = $q->fetch();
        if (!$pending) throw new RuntimeException('No CSPS account was found for this email.');
        if ($pending['confirmed_reference'] !== null) {
            if (!hash_equals((string) $pending['confirmed_reference'], trim($reference))) throw new RuntimeException('This CSPS enrolment already has a different verified payment reference.', 409);
        } elseif ($pending['pending_course_id'] === null) {
            throw new RuntimeException('No pending CSPS registration for this account.');
        } else {
            $q = $db->prepare('INSERT INTO external_payment_confirmations(user_id,course_id,reference) VALUES(?,?,?)');
            $q->execute([$pending['user_id'], $pending['course_id'], trim($reference)]);
        }
        $q = $db->prepare('INSERT INTO enrollments(user_id,course_id,intake_date) VALUES(?,?,?) ON DUPLICATE KEY UPDATE id=id');
        $q->execute([$pending['user_id'], $pending['course_id'], $pending['intake_date']]);
        $q = $db->prepare('DELETE FROM pending_checkouts WHERE user_id=? AND course_id=?');
        $q->execute([$pending['user_id'], $pending['course_id']]);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
