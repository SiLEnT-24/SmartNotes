<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}
$user = require_login();
$id = (int)($_POST['note_id'] ?? 0); $reasons = ['Copyright violation', 'Wrong subject or content', 'Inappropriate content', 'Poor quality / unreadable', 'Other'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf() && in_array($_POST['reason'] ?? '', $reasons, true)) {
    $n = db()->prepare("SELECT id,user_id FROM notes WHERE id=? AND status='approved'"); $n->execute([$id]); $note = $n->fetch();
    if ($note && (int)$note['user_id'] !== (int)$user['id']) {
        $r = db()->prepare('INSERT IGNORE INTO reports (reporter_id,note_id,reason,details) VALUES (?,?,?,?)');
        $r->execute([$user['id'], $id, $_POST['reason'], mb_substr(trim($_POST['details'] ?? ''), 0, 500)]);
        flash($r->rowCount() ? 'success' : 'info', $r->rowCount() ? 'Thanks! An admin will review your report.' : 'You have already reported this note.');
    } else flash('warning', 'You cannot report this note.');
} else flash('danger', 'Invalid report.');
redirect('note.php?id=' . $id);
