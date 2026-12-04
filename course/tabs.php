<nav class="body-course-tabs" aria-label="Learning navigation">
    <a href="<?= $basePath ?>home.php" <?= ($activeNav ?? 'courses') === 'courses' ? 'aria-current="page"' : '' ?>>Courses</a>
    <a href="<?= $basePath ?>my-learning.php" <?= ($activeNav ?? 'courses') === 'learning' ? 'aria-current="page"' : '' ?>>My Learning</a>
    <a href="<?= $basePath ?>my-certificate.php" <?= ($activeNav ?? 'courses') === 'certificate' ? 'aria-current="page"' : '' ?>>My Certificate</a>
</nav>
