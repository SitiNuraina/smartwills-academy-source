<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/course-admin-support.php';

$localDemoAccess = courseAdminLocalDemoAccessEnabled();
$adminUser = $localDemoAccess ? currentUser() : requireRole('admin');
$adminSection = 'users';
$db = database();
$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$sql = "SELECT id,name,email,region,active,created_at FROM users WHERE role='student'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ?)';
    $params = ['%' . $search . '%', '%' . $search . '%'];
}
$sql .= ' ORDER BY created_at DESC,id DESC';
$query = $db->prepare($sql);
$query->execute($params);
$students = $query->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Management | SmartWills Academy Admin</title>
    <link rel="stylesheet" href="../assets/css/admin-course-management.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-course-management.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin-sidebar.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-sidebar.css') ?>">
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="admin-main">
    <header class="topbar"><span>SMARTWILLS RT ACADEMY &nbsp; ADMIN<?= $localDemoAccess ? ' · LOCAL DEMO' : '' ?></span><span><?= courseAdminEscape($adminUser['name'] ?? 'Demo Admin') ?> · Admin</span></header>
    <section class="page-content">
        <div class="page-heading">
            <div><h1>User Management</h1><p>View and search student accounts.</p></div>
            <form class="search-form" method="get" role="search">
                <label class="sr-only" for="student-search">Search students</label>
                <input id="student-search" type="search" name="search" placeholder="Search students" value="<?= courseAdminEscape($search) ?>">
                <button aria-label="Search students" type="submit">⌕</button>
            </form>
        </div>
        <?php if ($localDemoAccess): ?><p class="message demo-warning" role="note">Local demo access is active.</p><?php endif; ?>
        <div class="course-list-header"><div><h2>Students <span><?= count($students) ?></span></h2><p>Only accounts with the student role are shown.</p></div></div>
        <div class="student-table-wrap">
            <table class="student-table">
                <thead><tr><th scope="col">Student</th><th scope="col">Region</th><th scope="col">Account status</th><th scope="col">Joined</th></tr></thead>
                <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <th scope="row"><strong><?= courseAdminEscape($student['name']) ?></strong><small><?= courseAdminEscape($student['email']) ?></small></th>
                        <td><?= courseAdminEscape($student['region'] ?: '—') ?></td>
                        <td><span class="student-status<?= (int) $student['active'] ? ' active' : '' ?>"><?= (int) $student['active'] ? 'Active' : 'Inactive' ?></span></td>
                        <td><?= courseAdminEscape(date('j M Y', strtotime((string) $student['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$students): ?><tr><td class="student-empty" colspan="4"><?= $search === '' ? 'No students found.' : 'No students match your search.' ?></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
