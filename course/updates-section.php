<?php require __DIR__ . '/updates.php'; ?>
<section class="academy-updates<?= !$academyAnnouncements && !$academyEvents ? ' is-empty' : '' ?>" aria-label="Academy news and events">
    <?php if (!$academyAnnouncements && !$academyEvents): ?>
        <div class="academy-updates-empty">
            <strong>Academy updates</strong>
            <p>No new announcements or upcoming events.</p>
        </div>
    <?php else: ?>
        <?php foreach (['Announcements & Updates' => $academyAnnouncements, 'Upcoming Events & Training' => $academyEvents] as $heading => $items): ?>
            <?php if (!$items) continue; ?>
            <article class="academy-update-card">
                <h2><?= escapeHtml($heading) ?></h2>
                <?php foreach ($items as $item): ?>
                    <div class="academy-update-entry">
                        <h3><?= escapeHtml($item['title']) ?></h3>
                        <p><?= escapeHtml($item['description']) ?></p>
                    </div>
                <?php endforeach; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
