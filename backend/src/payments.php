<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/billing.php';
require_once __DIR__ . '/intakes.php';
require_once __DIR__ . '/pending-payment.php';

function demoPaymentOptions(): array {
    return ['fpx' => ['Maybank', 'CIMB', 'Public Bank', 'RHB', 'Hong Leong Bank'], 'card' => ['Demo Visa', 'Demo Mastercard'], 'ewallet' => ['Touch ’n Go eWallet', 'GrabPay', 'Boost']];
}

function completeDemoPayment(PDO $db, int $userId, int $courseId, string $method, string $provider, ?string $intakeDate = null, ?array $billingAddress = null): string {
    ensurePendingCheckoutTable($db);
    if (!in_array($provider, demoPaymentOptions()[$method] ?? [], true)) throw new RuntimeException('Choose a valid payment method and provider.');
    if ($billingAddress !== null) $billingAddress = validateBillingAddress($billingAddress);
    $ownsTransaction = !$db->inTransaction();
    if ($ownsTransaction) $db->beginTransaction();
    try {
        if ($billingAddress !== null) saveBillingAddress($db, $userId, $billingAddress);
        $q = $db->prepare("SELECT * FROM courses WHERE id=? AND status='published' FOR UPDATE");
        $q->execute([$courseId]); $course = $q->fetch();
        if (!$course || (float)$course['price'] <= 0) throw new RuntimeException('This course does not require payment.');
        if (courseRegistrationComingSoon($course)) throw new RuntimeException('Registration Coming Soon');
        if ($course['code'] !== 'CSPS' && $course['prerequisite_course_id'] !== null) {
            $q = $db->prepare('SELECT a.id FROM assessment_attempts a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.user_id=? AND e.course_id=? AND a.passed=1 LIMIT 1');
            $q->execute([$userId, $course['prerequisite_course_id']]);
            if (!$q->fetchColumn()) throw new RuntimeException('Complete the prerequisite course first.');
        }

        $q = $db->prepare('SELECT reference FROM demo_payments WHERE user_id=? AND course_id=?');
        $q->execute([$userId, $courseId]); $reference = $q->fetchColumn();
        if (!$reference) {
            $intakeDate = validateCourseIntake($course['code'], $intakeDate);
            $q = $db->prepare('SELECT id FROM enrollments WHERE user_id=? AND course_id=?');
            $q->execute([$userId, $courseId]);
            if ($q->fetchColumn()) throw new RuntimeException('You are already enrolled in this course.');
            $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(10)));
            $q = $db->prepare('INSERT INTO demo_payments (user_id,course_id,reference,amount,currency,method,provider) VALUES (?,?,?,?,?,?,?)');
            $q->execute([$userId,$courseId,$reference,$course['price'],$course['currency'],$method,$provider]);
        }
        $q = $db->prepare('INSERT INTO enrollments (user_id,course_id,intake_date) VALUES (?,?,?) ON DUPLICATE KEY UPDATE id=id');
        $q->execute([$userId,$courseId,$intakeDate]);
        $pending = $db->prepare('DELETE FROM pending_checkouts WHERE user_id=? AND course_id=?');
        $pending->execute([$userId, $courseId]);
        if ($ownsTransaction) $db->commit();
        return $reference;
    } catch (Throwable $e) {
        if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
        throw $e;
    }
}

function completeDemoCartPayment(PDO $db, int $userId, array $items, string $method, string $provider, ?array $billingAddress = null): array {
    if (!in_array($provider, demoPaymentOptions()[$method] ?? [], true)) throw new RuntimeException('Choose a valid payment method and provider.');
    if (!$items) throw new RuntimeException('Your cart is empty.');
    if ($billingAddress !== null) $billingAddress = validateBillingAddress($billingAddress);
    ksort($items, SORT_NUMERIC);
    $db->beginTransaction();
    try {
        if ($billingAddress !== null) saveBillingAddress($db, $userId, $billingAddress);
        $references = [];
        $purchasedProgrammes = [];
        foreach ($items as $courseId => $intakeDate) {
            $courseId = filter_var($courseId, FILTER_VALIDATE_INT);
            if ($courseId === false || $courseId < 1 || (!is_string($intakeDate) && $intakeDate !== null)) {
                throw new RuntimeException('Your cart contains an invalid course.');
            }
            $query = $db->prepare("SELECT * FROM courses WHERE id=? AND status='published' FOR UPDATE");
            $query->execute([$courseId]);
            $course = $query->fetch();
            if (!$course || (float) $course['price'] <= 0) throw new RuntimeException('A course in your cart is unavailable or does not require payment.');
            $programmeId = (int) ($course['parent_program_id'] ?? 0);
            if ($programmeId > 0 && isset($purchasedProgrammes[$programmeId])) {
                throw new RuntimeException('CLPA courses require separate registration and payment. Check out one CLPA course at a time.');
            }
            if ($programmeId > 0) $purchasedProgrammes[$programmeId] = true;
            if (courseRegistrationComingSoon($course)) throw new RuntimeException('Registration Coming Soon');
            if ($course['code'] !== 'CSPS' && $course['prerequisite_course_id'] !== null) {
                $query = $db->prepare('SELECT a.id FROM assessment_attempts a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.user_id=? AND e.course_id=? AND a.passed=1 LIMIT 1');
                $query->execute([$userId, $course['prerequisite_course_id']]);
                if (!$query->fetchColumn()) throw new RuntimeException('Complete the prerequisite course first.');
            }
            $intakeDate = validateCourseIntake($course['code'], $intakeDate);
            $query = $db->prepare('SELECT id FROM enrollments WHERE user_id=? AND course_id=?');
            $query->execute([$userId, $courseId]);
            if ($query->fetchColumn()) throw new RuntimeException('You are already enrolled in a course in your cart. Remove it and try again.');
            $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(10)));
            $query = $db->prepare('INSERT INTO demo_payments (user_id,course_id,reference,amount,currency,method,provider) VALUES (?,?,?,?,?,?,?)');
            $query->execute([$userId, $courseId, $reference, $course['price'], $course['currency'], $method, $provider]);
            $query = $db->prepare('INSERT INTO enrollments (user_id,course_id,intake_date) VALUES (?,?,?)');
            $query->execute([$userId, $courseId, $intakeDate]);
            $references[(int) $courseId] = $reference;
        }
        $db->commit();
        return $references;
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
