<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    db()->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$user['id']]); flash('success', 'All notifications marked as read.'); redirect('notifications.php');
}
$st = db()->prepare('SELECT * FROM notifications WHERE user_id=? OR user_id IS NULL ORDER BY created_at DESC LIMIT 50'); $st->execute([$user['id']]); $rows = $st->fetchAll();
$pageTitle = 'Notifications'; require 'includes/dash_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="brand-grad mb-0">Notifications</h3>
<form method="post"><?= csrf_field() ?><button class="btn btn-outline-light btn-sm">Mark all as read</button></form></div>
<?php if (!$rows) echo '<div class="glass p-5 text-center text-muted-sn"><i class="bi bi-bell fs-1 d-block"></i>You are all caught up.</div>'; ?>
<?php foreach ($rows as $n): $new = $n['user_id'] !== null && !$n['is_read']; ?>
<div class="glass p-3 mb-2 <?= $new ? 'border-info' : '' ?>"><div class="d-flex justify-content-between"><strong><?= $n['user_id']===null ? '📢 ' : '' ?><?= e($n['title']) ?></strong>
<small class="text-muted-sn"><?= e(date('d M Y, H:i', strtotime($n['created_at']))) ?><?= $new ? ' <span class="badge bg-info text-dark">New</span>' : '' ?></small></div><div class="small"><?= e($n['message']) ?></div></div>
<?php endforeach; ?>
<?php require 'includes/dash_footer.php'; ?>
