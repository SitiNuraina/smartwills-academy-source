<?php
require_once __DIR__ . '/course/catalog.php';

$user = currentUser();
if (!$user) {
    header('Location: login.php', true, 303);
    exit;
}

$basePath = '';
$cspsId = courseIdByCode('CSPS');
$cspsCourse = $cspsId !== null ? courseById((int) $cspsId) : null;
$cspsState = $cspsId !== null ? academyState($cspsId) : null;
$cspsLessonCount = $cspsCourse ? count(academyLessons($cspsCourse)) : 0;
$hasCspsProfessionalTitle = $cspsLessonCount > 0
    && !empty($cspsState['passed'])
    && (int) ($cspsState['completed'] ?? 0) >= $cspsLessonCount;
$initial = strtoupper(substr(trim($user['name']), 0, 1));
$profilePhoto = academyProfilePhoto($user);
$profileMessage = $_SESSION['profile_message'] ?? null;
unset($_SESSION['profile_message']);
$billingMessage = $_SESSION['billing_message'] ?? null;
unset($_SESSION['billing_message']);
$passwordMessage = $_SESSION['password_message'] ?? null;
unset($_SESSION['password_message']);
$activeTab = $passwordMessage ? 'security' : ($billingMessage ? 'address' : 'profile');
$editingTab = ($profileMessage['type'] ?? '') === 'error' ? 'profile' : (($billingMessage['type'] ?? '') === 'error' ? 'address' : (($passwordMessage['type'] ?? '') === 'error' ? 'security' : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile | SmartWills Academy</title>
    <link rel="stylesheet" href="assets/css/global.css?v=<?= filemtime(__DIR__ . '/assets/css/global.css') ?>">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/header.css?v=<?= filemtime(__DIR__ . '/assets/css/header.css') ?>">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(__DIR__ . '/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="assets/css/profile.css?v=<?= filemtime(__DIR__ . '/assets/css/profile.css') ?>">
    <script src="assets/js/header.js" defer></script>
    <script src="assets/js/dropdown.js?v=<?= filemtime(__DIR__ . '/assets/js/dropdown.js') ?>" defer></script>
    <script src="assets/js/billing.js?v=<?= filemtime(__DIR__ . '/assets/js/billing.js') ?>" defer></script>
    <script src="assets/js/profile.js?v=<?= filemtime(__DIR__ . '/assets/js/profile.js') ?>" defer></script>
<link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body class="academy-page profile-page">
    <a class="skip-link" href="#profile-main">Skip to profile</a>
    <?php require __DIR__ . '/course/header.php'; ?>
    <main class="profile-main" id="profile-main">
        <nav class="profile-breadcrumb" aria-label="Breadcrumb"><a href="home.php">Home</a><span aria-hidden="true">›</span><span>Member</span></nav>
        <section class="member-hero" aria-label="Member profile">
            <div class="member-identity">
                <div class="profile-avatar-wrap">
                    <form class="profile-photo-form" method="post" action="backend/profile-photo.php" enctype="multipart/form-data">
                        <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
                        <input id="profile-photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" required onchange="this.form.requestSubmit()">
                        <label class="profile-avatar-trigger" for="profile-photo" title="Upload or change profile photo">
                            <?php if ($profilePhoto): ?><img class="profile-avatar" src="<?= escapeHtml($profilePhoto) ?>" alt="Profile photo for <?= escapeHtml($user['name']) ?>"><?php else: ?><span class="profile-avatar" aria-hidden="true"><?= escapeHtml($initial) ?></span><?php endif; ?>
                            <span class="profile-photo-camera" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7h3l1.5-2h7L17 7h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.5"/></svg></span>
                            <span class="profile-photo-sr-only">Choose or change profile photo</span>
                        </label>
                    </form>
                </div>
                <div class="member-identity-copy">
                    <p class="profile-eyebrow">SMARTWILLS ACADEMY MEMBER</p>
                    <h1><?= escapeHtml($user['name']) ?></h1>
                    <?php if ($hasCspsProfessionalTitle): ?>
                    <span class="profile-professional-title">CSPS Professional (Pro)</span>
                    <?php endif; ?>
                    <div class="profile-member-meta"><span><?= escapeHtml(ucfirst($user['role'])) ?> account</span></div>
                </div>
            </div>
        </section>
        <?php if ($profileMessage): ?><p class="profile-message <?= $profileMessage['type'] === 'error' ? 'is-error' : 'is-success' ?>" role="<?= $profileMessage['type'] === 'error' ? 'alert' : 'status' ?>"><?= escapeHtml($profileMessage['text']) ?></p><?php endif; ?>
        <div class="profile-content-grid">
            <section class="profile-panel profile-account-tabs-panel" aria-labelledby="profile-details-title">
                <div class="profile-panel-heading profile-details-heading">
                    <div><p class="profile-eyebrow">ACCOUNT</p><h2 id="profile-details-title">Personal details</h2></div>
                </div>
                <div class="profile-overview-tabs" role="tablist" aria-label="Profile information" data-heading-target="profile-details-title">
                    <button class="profile-overview-tab" id="profile-overview-tab-profile" type="button" role="tab" aria-controls="profile-overview-panel-profile" aria-selected="<?= $activeTab === 'profile' ? 'true' : 'false' ?>" tabindex="<?= $activeTab === 'profile' ? '0' : '-1' ?>">Personal details</button>
                    <button class="profile-overview-tab" id="profile-overview-tab-security" type="button" role="tab" aria-controls="profile-overview-panel-security" aria-selected="<?= $activeTab === 'security' ? 'true' : 'false' ?>" tabindex="<?= $activeTab === 'security' ? '0' : '-1' ?>">Account security</button>
                    <button class="profile-overview-tab" id="profile-overview-tab-address" type="button" role="tab" aria-controls="profile-overview-panel-address" aria-selected="<?= $activeTab === 'address' ? 'true' : 'false' ?>" tabindex="<?= $activeTab === 'address' ? '0' : '-1' ?>">Billing address</button>
                </div>
                <section class="profile-overview-panel-content" id="profile-overview-panel-profile" role="tabpanel" aria-labelledby="profile-overview-tab-profile" <?= $activeTab === 'profile' ? '' : 'hidden' ?>>
                    <?php if ($editingTab !== 'profile'): ?>
                        <div class="profile-details-toolbar">
                            <p class="profile-member-since profile-inline-edit-summary">
                                <span>Member since <?= escapeHtml(date('j M Y', strtotime((string) $user['created_at']))) ?></span>
                            </p>
                            <button class="profile-edit-toggle profile-inline-edit-toggle" type="button" data-toggle-editor="profile" aria-controls="profile-edit-form">Edit profile</button>
                        </div>
                        <dl class="profile-details">
                            <div><dt>Full name</dt><dd><?= escapeHtml($user['name']) ?></dd></div>
                            <div><dt>Email</dt><dd><?= escapeHtml($user['email'] ?: 'Not provided') ?></dd></div>
                            <div><dt>Username</dt><dd><?= escapeHtml($user['username'] ?: 'Not set') ?></dd></div>
                            <div><dt>Region</dt><dd><?= escapeHtml($user['region'] ?: 'Not set') ?></dd></div>
                            <div><dt>Account type</dt><dd><?= escapeHtml(ucfirst($user['role'])) ?></dd></div>
                        </dl>
                    <?php endif; ?>
                    <form class="account-form profile-inline-editor" id="profile-edit-form" method="post" action="backend/profile-details.php" <?= $editingTab === 'profile' ? '' : 'hidden' ?>>
                        <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
                        <label for="profile-name">Full name</label><input id="profile-name" name="name" type="text" maxlength="150" autocomplete="name" value="<?= escapeHtml($user['name']) ?>" required>
                        <label for="profile-email">Email address</label><input id="profile-email" name="email" type="email" maxlength="254" autocomplete="email" value="<?= escapeHtml($user['email'] ?? '') ?>">
                        <label for="profile-username">Username</label><input id="profile-username" name="username" type="text" maxlength="100" autocomplete="username" value="<?= escapeHtml($user['username'] ?? '') ?>">
                        <div class="account-form-row">
                            <div><label for="profile-region">Region</label><select id="profile-region" name="region" data-custom-dropdown><option value="">Select region</option><?php if (!empty($user['region']) && !in_array($user['region'], ['Singapore', 'Malaysia', 'Thailand'], true)): ?><option value="<?= escapeHtml($user['region']) ?>" selected><?= escapeHtml($user['region']) ?></option><?php endif; ?><?php foreach (['Singapore', 'Malaysia', 'Thailand'] as $region): ?><option value="<?= escapeHtml($region) ?>" <?= ($user['region'] ?? '') === $region ? 'selected' : '' ?>><?= escapeHtml($region) ?></option><?php endforeach; ?></select></div>
                            <div class="account-type-field"><span>Account type</span><strong><?= escapeHtml(ucfirst($user['role'])) ?></strong></div>
                        </div>
                        <div class="profile-inline-actions"><button class="account-save-button" type="submit"><span aria-hidden="true">✓</span> Save changes</button><button class="profile-cancel-button" type="button" data-cancel-editor="profile">Cancel</button></div>
                    </form>
                </section>
                <section class="profile-overview-panel-content" id="profile-overview-panel-address" role="tabpanel" aria-labelledby="profile-overview-tab-address" <?= $activeTab === 'address' ? '' : 'hidden' ?>>
                    <?php if ($billingMessage): ?><p class="profile-message <?= $billingMessage['type'] === 'error' ? 'is-error' : 'is-success' ?>" role="<?= $billingMessage['type'] === 'error' ? 'alert' : 'status' ?>"><?= escapeHtml($billingMessage['text']) ?></p><?php endif; ?>
                    <?php if ($editingTab !== 'address'): ?>
                        <button class="profile-security-heading profile-inline-edit-toggle" type="button" data-toggle-editor="address" aria-controls="billing-edit-form">
                            <span class="profile-overview-icon" aria-hidden="true">⌖</span>
                            <span class="profile-security-copy">
                                <strong><?= escapeHtml($user['billing_address_line1'] ?: 'No address saved') ?></strong>
                                <small><?= escapeHtml($user['billing_city'] ?: 'Saved address for your course purchases.') ?></small>
                            </span>
                            <span class="profile-security-link"><?= $user['billing_address_line1'] ? 'Edit' : 'Add' ?> ›</span>
                        </button>
                    <?php endif; ?>
                    <form class="account-form profile-inline-editor" id="billing-edit-form" method="post" action="backend/billing-address.php" <?= $editingTab === 'address' ? '' : 'hidden' ?>>
                        <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
                        <label for="profile-billing-address-line1">Address line 1</label><input id="profile-billing-address-line1" name="billing_address_line1" type="text" maxlength="255" autocomplete="address-line1" value="<?= escapeHtml($user['billing_address_line1'] ?? '') ?>" required>
                        <label for="profile-billing-address-line2">Address line 2 <span>(optional)</span></label><input id="profile-billing-address-line2" name="billing_address_line2" type="text" maxlength="255" autocomplete="address-line2" value="<?= escapeHtml($user['billing_address_line2'] ?? '') ?>">
                        <div class="account-form-row"><div><label for="profile-billing-city">City</label><input id="profile-billing-city" name="billing_city" type="text" maxlength="100" autocomplete="address-level2" value="<?= escapeHtml($user['billing_city'] ?? '') ?>" required></div><div><label for="profile-billing-state">State / Province <span>(optional)</span></label><input id="profile-billing-state" name="billing_state" type="text" maxlength="100" autocomplete="address-level1" value="<?= escapeHtml($user['billing_state'] ?? '') ?>"></div></div>
                        <div class="account-form-row"><div><label for="profile-billing-postcode">Postal code</label><input id="profile-billing-postcode" name="billing_postcode" type="text" maxlength="20" autocomplete="postal-code" value="<?= escapeHtml($user['billing_postcode'] ?? '') ?>" required></div><div><label for="profile-billing-country">Country</label><input id="profile-billing-country" name="billing_country" type="text" maxlength="100" autocomplete="country-name" value="<?= escapeHtml($user['billing_country'] ?? '') ?>" required></div></div>
                        <div class="profile-inline-actions"><button class="account-save-button" type="submit"><span aria-hidden="true">✓</span> Save changes</button><button class="profile-cancel-button" type="button" data-cancel-editor="address">Cancel</button></div>
                    </form>
                </section>
                <section class="profile-overview-panel-content" id="profile-overview-panel-security" role="tabpanel" aria-labelledby="profile-overview-tab-security" <?= $activeTab === 'security' ? '' : 'hidden' ?>>
                    <?php if ($passwordMessage): ?><p class="profile-message <?= $passwordMessage['type'] === 'error' ? 'is-error' : 'is-success' ?>" role="<?= $passwordMessage['type'] === 'error' ? 'alert' : 'status' ?>"><?= escapeHtml($passwordMessage['text']) ?></p><?php endif; ?>
                    <?php if ($editingTab !== 'security'): ?>
                        <button class="profile-security-heading profile-inline-edit-toggle" type="button" data-toggle-editor="security" aria-controls="password-change-form">
                            <span class="profile-overview-icon" aria-hidden="true">▣</span>
                            <span class="profile-security-copy"><strong>Password &amp; security</strong><small>Change your password and protect your account.</small></span>
                            <span class="profile-security-link">Manage ›</span>
                        </button>
                    <?php endif; ?>
                    <form class="account-form password-change-form profile-inline-editor" id="password-change-form" method="post" action="backend/profile-password.php" <?= $editingTab === 'security' ? '' : 'hidden' ?>>
                        <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
                        <label for="password-current">Current password</label><span class="password-field-wrap"><input id="password-current" name="current_password" type="password" autocomplete="current-password" required><button class="profile-password-toggle" type="button" aria-label="Show current password" aria-controls="password-current" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="password-eye-slash" d="m4 4 16 16"/></svg></button></span>
                        <label for="password-new">New password</label><span class="password-field-wrap"><input id="password-new" name="new_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><button class="profile-password-toggle" type="button" aria-label="Show new password" aria-controls="password-new" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="password-eye-slash" d="m4 4 16 16"/></svg></button></span>
                        <small>Use 8–12 characters with uppercase, lowercase, and a symbol.</small>
                        <label for="password-confirm">Confirm new password</label><span class="password-field-wrap"><input id="password-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><button class="profile-password-toggle" type="button" aria-label="Show confirm new password" aria-controls="password-confirm" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="password-eye-slash" d="m4 4 16 16"/></svg></button></span>
                        <div class="profile-inline-actions"><button class="account-save-button" type="submit"><span aria-hidden="true">✓</span> Change password</button><button class="profile-cancel-button" type="button" data-cancel-editor="security">Cancel</button></div>
                    </form>
                </section>
            </section>
        </div>
    </main>
    <?php require __DIR__ . '/course/footer.php'; ?>
</body>
</html>
