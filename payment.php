<?php
require_once __DIR__ . '/course/catalog.php';
require_once __DIR__ . '/backend/src/payments.php';
require_once __DIR__ . '/backend/src/signup.php';
header('Cache-Control: no-store');
$user = currentUser();
$guestCheckout = $user === null;
$pendingCheckout = $user ? pendingCheckout(database(), (int) $user['id']) : null;
if ($pendingCheckout && (int) ($_GET['id'] ?? 0) !== (int) $pendingCheckout['course_id']) {
    header('Location: ' . pendingPaymentUrl($pendingCheckout), true, 303);
    exit;
}
$cartCheckout = ($_GET['cart'] ?? $_POST['cart'] ?? '') === '1';
if ($cartCheckout) {
    header('Location: courses-page.php', true, 303);
    exit;
}
$receiptIds = [];
if (is_string($_GET['receipt_ids'] ?? null)) {
    foreach (explode(',', $_GET['receipt_ids']) as $receiptId) {
        $validatedId = filter_var($receiptId, FILTER_VALIDATE_INT);
        if ($validatedId !== false && $validatedId > 0) $receiptIds[] = (int) $validatedId;
    }
}
$receiptIds = array_values(array_unique($receiptIds));
$receiptMode = $receiptIds !== [];
$cart = $cartCheckout ? academyCart() : [];
$checkoutItems = [];
if ($receiptMode) {
    foreach ($receiptIds as $courseId) $checkoutItems[$courseId] = ['course' => courseById($courseId), 'intake' => null];
} elseif ($cartCheckout) {
    foreach ($cart as $courseId => $intakeDate) $checkoutItems[$courseId] = ['course' => courseById((int) $courseId), 'intake' => $intakeDate];
} else {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id && courseById((int) $id)) $checkoutItems[$id] = ['course' => courseById((int) $id), 'intake' => $_POST['intake_date'] ?? $_GET['intake_date'] ?? null];
}
if (!$checkoutItems || count(array_filter($checkoutItems, static fn(array $item): bool => $item['course'] !== null)) !== count($checkoutItems)) {
    if ($cartCheckout && !$receiptMode) {
        $_SESSION['learning_error'] = 'Your cart is empty or contains an unavailable course.';
        header('Location: cart.php', true, 303);
        exit;
    }
    http_response_code(404);
    exit('Course not found.');
}
$ids = array_map('intval', array_keys($checkoutItems));
$id = $ids[0];
$course = $checkoutItems[$id]['course'];
$externalCspsCheckout = ($course['code'] ?? '') === 'CSPS';
if (!$receiptMode && $externalCspsCheckout && $user && academyDemoPrivileged($user)) {
    if (!academyEnrolled(3)) academyCreateCspsDemoEnrollment(database(), (int)$user['id'], $checkoutItems[$id]['intake']);
    header('Location: my-learning.php', true, 303);
    exit;
}
if (!$receiptMode && $externalCspsCheckout) {
    if ($guestCheckout && empty($checkoutSignup)) {
        header('Location: signup.php?id=' . (int) $id, true, 303);
        exit;
    }
    if (!$guestCheckout) {
        if (academyEnrolled($id)) {
            header('Location: my-learning.php', true, 303);
            exit;
        }
        if (courseIsLocked($course) || courseRegistrationComingSoon($course) || (float) ($course['payment_amount'] ?? 0) <= 0) {
            header('Location: course/course.php?id=' . (int) $id, true, 303);
            exit;
        }
        $cspsIntake = validateCourseIntake($course['code'], $checkoutItems[$id]['intake']);
        if (!$pendingCheckout) {
            createPendingCheckout(database(), (int) $user['id'], (int) $id, $cspsIntake);
            header('Location: pending-payment.php', true, 303);
            exit;
        }
        header('Location: ' . cspsExternalCheckoutUrl(), true, 303);
        exit;
    }
}
if (!$receiptMode && courseRegistrationComingSoon($course)) {
    header('Location: course/course.php?id=' . $id, true, 303);
    exit;
}
$intakeDate = $checkoutItems[$id]['intake'];
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$receiptQuery = database()->prepare('SELECT * FROM demo_payments WHERE user_id=? AND course_id IN (' . $placeholders . ')');
$receiptQuery->execute(array_merge([(int) ($user['id'] ?? 0)], $ids));
$receipts = [];
if ($user) {
    foreach ($receiptQuery->fetchAll() as $row) $receipts[(int) $row['course_id']] = $row;
}
$currencies = [];
foreach ($checkoutItems as $item) {
    $entry = $item['course'];
    $currency = (string) ($entry['currency'] ?? 'MYR');
    $currencies[$currency] = ($currencies[$currency] ?? 0) + (float) $entry['payment_amount'];
}
$checkoutTotalText = implode(' + ', array_map(
    static fn(string $currency, float $amount): string => $currency . ' ' . number_format($amount, 2),
    array_keys($currencies),
    array_values($currencies)
));
$checkoutValid = true;
$selectedProgrammes = [];
foreach ($checkoutItems as $courseId => $item) {
    $programmeId = (int) ($item['course']['parent_program_id'] ?? 0);
    if ($programmeId > 0 && isset($selectedProgrammes[$programmeId])) $checkoutValid = false;
    if ($programmeId > 0) $selectedProgrammes[$programmeId] = true;
    if (courseIsLocked($item['course']) || (float) $item['course']['payment_amount'] <= 0 || (!$receiptMode && !isset($receipts[$courseId]) && academyEnrolled($courseId))) {
        $checkoutValid = false;
        break;
    }
}
if (!$checkoutValid && !$receiptMode) {
    $_SESSION['learning_error'] = 'One or more courses cannot be checked out. Review your cart and try again.';
    header('Location: ' . ($cartCheckout ? 'cart.php' : 'course/course.php?id=' . $id), true, 303);
    exit;
}
if (!$receiptMode) {
    try {
        foreach ($checkoutItems as $courseId => $item) {
            if (!isset($receipts[$courseId])) validateCourseIntake($item['course']['code'], $item['intake']);
        }
    } catch (RuntimeException $exception) {
        if (!$cartCheckout) {
            $_SESSION['learning_error'] = $exception->getMessage();
            header('Location: course/course.php?id=' . $id . '#intake-picker', true, 303);
            exit;
        }
        $_SESSION['learning_error'] = $exception->getMessage();
        header('Location: cart.php', true, 303);
        exit;
    }
}
$error = ''; $receipt = null;
$selectedMethod = is_string($_POST['method'] ?? null) && isset(demoPaymentOptions()[$_POST['method']]) ? $_POST['method'] : 'fpx';
$selectedProvider = is_string($_POST['provider'] ?? null) ? $_POST['provider'] : '';
$signupName = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$signupEmail = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
$signupRegion = is_string($_POST['region'] ?? null) ? $_POST['region'] : '';
$billingAddress = [];
foreach (billingAddressFieldLimits() as $field => $limit) {
    $value = $_POST[$field] ?? $user[$field] ?? '';
    $billingAddress[$field] = is_string($value) ? trim($value) : '';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!validCsrf()) throw new RuntimeException('Your session expired. Refresh and try again.');
        $method = is_string($_POST['method'] ?? null) ? $_POST['method'] : '';
        $provider = is_string($_POST['provider'] ?? null) ? $_POST['provider'] : '';
        $billingAddress = validateBillingAddress($_POST);
        if ($guestCheckout) {
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
            $signupError = signupValidationError($signupName, $signupEmail, $signupRegion, $password, $confirmation);
            if ($signupError !== null) throw new RuntimeException($signupError);
            if (signupRateLimitExceeded(database(), $_SERVER['REMOTE_ADDR'] ?? 'unknown')) {
                http_response_code(429);
                throw new RuntimeException('Too many sign-up attempts. Please try again in 15 minutes.');
            }
            $existing = database()->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
            $existing->execute([$signupEmail, $signupEmail]);
            if ($existing->fetch()) {
                throw new RuntimeException('This email is already in use. Sign in or use another email address.');
            }

            ensureUserRegionColumn(database());
            ensureUserSignupMethodColumns(database());
            ensureBillingAddressColumns(database());
            $db = database();
            ensurePendingCheckoutTable($db);
            $db->beginTransaction();
            try {
                $newUserId = createLocalStudent($db, $signupName, $signupEmail, $signupRegion, $password);
                saveBillingAddress($db, $newUserId, $billingAddress);
                $pending = $db->prepare('INSERT INTO pending_checkouts (user_id, course_id, intake_date) VALUES (?, ?, ?)');
                $pending->execute([$newUserId, (int) $id, $intakeDate]);
                $db->commit();
            } catch (Throwable $exception) {
                if ($db->inTransaction()) $db->rollBack();
                throw $exception;
            }
            session_regenerate_id(true);
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            header('Location: ' . ($externalCspsCheckout ? 'pending-payment.php' : pendingPaymentUrl(['course_id' => $id, 'intake_date' => $intakeDate])), true, 303);
        } elseif ($cartCheckout) {
            completeDemoCartPayment(database(), (int) $user['id'], $cart, $method, $provider, $billingAddress);
            academySetCart([]);
            header('Location: payment.php?receipt_ids=' . rawurlencode(implode(',', $ids)), true, 303);
        } else {
            completeDemoPayment(database(), (int)$user['id'], (int)$id, $method, $provider, $intakeDate, $billingAddress);
            header('Location: course/course.php?id=' . $id . '#course-registration', true, 303);
        }
        exit;
    } catch (Throwable $e) {
        if ($e instanceof PDOException) {
            if (($e->errorInfo[1] ?? null) === 1062 && $guestCheckout) {
                $error = 'This email is already in use. Sign in or use another email address.';
            } else {
                $error = 'Payment is temporarily unavailable. Please try again.';
                error_log('Demo payment: ' . $e->getMessage());
            }
        } else {
            $error = $e->getMessage();
        }
    }
}
$receipt = $receipts[$id] ?? null;
$allReceipts = count($receipts) === count($checkoutItems);
$summaryLearner = $user['name'] ?? ($signupName !== '' ? $signupName : 'New learner');
$summaryEmail = $user['email'] ?? $signupEmail;
if (!$receiptMode && !$cartCheckout && !$receipt && academyEnrolled($id)) { header('Location: my-learning.php', true, 303); exit; }
$basePath = '';
?>
<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= $guestCheckout ? 'Sign Up' : 'Payment' ?> | SmartWills Academy</title>
        <link rel="stylesheet" href="assets/css/global.css">
        <link rel="stylesheet" href="assets/css/components.css">
        <link rel="stylesheet" href="assets/css/home.css?v=<?= filemtime(__DIR__.'/assets/css/home.css') ?>">
        <link rel="stylesheet" href="assets/css/header.css?v=<?= filemtime(__DIR__.'/assets/css/header.css') ?>">
        <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(__DIR__.'/assets/css/footer.css') ?>">
        <link rel="stylesheet" href="assets/css/payment.css?v=<?= filemtime(__DIR__.'/assets/css/payment.css') ?>">
        <script src="assets/js/header.js" defer></script>
        <script src="assets/js/billing.js?v=<?= filemtime(__DIR__.'/assets/js/billing.js') ?>" defer></script>
        <script src="assets/js/payment.js?v=<?= filemtime(__DIR__.'/assets/js/payment.js') ?>" defer></script>
    <link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
    <body class="academy-page payment-page">
        <a class="skip-link" href="#payment-main">Skip to payment</a>
        <?php require __DIR__.'/course/header.php'; ?>
        <main class="payment-main" id="payment-main">
            <a href="<?= $cartCheckout || $receiptMode ? 'cart.php' : 'course/course.php?id=' . $id ?>"><?= $cartCheckout || $receiptMode ? '← Back to cart' : '← Back to course' ?></a>
            <div class="payment-heading">
                <span class="payment-label">SMARTWILLS ACADEMY / CHECKOUT</span>
                <h1><?= $allReceipts ? 'Payment successful' : 'Complete your enrolment' ?></h1>
                <p><?= $allReceipts ? 'Your next chapter starts here. Find your courses in My Learning.' : ($guestCheckout ? 'Create your account, then continue to payment.' : 'Your account is ready. Complete your payment to access your course.') ?></p>
            </div>
            <?php if (!$allReceipts): ?><ol class="checkout-steps" aria-label="Enrolment progress"><li class="is-complete"><span>✓</span> Choose course</li><li class="is-current" aria-current="step"><span>2</span> Account &amp; payment</li><li><span>3</span> Sign in to learn</li></ol><?php endif; ?>
            <?php if ($allReceipts): ?>
<section class="payment-panel payment-success">
    <span class="success-icon" aria-hidden="true">✓</span>
    <h2><?= count($checkoutItems) > 1 ? 'Your courses are ready!' : 'You’re enrolled!' ?></h2>
    <?php foreach ($checkoutItems as $courseId => $item): $paidReceipt = $receipts[$courseId]; ?>
    <h3><?= escapeHtml($item['course']['title']) ?></h3>
    <dl>
        <div>
            <dt>Reference</dt>
            <dd><?= escapeHtml($paidReceipt['reference']) ?></dd>
        </div>
        <div>
            <dt>Amount</dt>
            <dd><?= escapeHtml($paidReceipt['currency'].' '.number_format((float)$paidReceipt['amount'],2)) ?></dd>
        </div>
        <div>
            <dt>Method</dt>
            <dd><?= escapeHtml(strtoupper($paidReceipt['method']).' · '.$paidReceipt['provider']) ?></dd>
        </div>
    </dl>
    <?php endforeach; ?>
    <p>Demo payment succeeded for all courses.</p>
    <a class="btn-primary" href="my-learning.php">Go to My Learning →</a>
</section>
<?php else: ?>
<div class="payment-grid">
    <section class="payment-panel payment-details">
        <div class="payment-section-label"><span><?= $guestCheckout ? '01 / ACCOUNT' : '02 / PAYMENT' ?></span><span class="demo-badge">Demo checkout</span></div>
        <h2><?= $guestCheckout ? 'Create your account' : 'Payment details' ?></h2>
        <p class="payment-muted"><?= $guestCheckout ? 'Register once. You can sign in to continue payment later.' : 'Choose a method to simulate a successful payment.' ?></p>
<?php if ($error): ?>
    <p class="payment-error" role="alert"><?= escapeHtml($error) ?></p>
<?php endif; ?>
<form method="post" action="<?= $guestCheckout && $externalCspsCheckout ? 'signup.php' : 'payment.php' ?>?<?= $cartCheckout ? 'cart=1' : 'id=' . $id ?>">
    <?php if ($cartCheckout): ?><input type="hidden" name="cart" value="1"><?php elseif ($intakeDate): ?><p class="payment-muted">Selected intake: <?= escapeHtml((new DateTimeImmutable($intakeDate))->format('l, j F Y')) ?></p><input type="hidden" name="intake_date" value="<?= escapeHtml($intakeDate) ?>"><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
<?php if ($guestCheckout): ?>
<fieldset class="checkout-account-fields">
    <legend>Create your account</legend>
    <p class="billing-fields-note">Your account will be ready after the demo payment. You’ll sign in next to start learning.</p>
    <label class="payment-field" for="checkout-name">Full name</label>
    <input id="checkout-name" name="name" type="text" maxlength="150" autocomplete="name" value="<?= escapeHtml($signupName) ?>" required>
    <label class="payment-field" for="checkout-email">Email address</label>
    <input id="checkout-email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= escapeHtml($signupEmail) ?>" required>
    <label class="payment-field" for="checkout-region">Region</label>
    <select id="checkout-region" name="region" required>
        <option value="" disabled <?= $signupRegion === '' ? 'selected' : '' ?>>Choose your region</option>
        <?php foreach (['Singapore', 'Malaysia', 'Thailand'] as $regionOption): ?>
        <option value="<?= escapeHtml($regionOption) ?>" <?= $signupRegion === $regionOption ? 'selected' : '' ?>><?= escapeHtml($regionOption) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="payment-field" for="checkout-password">Password</label>
    <input id="checkout-password" name="password" type="password" minlength="8" maxlength="12" autocomplete="new-password" required>
    <small class="checkout-password-hint">8–12 characters, including uppercase, lowercase and a symbol.</small>
    <label class="payment-field" for="checkout-password-confirmation">Confirm password</label>
    <input id="checkout-password-confirmation" name="password_confirmation" type="password" minlength="8" maxlength="12" autocomplete="new-password" required>
</fieldset>
<?php endif; ?>
<fieldset class="billing-fields">
    <legend>Billing address</legend>
    <p class="billing-fields-note">Your address is saved to your profile and prefilled next time.</p>
    <label class="payment-field" for="billing-address-line1">Address line 1</label>
    <input id="billing-address-line1" name="billing_address_line1" type="text" maxlength="255" autocomplete="address-line1" value="<?= escapeHtml($billingAddress['billing_address_line1']) ?>" required>
    <label class="payment-field" for="billing-address-line2">Address line 2 <span>(optional)</span></label>
    <input id="billing-address-line2" name="billing_address_line2" type="text" maxlength="255" autocomplete="address-line2" value="<?= escapeHtml($billingAddress['billing_address_line2']) ?>">
    <div class="billing-address-row">
        <div><label class="payment-field" for="billing-city">City</label><input id="billing-city" name="billing_city" type="text" maxlength="100" autocomplete="address-level2" value="<?= escapeHtml($billingAddress['billing_city']) ?>" required></div>
        <div><label class="payment-field" for="billing-state">State / Province <span>(optional)</span></label><input id="billing-state" name="billing_state" type="text" maxlength="100" autocomplete="address-level1" value="<?= escapeHtml($billingAddress['billing_state']) ?>"></div>
    </div>
    <div class="billing-address-row">
        <div><label class="payment-field" for="billing-postcode">Postal code</label><input id="billing-postcode" name="billing_postcode" type="text" maxlength="20" autocomplete="postal-code" value="<?= escapeHtml($billingAddress['billing_postcode']) ?>" required></div>
        <div><label class="payment-field" for="billing-country">Country</label><input id="billing-country" name="billing_country" type="text" maxlength="100" autocomplete="country-name" value="<?= escapeHtml($billingAddress['billing_country']) ?>" required></div>
    </div>
</fieldset>
<?php if (!$guestCheckout): ?>
<fieldset class="payment-methods">
    <legend>Payment method</legend>
<?php foreach (['fpx'=>'Online banking','card'=>'Debit / Credit Card','ewallet'=>'E-wallet'] as $value=>$label): ?>
    <label class="payment-method">
        <input type="radio" name="method" value="<?= $value ?>" <?= $value===$selectedMethod ? 'checked' : '' ?> required>
        <span class="method-content"><span class="method-icon" aria-hidden="true"><?php if ($value === 'fpx'): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="m3 9 9-6 9 6H3Zm2 3v7m7-7v7m7-7v7M3 21h18"/></svg><?php elseif ($value === 'card'): ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4"/></svg><?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="15" rx="3"/><path d="M3 9h18M17 13h4v4h-4a2 2 0 0 1 0-4ZM6 5V3h12"/></svg><?php endif; ?></span><strong><?= $label ?></strong><small><?= ['fpx'=>'FPX bank transfer','card'=>'Visa or Mastercard','ewallet'=>'Your preferred wallet'][$value] ?></small></span>
    </label>
<?php endforeach; ?>
</fieldset>
<label class="payment-field" for="payment-provider">Bank / payment provider</label>
<select id="payment-provider" name="provider" aria-describedby="payment-demo-note" required>
<?php foreach (demoPaymentOptions() as $method=>$providers): ?>
    <optgroup label="<?= strtoupper($method) ?>" data-method="<?= $method ?>">
<?php foreach ($providers as $provider): ?>
    <option value="<?= escapeHtml($provider) ?>" <?= $method === $selectedMethod && $provider === $selectedProvider ? 'selected' : '' ?>><?= escapeHtml($provider) ?></option>
<?php endforeach; ?></optgroup><?php endforeach; ?></select>
<fieldset class="demo-card-fields" id="demo-card-fields" hidden disabled>
    <legend>Card details</legend>
<p class="card-demo-hint">Demo only. Use <b>4242 4242 4242 4242</b> for Visa or <b>5555 5555 5555 4444</b> for Mastercard, expiry <b>12/30</b> and CVV <b>123</b>.</p>
<label class="payment-field" for="card-holder">Cardholder name</label><input id="card-holder" type="text" placeholder="Name on demo card" autocomplete="off" maxlength="100" required>
<label class="payment-field" for="card-number">Card number</label><input id="card-number" type="text" inputmode="numeric" placeholder="4242 4242 4242 4242" autocomplete="off" maxlength="19" pattern="4242 4242 4242 4242|5555 5555 5555 4444" title="Use one of the demo card numbers shown above." required>
<div class="card-input-row"><div><label class="payment-field" for="card-expiry">Expiry date</label><input id="card-expiry" type="text" inputmode="numeric" placeholder="MM/YY" autocomplete="off" maxlength="5" pattern="12/30" title="Use demo expiry 12/30." required></div><div><label class="payment-field" for="card-cvv">CVV</label><input id="card-cvv" type="password" inputmode="numeric" placeholder="123" autocomplete="off" maxlength="3" pattern="123" title="Use demo CVV 123." required></div></div>
</fieldset>
<p class="payment-note" id="payment-demo-note"><strong>Try the checkout, without the charge.</strong><br>This is a demo payment. Use demo details only.</p>
<?php else: ?>
<p class="payment-note">Create your account first, then continue to payment. Your account will be saved if you need to finish payment later.</p>
<?php endif; ?>
<button class="btn-primary payment-submit" type="submit"><?= $guestCheckout ? 'Register and continue to payment' : 'Complete enrolment · ' . escapeHtml($checkoutTotalText) ?> <span aria-hidden="true">→</span></button><p class="payment-footnote" role="status">Your course will appear in My Learning after payment.</p></form></section>
<aside class="payment-panel payment-summary">
    <div class="summary-heading"><span class="payment-label">YOUR ENROLMENT</span><h2>Order summary</h2><span class="summary-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m3 7 9-4 9 4-9 4-9-4Zm3 2v7c4 3 8 3 12 0V9M21 7v9"/></svg></span></div>
    <?php foreach ($checkoutItems as $courseId => $item): $summaryCourse = $item['course']; ?>
    <div class="summary-course">
        <?php if (!empty($summaryCourse['cover']) && hasImage($summaryCourse['cover'])): ?><img class="summary-cover" src="<?= escapeHtml($summaryCourse['cover']) ?>" alt=""><?php else: ?><div class="summary-course-art" aria-hidden="true"><span>SMARTWILLS<br>ACADEMY</span><strong><?= escapeHtml($summaryCourse['code']) ?></strong><svg viewBox="0 0 120 120" fill="none"><circle cx="60" cy="60" r="46"/><circle cx="60" cy="60" r="32"/><path d="M60 14v92M14 60h92M27 27l66 66M27 93l66-66"/></svg></div><?php endif; ?>
        <span class="payment-label"><?= escapeHtml($summaryCourse['code']) ?></span>
        <h3><?= escapeHtml($summaryCourse['title']) ?></h3>
        <p class="payment-muted">Your next step in professional learning.</p>
        <p class="payment-muted"><?= escapeHtml($summaryCourse['price']) ?><?php if ($item['intake']): ?> · Intake <?= escapeHtml((new DateTimeImmutable($item['intake']))->format('j M Y')) ?><?php endif; ?></p>
    </div>
    <?php endforeach; ?>
    <dl><div><dt>Learner</dt><dd><?= escapeHtml($summaryLearner) ?></dd></div><?php if ($summaryEmail !== ''): ?><div><dt>Email</dt><dd><?= escapeHtml($summaryEmail) ?></dd></div><?php endif; ?><?php foreach ($currencies as $currency => $amount): ?><div class="payment-total"><dt><?= count($checkoutItems) > 1 ? 'Total ' : 'Course fee' ?><span>Demo payment</span></dt><dd><?= escapeHtml($currency . ' ' . number_format($amount, 2)) ?></dd></div><?php endforeach; ?></dl>
    <div class="summary-benefits"><p><span aria-hidden="true">✓</span> Course access after enrolment</p><p><span aria-hidden="true">✓</span> Learning progress saved to your account</p></div>
    <p class="summary-demo">Demo mode · No money will be charged</p>
</aside></div>
<?php endif; ?></main><?php require __DIR__ . '/course/footer.php'; ?></body></html>
