<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? ''); $msg = trim($_POST['message'] ?? ''); $email = strtolower(trim($_POST['email'] ?? ''));
    if (!verify_csrf()) flash('danger', 'Session expired.');
    elseif ($title === '' || mb_strlen($title) > 150 || $msg === '' || mb_strlen($msg) > 500) flash('danger', 'Title (max 150) and message (max 500) are required.');
    elseif ($email !== '') {
        $u = db()->prepare("SELECT id FROM users WHERE email=? AND role='student'"); $u->execute([$email]); $uid = $u->fetchColumn();
        if ($uid) { notify((int)$uid, $title, $msg); log_activity((int)$admin['id'], 'notify_user', "user #$uid"); flash('success', 'Message sent.'); } else flash('danger', 'No student with that email.');
    } else { notify(null, $title, $msg); log_activity((int)$admin['id'], 'announcement', $title); flash('success', 'Announcement sent to all students.'); }
    redirect('admin/notifications.php');
}
$rows = db()->query('SELECT n.*, u.full_name FROM notifications n LEFT JOIN users u ON u.id=n.user_id ORDER BY n.id DESC LIMIT 20')->fetchAll();
$pageTitle = 'Send Notifications'; require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="brand-grad mb-3">Notifications &amp; Announcements</h3>
<div class="glass p-4 mb-4"><form method="post"><?= csrf_field() ?>
<div class="mb-3"><input class="form-control" name="title" placeholder="Title" required maxlength="150"></div>
<div class="mb-3"><textarea class="form-control" name="message" rows="3" placeholder="Message" required maxlength="500"></textarea></div>
<div class="mb-3"><input class="form-control" type="email" name="email" placeholder="Student email (leave empty to announce to everyone)"></div>
<button class="btn btn-grad"><i class="bi bi-send"></i> Send</button></form></div>
<div class="glass p-3"><h5>Recently sent / generated</h5><table class="table table-sm mb-0"><tbody><?php foreach ($rows as $r) echo '<tr><td>'.e($r['title']).'</td><td class="small text-muted-sn">'.e($r['full_name'] ?? 'Everyone').'</td><td class="small text-muted-sn">'.e($r['created_at']).'</td></tr>'; ?></tbody></table></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
