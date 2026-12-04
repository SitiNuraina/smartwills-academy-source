<?php
$materialsModules = [
    [
        'number' => '01',
        'title' => 'Practical Will Planning',
        'pdf' => 'assets/material/csps/M1_Practical_Will_Planning.pdf',
    ],
    [
        'number' => '02',
        'title' => 'Practical Trust Planning',
        'pdf' => 'assets/material/csps/M2_Practical_Trust_Planning.pdf',
    ],
    [
        'number' => '03',
        'title' => 'Wills in Action: Probate and LPA',
        'pdf' => 'assets/material/csps/M3_Wills_in_Action_Probate_and_LPA.pdf',
    ],
    [
        'number' => '04',
        'title' => 'Leveraging FinTech in Estate Planning',
        'pdf' => 'assets/material/csps/M4_Leveraging_FinTech_in_Estate_ Planning.pdf',
    ],
];
$isCspsMaterials = ($course['code'] ?? '') === 'CSPS';
?>

<style>
    .materials-hub {
        max-width: 920px;
        padding: 12px 0 36px;
        font-family: var(--font-family-base);
        color: var(--text-color-primary);
    }

    .materials-hub-header {
        margin-bottom: 24px;
        text-align: left;
    }

    .materials-hub-eyebrow {
        margin: 0 0 6px;
        font-family: var(--font-family-base);
        font-size: var(--font-size-small);
        font-weight: 600;
        letter-spacing: 0.04em;
        color: #dc2626;
    }

    .materials-hub-title {
        margin: 0 0 6px;
        font-family: var(--font-family-base);
        font-size: var(--font-size-page-title);
        font-weight: 700;
        line-height: var(--line-height-heading);
        letter-spacing: var(--letter-spacing-heading);
        color: var(--text-color-primary);
        text-align: left;
    }

    .materials-hub-subtitle {
        margin: 0;
        font-family: var(--font-family-base);
        font-size: var(--font-size-body);
        line-height: var(--line-height-body);
        color: var(--text-color-secondary);
    }

    .materials-stack {
        display: grid;
        gap: 14px;
    }

    .materials-module-block {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .materials-module-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 0;
    }

    .materials-module-heading {
        margin: 0;
        font-family: var(--font-family-base);
        font-size: var(--font-size-card-title);
        font-weight: 600;
        line-height: var(--line-height-heading);
        letter-spacing: var(--letter-spacing-heading);
        color: var(--text-color-primary);
    }

    .materials-view-button {
        display: inline-block;
        padding: 9px 15px;
        border: 0;
        border-radius: 9px;
        background: #b42332;
        color: #fff;
        text-decoration: none;
        font-family: var(--font-family-base);
        font-size: var(--font-size-secondary);
        font-weight: 600;
        line-height: 1.4;
    }

    .materials-view-button:hover { background: #941b28; }
    .materials-view-button:focus-visible { outline: 3px solid #f4a6ae; outline-offset: 2px; }

    @media (max-width: 640px) {
        .materials-module-block { padding: 14px; }
        .materials-module-head { align-items: flex-start; }
    }
</style>

<?php if ($isCspsMaterials): ?>
<section class="materials-hub" aria-labelledby="materials-title">
    <header class="materials-hub-header">
        <p class="materials-hub-eyebrow"><?= escapeHtml($course['code'] ?? 'Course') ?> Learning Hub</p>
        <h1 id="materials-title" class="materials-hub-title">Materials</h1>
        <p class="materials-hub-subtitle">Open the PDF material for each CSPS module.</p>
    </header>

    <div class="materials-stack">
        <?php foreach ($materialsModules as $courseModule): ?>
            <section class="materials-module-block">
                <div class="materials-module-head">
                    <h2 class="materials-module-heading">
                        <?= escapeHtml($courseModule['number']) ?> · <?= escapeHtml($courseModule['title']) ?>
                    </h2>
                    <a class="materials-view-button" href="<?= escapeHtml($courseModule['pdf']) ?>" target="_blank" rel="noopener noreferrer">View PDF</a>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</section>
<?php else: ?>
<section class="materials-hub" aria-labelledby="materials-title">
    <header class="materials-hub-header">
        <p class="materials-hub-eyebrow"><?= escapeHtml($course['code'] ?? 'Course') ?> Learning Hub</p>
        <h1 id="materials-title" class="materials-hub-title">Materials</h1>
        <p class="materials-hub-subtitle">PDF materials are not available for this course yet.</p>
    </header>
</section>
<?php endif; ?>
