<?php // $basePath is set by the including page, never from request input. ?>
<?php
$headerUser = !empty($catalogUnavailable) ? null : currentUser();
$headerSignedIn = $headerUser !== null;
$headerProfilePhoto = $headerSignedIn ? academyProfilePhoto($headerUser) : null;
require_once __DIR__ . '/updates.php';
$headerAnnouncements = is_array($academyAnnouncements ?? null) ? $academyAnnouncements : [];
$headerAnnouncementCount = count($headerAnnouncements);
?>

<header class="academy-header site-header" data-signed-in="<?= $headerSignedIn ? 'true' : 'false' ?>">
    <a class="academy-brand" href="<?= $basePath ?>home.php" aria-label="SmartWills Academy home">
        <img src="<?= $basePath ?>assets/image/academy-logo.png" alt="SmartWills">
        <span class="academy-brand__name" aria-hidden="true"><strong>SMARTWILLS</strong><span>RT ACADEMY</span></span>
    </a>
    <button type="button" class="menu-toggle" aria-expanded="false" aria-controls="academy-navigation" aria-label="Open navigation"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
    <nav id="academy-navigation" class="site-navigation" aria-label="Main navigation">
        <div class="mobile-menu-heading">
            <strong class="mobile-menu-title">Menu</strong>
            <button type="button" class="menu-close" aria-expanded="false" aria-controls="academy-navigation" aria-label="Close navigation">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <div class="primary-navigation<?= !empty($landingHeader) ? ' landing-navigation' : '' ?>">
        <?php if (!empty($landingHeader)): ?>
            <?php foreach (['home' => 'Home', 'about' => 'About', 'courses-page' => 'Course', 'resources' => 'Resources', 'faq' => 'FAQ', 'contact' => 'Contact'] as $page => $label): ?>
                <?php $pageHref = $page === 'courses-page' ? (empty($activeNav) ? '#courses' : $basePath . 'home.php#courses') : $basePath . $page . '.php'; ?>
                <a class="nav-course" href="<?= $pageHref ?>" <?= ($activeNav ?? '') === $page ? 'aria-current="page"' : '' ?>><?= $label ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
        <?php if (empty($landingHeader) || $headerSignedIn): ?>
            <a class="nav-course" href="<?= $basePath . 'my-learning.php' ?>" <?= ($activeNav ?? '') === 'learning' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5.5A3.5 3.5 0 0 1 7.5 2H20v17H7.5A3.5 3.5 0 0 0 4 22V5.5Zm0 0A3.5 3.5 0 0 1 7.5 9H20"/></svg><span>My Learning</span>
            </a>
            <?php if (empty($landingHeader)): ?>
            <a class="nav-course" href="<?= $basePath . 'courses-page.php' ?>" <?= ($activeNav ?? '') === 'courses' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 9 9-5 9 5-9 5-9-5Zm4 2.2V16c2.8 2.2 7.2 2.2 10 0v-4.8M21 9v6"/></svg><span>Course</span>
            </a>
            <?php endif; ?>
            <a class="nav-course" href="<?= $basePath . ($headerSignedIn ? 'my-certificate.php' : 'login.php') ?>" <?= ($activeNav ?? '') === 'certificate' ? 'aria-current="page"' : '' ?>>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v13H6zM9 7h6M9 10h4m-2 4 3 2-1 5-2-2-2 2-1-5 3-2Z"/></svg><span>Certificate</span>
            </a>
        <?php endif; ?>
        </div>
        <div class="site-actions">

            <?php if (empty($landingHeader) || $headerSignedIn): ?>
            <div class="announcement-control">
                <button type="button" class="header-announcements" aria-label="Announcements<?= $headerAnnouncementCount ? ', ' . $headerAnnouncementCount . ' available' : '' ?>" aria-expanded="false" aria-controls="header-announcement-dropdown">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                    <?php if ($headerAnnouncementCount > 0): ?><span class="header-announcement-count" aria-hidden="true"><?= $headerAnnouncementCount > 9 ? '9+' : $headerAnnouncementCount ?></span><?php endif; ?>
                    <span class="mobile-action-label">Notifications</span>
                </button>
                <div class="announcement-dropdown" id="header-announcement-dropdown" hidden>
                    <strong>Announcements</strong>
                    <?php if ($headerAnnouncements): ?>
                        <ul>
                            <?php foreach ($headerAnnouncements as $announcement): ?>
                                <li>
                                    <span><?= escapeHtml((string) ($announcement['title'] ?? 'Update')) ?></span>
                                    <?php if (!empty($announcement['description'])): ?><p><?= escapeHtml((string) $announcement['description']) ?></p><?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>No new announcements.</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <button type="button" class="header-theme" aria-label="Dark mode is unavailable" title="Dark mode is unavailable" aria-pressed="false" disabled>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.1 15.2A8.2 8.2 0 0 1 8.8 3.9 8.5 8.5 0 1 0 20.1 15.2Z"/></svg>
                <span class="mobile-action-label">Dark Mode</span>
            </button>
            <?php if ($headerSignedIn): ?>
            <div class="profile-control">
                <button type="button" class="header-profile" aria-label="Open account menu" aria-expanded="false" aria-controls="profile-dropdown">
                    <?php if ($headerProfilePhoto): ?><img class="header-profile-photo" src="<?= $basePath . escapeHtml($headerProfilePhoto) ?>" alt="" aria-hidden="true"><?php else: ?><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M4.8 20c.7-3.5 3.1-5.3 7.2-5.3s6.5 1.8 7.2 5.3"/></svg><?php endif; ?>
                    <span class="mobile-action-label">My account</span>
                </button>
                <div id="profile-dropdown" class="profile-dropdown" hidden>
                    <a href="<?= $basePath ?>profile.php">My Profile</a>
                    <form method="post" action="<?= $basePath ?>backend/learning-action.php">
                        <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
                        <button type="submit" name="action" value="logout">Sign out</button>
                    </form>
                </div>
            </div>
            <?php else: ?>
                <a class="header-auth-link" href="<?= $basePath ?>login.php">Login</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<?php
if (!empty($_SESSION['learning_error'])) {
    echo '<p role="alert" class="learning-muted">' . escapeHtml($_SESSION['learning_error']) . '</p>';
    unset($_SESSION['learning_error']);
}
?>
