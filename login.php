<?php
require_once __DIR__ . '/config/auth.php';
if (is_logged_in()) redirect('dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) $error = 'Session expired. Please try again.';
    else $error = attempt_login($_POST['email'] ?? '', $_POST['password'] ?? '') ?? '';
    if (!$error) redirect('dashboard.php');
}
$pageTitle = 'Login';
require 'includes/header.php';
?>
<div class="auth-wrap"><div class="glass auth-card" style="max-width:440px">
  <h2 class="brand-grad mb-1">Welcome back</h2>
  <p class="text-muted-sn">Log in as a student or admin.</p>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Email</label>
      <input type="email" class="form-control" name="email" required autofocus value="<?= e($_POST['email'] ?? '') ?>"></div>
    <div class="mb-4"><label class="form-label">Password</label>
      <div class="input-group"><input type="password" id="pw" class="form-control" name="password" required>
        <button type="button" class="btn btn-outline-secondary" data-toggle-pass="#pw" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
      <div class="form-text"><a href="#" onclick="alert('Password reset by email needs SMTP setup (see README). For now, ask the admin to reset your password.');return false;">Forgot password?</a></div></div>
    <button type="submit" class="btn btn-grad w-100">Log In</button>
  </form>
  <p class="text-center mt-3 mb-0 text-muted-sn">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
</div></div>
<?php require 'includes/footer.php'; ?>
