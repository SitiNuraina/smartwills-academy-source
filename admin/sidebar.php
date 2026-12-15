<?php
$adminNav = [
    'dashboard' => ['index.php', 'Dashboard', 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
    'courses' => ['course-management.php', 'Course Management', 'M12 6c-2-2-6-2-9-1v14c3-1 7-1 9 1c2-2 6-2 9-1V5c-3-1-7-1-9 1z M12 6v14'],
    'workshops' => ['workshops.php', 'Workshop Management', 'M5 5h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z M7 3v4 M17 3v4 M3 10h18 M8 15h3 M14 15h2'],
    'assessments' => ['assessments.php', 'Assessment Management', 'M9 5H6a2 2 0 0 0-2 2v13a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V7a2 2 0 0 0-2-2h-3 M9 3h6v4H9z M8 14l2 2 5-5'],
];
?>
<aside class="admin-sidebar">
    <a class="brand" href="index.php"><img src="../assets/image/academy-logo.png" alt=""><span><strong>SMARTWILLS RT ACADEMY</strong><small>Admin Panel</small></span></a>
    <nav aria-label="Admin navigation">
        <?php foreach ($adminNav as $section => [$path, $label, $iconPath]): ?>
            <a class="nav-link<?= $section === $adminSection ? ' active' : '' ?>" href="<?= $path ?>"<?= $section === $adminSection ? ' aria-current="page"' : '' ?>>
                <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="<?= $iconPath ?>"/></svg>
                <span><?= $label ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php if ($adminUser): ?>
        <div class="sidebar-bottom">
            <form method="post" action="../login.php">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <button class="logout-button" type="submit" name="action" value="logout">
                    <svg class="admin-nav-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M10 4H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h5 M10 12h11 M17 8l4 4-4 4"/></svg>
                    Logout
                </button>
            </form>
        </div>
    <?php endif; ?>
</aside>
