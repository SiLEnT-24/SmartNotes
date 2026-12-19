<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) $err[] = 'Session expired.';
    elseif (($_POST['action'] ?? '') === 'profile') {
        $name = trim($_POST['full_name'] ?? '');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) $err[] = 'Name must be 3-100 characters.';
        elseif ($isAdmin) {
            db()->prepare('UPDATE users SET full_name=? WHERE id=?')->execute([$name, $user['id']]);
            flash('success', 'Profile updated.'); redirect('profile.php');
        } else {
            $dep = (int)($_POST['department_id'] ?? 0); $sem = (int)($_POST['semester_id'] ?? 0);
            $ok = db()->prepare('SELECT (SELECT COUNT(*) FROM departments WHERE id=?)+(SELECT COUNT(*) FROM semesters WHERE id=?)'); $ok->execute([$dep, $sem]);
            if ((int)$ok->fetchColumn() !== 2) $err[] = 'Select a valid department and semester.';
            else { db()->prepare('UPDATE users SET full_name=?, department_id=?, semester_id=? WHERE id=?')->execute([$name, $dep, $sem, $user['id']]); flash('success', 'Profile updated.'); redirect('profile.php'); }
        }
    } elseif (($_POST['action'] ?? '') === 'password') {
        $row = db()->prepare('SELECT password_hash FROM users WHERE id=?'); $row->execute([$user['id']]); $hash = $row->fetchColumn(); $new = $_POST['new_password'] ?? '';
        if (!password_verify($_POST['current_password'] ?? '', $hash)) $err[] = 'Current password is incorrect.';
        elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $err[] = 'New password needs 8+ characters with letters and numbers.';
        elseif ($new !== ($_POST['confirm_password'] ?? '')) $err[] = 'New passwords do not match.';
        else { db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]); session_regenerate_id(true); log_activity((int)$user['id'], 'password_change'); flash('success', 'Password changed.'); redirect('profile.php'); }
    }
}
$depts = $isAdmin ? [] : db()->query('SELECT id,name FROM departments ORDER BY name')->fetchAll();
$sems = $isAdmin ? [] : db()->query('SELECT id,name FROM semesters ORDER BY sort_order')->fetchAll();
$pageTitle = 'My Profile'; require $isAdmin ? 'includes/admin_header.php' : 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">My Profile</h3>
<?php if ($err): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($err as $x) echo '<li>'.e($x).'</li>'; ?></ul></div><?php endif; ?>
<div class="glass p-4 mb-4"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
 <div class="row g-3 mb-3"><div class="col-md-6"><label class="form-label">Full name</label><input class="form-control" name="full_name" required value="<?= e($user['full_name']) ?>"></div>
 <div class="col-md-6"><label class="form-label">Email (cannot be changed)</label><input class="form-control" disabled value="<?= e($user['email']) ?>"></div>
 <?php if (!$isAdmin): ?>
 <div class="col-md-4"><label class="form-label">Enrollment no.</label><input class="form-control" disabled value="<?= e($user['enrollment_no']) ?>"></div>
 <div class="col-md-4"><label class="form-label">Department</label><select class="form-select" name="department_id"><?php foreach ($depts as $d) echo '<option value="'.$d['id'].'"'.($d['id']==$user['department_id']?' selected':'').'>'.e($d['name']).'</option>'; ?></select></div>
 <div class="col-md-4"><label class="form-label">Semester</label><select class="form-select" name="semester_id"><?php foreach ($sems as $d) echo '<option value="'.$d['id'].'"'.($d['id']==$user['semester_id']?' selected':'').'>'.e($d['name']).'</option>'; ?></select></div></div>
 <?php else: ?>
 </div>
 <?php endif; ?>
 <button class="btn btn-grad">Save profile</button></form></div>
<div class="glass p-4"><h5>Change password</h5><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
 <div class="row g-3 mb-3"><div class="col-md-4"><input type="password" class="form-control" name="current_password" placeholder="Current password" required></div>
 <div class="col-md-4"><input type="password" class="form-control" name="new_password" placeholder="New password" required></div>
 <div class="col-md-4"><input type="password" class="form-control" name="confirm_password" placeholder="Confirm new password" required></div></div>
 <button class="btn btn-grad">Update password</button></form></div>
<?php require $user['role']==='admin' ? 'includes/admin_footer.php' : 'includes/dash_footer.php'; ?>
