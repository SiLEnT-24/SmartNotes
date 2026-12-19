<?php
// One-time admin creator. Works only while NO admin exists. DELETE this file afterwards.
require_once __DIR__ . '/../includes/functions.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) exit('Local access only.');
if (db()->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn() > 0) exit('An admin already exists. Delete this file.');

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $pw = $_POST['password'] ?? '';
    if (!verify_csrf()) {
        $msg = 'Session expired. Reload the page and try again.';
    } elseif (strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
        $msg = 'Enter a name, a valid email and a password of 8+ characters.';
    } else {
        $existing = db()->prepare('SELECT 1 FROM users WHERE email=?');
        $existing->execute([$email]);
        if ($existing->fetchColumn()) {
            $msg = 'That email is already registered. Use a different admin email.';
        } else {
            $enrollment = 'ADMIN-' . strtoupper(bin2hex(random_bytes(6)));
            try {
                db()->prepare("INSERT INTO users (full_name,email,enrollment_no,password_hash,role) VALUES (?,?,?,?, 'admin')")
                    ->execute([$name, $email, $enrollment, password_hash($pw, PASSWORD_DEFAULT)]);
                exit('Admin created. <b>Now delete tools/create_admin.php</b>, then <a href="../login.php">log in</a>.');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $msg = 'That email is already registered. Use a different admin email.';
                } else {
                    error_log('Initial admin creation failed: ' . $e->getMessage());
                    $msg = 'Admin could not be created. Check the server log and try again.';
                }
            }
        }
    }
}
?><!DOCTYPE html><html><head><meta charset="utf-8"><title>Create Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="container py-5" style="max-width:460px"><h3>Create first admin</h3>
<?php if ($msg) echo '<div class="alert alert-danger">'.e($msg).'</div>'; ?>
<form method="post" class="vstack gap-3">
<?= csrf_field() ?>
<input class="form-control" name="name" placeholder="Full name" required>
<input class="form-control" type="email" name="email" placeholder="Email" required>
<input class="form-control" type="password" name="password" placeholder="Password (8+ chars)" required>
<button class="btn btn-primary">Create Admin</button></form></body></html>
