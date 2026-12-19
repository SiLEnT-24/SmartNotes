<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) flash('danger', 'Session expired.');
    else {
        $id = (int)($_POST['id'] ?? 0); $s = db()->prepare("SELECT * FROM users WHERE id=? AND role='student'"); $s->execute([$id]); $st = $s->fetch();
        if ($st && ($_POST['action'] ?? '') === 'toggle') {
            db()->prepare('UPDATE users SET is_active = 1 - is_active WHERE id=?')->execute([$id]);
            log_activity((int)$admin['id'], $st['is_active'] ? 'student_deactivate' : 'student_activate', "user #$id"); flash('success', 'Account status changed.');
        } elseif ($st && ($_POST['action'] ?? '') === 'reset') {
            $tmp = bin2hex(random_bytes(4)) . 'A1';
            db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($tmp, PASSWORD_DEFAULT), $id]);
            db()->prepare('DELETE FROM login_attempts WHERE email=?')->execute([$st['email']]);
            log_activity((int)$admin['id'], 'student_password_reset', "user #$id");
            flash('info', "Temporary password for {$st['email']}: $tmp  (share it privately; ask the student to change it).");
        }
    }
    redirect('admin/students.php');
}
$q = trim($_GET['q'] ?? ''); $w = "u.role='student'"; $a = [];
if ($q !== '') { $w .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.enrollment_no LIKE ?)'; $l = '%' . str_replace(['%','_'], ['\%','\_'], $q) . '%'; $a = [$l, $l, $l]; }
$st = db()->prepare("SELECT u.*, d.name dept, s.name sem, (SELECT COUNT(*) FROM notes n WHERE n.user_id=u.id) uploads FROM users u LEFT JOIN departments d ON d.id=u.department_id LEFT JOIN semesters s ON s.id=u.semester_id WHERE $w ORDER BY u.id DESC LIMIT 100");
$st->execute($a); $rows = $st->fetchAll();
$pageTitle = 'Manage Students'; require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="brand-grad mb-3">Manage Students</h3>
<form class="glass p-3 mb-3 d-flex gap-2" method="get"><input class="form-control" name="q" placeholder="Search name, email or enrollment..." value="<?= e($q) ?>"><button class="btn btn-grad">Search</button></form>
<div class="glass p-3 table-responsive"><?php if (!$rows): ?><p class="text-center text-muted-sn mb-0">No students found.</p><?php else: ?>
<table class="table align-middle mb-0"><thead><tr><th>Student</th><th>Dept / Sem</th><th>Uploads</th><th>Points</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?><div class="small text-muted-sn"><?= e($r['email']) ?> · <?= e($r['enrollment_no']) ?></div></td>
<td><?= e($r['dept'] ?? '-') ?> / <?= e($r['sem'] ?? '-') ?></td><td><?= (int)$r['uploads'] ?></td><td><?= (int)$r['points'] ?></td>
<td><?= $r['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Deactivated</span>' ?></td>
<td class="text-nowrap"><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
<button name="action" value="toggle" class="btn btn-sm btn-outline-light" onclick="return confirm('Change this account status?')"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button>
<button name="action" value="reset" class="btn btn-sm btn-outline-warning" onclick="return confirm('Generate a new temporary password?')">Reset password</button></form></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
