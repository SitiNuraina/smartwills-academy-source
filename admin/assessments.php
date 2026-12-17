<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/course-admin-support.php';

$localDemoAccess = courseAdminLocalDemoAccessEnabled();
$adminUser = $localDemoAccess ? currentUser() : requireRole('admin');
$adminSection = 'courses';
$db = database();
$courses = $db->query("SELECT id, code, title, pass_rate FROM courses ORDER BY (code = 'CSPS') DESC, position, id")->fetchAll(PDO::FETCH_UNIQUE);
$courseId = courseAdminId($_POST['course_id'] ?? $_GET['course_id'] ?? 0);
if (!isset($courses[$courseId])) $courseId = (int) array_key_first($courses);
$course = $courses[$courseId] ?? null;
$isCsps = ($course['code'] ?? '') === 'CSPS';
$baseUrl = 'assessments.php?course_id=' . $courseId;
$error = '';
$action = $_POST['action'] ?? '';
$questionId = courseAdminId($_POST['question_id'] ?? $_GET['edit'] ?? 0);
$showForm = isset($_GET['add']) || $questionId > 0 || $action === 'save';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!validCsrf()) {
            http_response_code(403);
            throw new RuntimeException('Your session expired. Reload the page and try again.');
        }
        if (!$course || $courseId !== courseAdminId($_POST['course_id'] ?? 0)) {
            throw new RuntimeException('Select a valid course.');
        }
        if (!in_array($action, ['save', 'deactivate', 'delete'], true)) {
            throw new RuntimeException('Choose a valid question action.');
        }

        $db->beginTransaction();
        $lock = $db->prepare('SELECT id FROM courses WHERE id = ? FOR UPDATE');
        $lock->execute([$courseId]);
        if (!$lock->fetchColumn()) throw new RuntimeException('Course no longer exists.');

        $previous = null;
        if ($questionId || in_array($action, ['deactivate', 'delete'], true)) {
            $lookup = $db->prepare('SELECT position, active FROM assessment_questions WHERE id = ? AND course_id = ? FOR UPDATE');
            $lookup->execute([$questionId, $courseId]);
            $previous = $lookup->fetch();
            if (!$previous) throw new RuntimeException('Question no longer exists.');
        }

        $deactivate = $db->prepare('UPDATE assessment_questions SET active = 0 WHERE id = ? AND course_id = ?');
        if ($action === 'deactivate') {
            if ($isCsps) throw new RuntimeException('Edit the question to replace it while preserving the 60-question CSPS pool.');
            $deactivate->execute([$questionId, $courseId]);
            $redirect = '&saved=inactive';
        } elseif ($action === 'delete') {
            if ((bool) $previous['active']) throw new RuntimeException('Deactivate an active question before deleting it.');
            $attempts = $db->prepare('SELECT a.result FROM assessment_attempts a JOIN enrollments e ON e.id = a.enrollment_id WHERE e.course_id = ? FOR UPDATE');
            $attempts->execute([$courseId]);
            while ($attempt = $attempts->fetch()) {
                $result = json_decode((string) $attempt['result'], true);
                $attemptQuestionIds = is_array($result) ? ($result['question_ids'] ?? null) : null;
                if (!is_array($attemptQuestionIds) || !array_is_list($attemptQuestionIds)) {
                    throw new RuntimeException('This course has assessment attempts without saved question IDs, so this question cannot be safely deleted. Keep it inactive to preserve learner records.');
                }
                if (in_array($questionId, array_map('intval', $attemptQuestionIds), true)) {
                    throw new RuntimeException('This question is included in learner assessment attempts and cannot be deleted. Keep it inactive to preserve those records.');
                }
            }
            $delete = $db->prepare('DELETE FROM assessment_questions WHERE id = ? AND course_id = ? AND active = 0');
            $delete->execute([$questionId, $courseId]);
            if ($delete->rowCount() !== 1) throw new RuntimeException('Question could not be deleted.');
            $redirect = '&saved=deleted';
        } else {
            $question = courseAdminField('question', 3000, 'Question');
            $optionCount = ($_POST['type'] ?? '') === 'tf' ? 2 : 4;
            $options = [];
            foreach (range(1, $optionCount) as $option) $options[] = courseAdminField('option_' . $option, 1000, 'Option ' . $option);
            $answer = filter_var($_POST['answer'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $optionCount - 1]]);
            if ($answer === false || count(array_unique($options)) !== $optionCount) {
                throw new RuntimeException('Enter distinct options and select the correct answer.');
            }
            $explanation = courseAdminField('explanation', 3000, 'Explanation', false);
            $position = $previous['position'] ?? null;
            if ($position === null) {
                $next = $db->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM assessment_questions WHERE course_id = ?');
                $next->execute([$courseId]);
                $position = $next->fetchColumn();
            }
            // Keep previous IDs and answers for existing attempts.
            $active = $previous ? (bool) $previous['active'] : !$isCsps;
            if ($previous) $deactivate->execute([$questionId, $courseId]);
            $insert = $db->prepare('INSERT INTO assessment_questions (course_id, question, options, correct_option, explanation, position, active) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([$courseId, $question, json_encode($options, JSON_THROW_ON_ERROR), $answer, $explanation ?: null, $position, (int) $active]);
            $redirect = $active ? '&saved=question' : '&saved=draft&state=inactive';
        }
        $db->commit();
        header('Location: ' . $baseUrl . $redirect, true, 303);
        exit;
    } catch (RuntimeException | JsonException $exception) {
        if ($db->inTransaction()) $db->rollBack();
        $error = $exception instanceof PDOException ? 'Could not save the question.' : $exception->getMessage();
        $showForm = $action === 'save';
    }
}

$query = $db->prepare('SELECT id, question, options, correct_option, explanation, active FROM assessment_questions WHERE course_id = ? ORDER BY position, id');
$query->execute([$courseId]);
$questions = $query->fetchAll(PDO::FETCH_UNIQUE);
$activeCount = 0;
$inactiveCount = 0;
foreach ($questions as &$item) {
    $item['options'] = json_decode($item['options'], true) ?: [];
    $item['type'] = count($item['options']) === 2 ? 'tf' : 'mc';
    $activeCount += (int) $item['active'];
    $inactiveCount += (int) !(bool) $item['active'];
}
unset($item);
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
$state = ($_GET['state'] ?? '') === 'inactive' ? 'inactive' : 'active';
$visible = array_filter($questions, static fn(array $item): bool =>
    (bool) $item['active'] === ($state === 'active')
    && ($type === '' || $item['type'] === $type)
    && ($search === '' || mb_stripos($item['question'], $search) !== false)
);
$editing = $questions[$questionId] ?? null;
if ($showForm && $questionId && !$editing && $error === '') {
    $error = 'Question not found.';
    $showForm = false;
}
$formType = ($_POST['type'] ?? $editing['type'] ?? '') === 'tf' ? 'tf' : 'mc';
$formAnswer = (string) ($_POST['answer'] ?? $editing['correct_option'] ?? '');
$notice = match ($_GET['saved'] ?? '') {
    'question' => 'Question saved.',
    'draft' => 'Question saved as inactive.',
    'inactive' => 'Question deactivated.',
    'deleted' => 'Inactive question deleted.',
    default => '',
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Assessment Management | SmartWills Academy Admin</title>
    <link rel="stylesheet" href="../assets/css/admin-course-management.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-course-management.css') ?>">
    <script src="../assets/js/admin-assessments.js" defer></script>
    <link rel="stylesheet" href="../assets/css/admin-sidebar.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-sidebar.css') ?>">
</head>
<body class="dashboard-page assessment-admin">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="admin-main">
    <header class="topbar"><span>SMARTWILLS RT ACADEMY / ADMIN</span><strong><?= escape($adminUser['name'] ?? 'Demo Admin') ?> · Admin</strong></header>
    <div class="page-content dashboard-content assessment-page">
        <div class="page-heading">
            <div><h1>Assessment Management</h1><p>Manage question banks, answer options and correct answers.</p></div>
            <?php if ($course): ?><a class="button primary assessment-add" href="<?= escape($baseUrl) ?>&amp;add=1#add-question">+ Add Question</a><?php endif; ?>
        </div>
        <?php if ($course): ?><a class="back-link" href="course-editor.php?course_id=<?= $courseId ?>">← Back to course</a><?php endif; ?>
        <?php if ($error !== ''): ?><p class="message error" role="alert"><?= escape($error) ?></p><?php endif; ?>
        <?php if ($notice !== ''): ?><p class="message success" role="status"><?= escape($notice) ?></p><?php endif; ?>
        <?php if ($activeCount === 0 && $inactiveCount > 0): ?><p class="message" role="status">No active assessment questions. <?= number_format($inactiveCount) ?> inactive question<?= $inactiveCount === 1 ? ' is' : 's are' ?> hidden by the current Status filter. Inactive questions also prevent course deletion; select “Inactive” in the filter below to view them.</p><?php endif; ?>
        <?php if ($course): ?>
            <section class="assessment-summary">
                <div><h2><?= escape($course['code']) ?> Assessment</h2><p>Course: <?= escape($course['title']) ?></p></div>
                <div class="assessment-summary-count"><strong><?= number_format($activeCount) ?></strong><span>Active questions</span><p>Passing score: <?= (int) $course['pass_rate'] ?>%<?= $isCsps ? ' · 50 questions per attempt' : '' ?></p></div>
                <span class="assessment-status<?= $activeCount ? ' is-active' : '' ?>"><?= $activeCount ? 'Active' : 'Inactive' ?></span>
            </section>

            <?php if ($showForm): ?>
                <section class="panel" id="add-question">
                    <div class="dashboard-panel-heading"><h2><?= $editing ? 'Edit Question' : 'Add Question' ?></h2><a href="<?= escape($baseUrl) ?>">Close</a></div>
                    <?php if ($isCsps && !$editing): ?><p>New CSPS questions are saved as drafts to preserve the 60-question pool.</p><?php endif; ?>
                    <form class="form-grid" method="post" data-assessment-form>
                        <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="course_id" value="<?= $courseId ?>">
                        <input type="hidden" name="question_id" value="<?= $questionId ?>">
                        <label class="wide">Question <textarea name="question" rows="3" maxlength="3000" required><?= escape(is_string($_POST['question'] ?? null) ? $_POST['question'] : ($editing['question'] ?? '')) ?></textarea></label>
                        <label>Question type <select name="type" data-question-type><option value="mc">Multiple Choice</option><option value="tf"<?= $formType === 'tf' ? ' selected' : '' ?>>True / False</option></select></label>
                        <label>Correct option <select name="answer" required><option value="">Choose an option</option><?php foreach (range(1, 4) as $option): ?><option value="<?= $option - 1 ?>"<?= $formAnswer === (string) ($option - 1) ? ' selected' : '' ?>>Option <?= $option ?></option><?php endforeach; ?></select></label>
                        <?php foreach (range(1, 4) as $option): ?>
                            <?php $optionValue = $_POST['option_' . $option] ?? $editing['options'][$option - 1] ?? ''; ?>
                            <label<?= $option > 2 ? ' data-extra-option' : '' ?>>Option <?= $option ?> <input name="option_<?= $option ?>" maxlength="1000" value="<?= escape(is_string($optionValue) ? $optionValue : '') ?>"<?= $option <= 2 ? ' required' : '' ?>></label>
                        <?php endforeach; ?>
                        <label class="wide">Explanation <textarea name="explanation" maxlength="3000" rows="2"><?= escape(is_string($_POST['explanation'] ?? null) ? $_POST['explanation'] : ($editing['explanation'] ?? '')) ?></textarea></label>
                        <div><button class="button primary" type="submit"><?= $isCsps && !$editing ? 'Save draft' : 'Save question' ?></button></div>
                    </form>
                </section>
            <?php endif; ?>

            <section class="assessment-bank" aria-labelledby="question-bank-heading">
                <h2 id="question-bank-heading">Question Bank</h2>
                <form class="assessment-filters" method="get">
                    <label>Search questions <input type="search" name="search" placeholder="Search by question text…" value="<?= escape($search) ?>"></label>
                    <label>Question type <select name="type"><option value="">All question types</option><option value="mc"<?= $type === 'mc' ? ' selected' : '' ?>>Multiple Choice</option><option value="tf"<?= $type === 'tf' ? ' selected' : '' ?>>True / False</option></select></label>
                    <label>Status <select name="state"><option value="active">Active</option><option value="inactive"<?= $state === 'inactive' ? ' selected' : '' ?>>Inactive</option></select></label>
                    <label>Course <select name="course_id"><?php foreach ($courses as $id => $entry): ?><option value="<?= (int) $id ?>"<?= (int) $id === $courseId ? ' selected' : '' ?>><?= escape($entry['code']) ?></option><?php endforeach; ?></select></label>
                    <button class="button" type="submit">Filter</button>
                </form>
                <div class="assessment-table-wrap">
                    <table class="assessment-table">
                        <thead><tr><th scope="col">Question</th><th scope="col">Type</th><th scope="col">Options</th><th scope="col">Actions</th></tr></thead>
                        <tbody>
                        <?php $number = 0; foreach ($visible as $id => $item): ?>
                            <tr>
                                <th scope="row"><span>Q<?= ++$number ?></span><?= escape($item['question']) ?></th>
                                <td><?= $item['type'] === 'tf' ? 'True / False' : 'Multiple Choice' ?> · 1 mark</td>
                                <td><?= count($item['options']) ?> options</td>
                                <td><div class="assessment-row-actions">
                                    <a class="button" href="<?= escape($baseUrl) ?>&amp;edit=<?= (int) $id ?>#add-question">Edit</a>
                                    <?php if ($item['active'] && !$isCsps): ?>
                                        <form method="post" data-deactivate-question>
                                            <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                            <input type="hidden" name="question_id" value="<?= (int) $id ?>">
                                            <button class="assessment-deactivate" type="submit">Deactivate</button>
                                        </form>
                                    <?php elseif (!$item['active']): ?>
                                        <form method="post" data-delete-question>
                                            <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="course_id" value="<?= $courseId ?>">
                                            <input type="hidden" name="question_id" value="<?= (int) $id ?>">
                                            <button class="assessment-delete" type="submit">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </div></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$visible): ?><tr><td colspan="4">No questions match these filters.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="assessment-tip"><?= $isCsps ? 'Edit a CSPS question to replace it and keep the 60-question pool intact.' : 'Deactivate outdated questions to preserve historical student assessment attempts.' ?></p>
            </section>
        <?php else: ?><p class="empty-state">Add a course before adding questions.</p><?php endif; ?>
    </div>
</main>
</body>
</html>
