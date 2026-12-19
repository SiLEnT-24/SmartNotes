<?php
require_once __DIR__ . '/config/auth.php';
if (is_logged_in()) redirect('dashboard.php');

$errors = []; $old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!verify_csrf()) { $errors[] = 'Session expired. Please try again.'; }
    else {
        $errors = validate_registration($_POST);
        if (!$errors) {
            $id = register_student($_POST);
            log_activity($id, 'register', 'student');
            flash('success', 'Account created! Please log in.');
            redirect('login.php');
        }
    }
}
$depts = db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
$sems  = db()->query('SELECT id, name FROM semesters ORDER BY sort_order')->fetchAll();
$pageTitle = 'Register';
require 'includes/header.php';
?>
<div class="auth-wrap"><div class="glass auth-card">
  <h2 class="brand-grad mb-1">Create your account</h2>
  <p class="text-muted-sn">Join SmartNotes and start sharing knowledge.</p>
  <?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>'.e($er).'</li>'; ?></ul></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Full name</label>
      <input class="form-control" name="full_name" required maxlength="100" value="<?= e($old['full_name'] ?? '') ?>"></div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label class="form-label">Email</label>
        <input type="email" class="form-control" name="email" required value="<?= e($old['email'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Enrollment number</label>
        <input class="form-control" name="enrollment_no" required value="<?= e($old['enrollment_no'] ?? '') ?>"></div>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label class="form-label">Department</label>
        <select class="form-select" name="department_id" required><option value="">Select...</option>
        <?php foreach ($depts as $d): ?><option value="<?= $d['id'] ?>" <?= ($old['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
      <div class="col-md-6"><label class="form-label">Semester</label>
        <select class="form-select" name="semester_id" required><option value="">Select...</option>
        <?php foreach ($sems as $s): ?><option value="<?= $s['id'] ?>" <?= ($old['semester_id'] ?? '') == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="row g-3 mb-4">
      <div class="col-md-6"><label class="form-label">Password</label>
        <input type="password" class="form-control" name="password" required minlength="8"><div class="form-text text-muted-sn">8+ characters, letters and numbers</div></div>
      <div class="col-md-6"><label class="form-label">Confirm password</label>
        <input type="password" class="form-control" name="confirm_password" required></div>
    </div>
    <button type="submit" class="btn btn-grad w-100">Create Account</button>
  </form>
  <p class="text-center mt-3 mb-0 text-muted-sn">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
</div></div>
<?php require 'includes/footer.php'; ?>
