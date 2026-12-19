<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) { flash('danger', 'Invalid request.'); redirect('favorites.php'); }
$id = (int)($_POST['note_id'] ?? 0);
$n = db()->prepare("SELECT id FROM notes WHERE id=? AND status='approved'"); $n->execute([$id]);
if ($n->fetch()) {
    $del = db()->prepare('DELETE FROM favorites WHERE user_id=? AND note_id=?'); $del->execute([$user['id'], $id]);
    if ($del->rowCount() === 0) { db()->prepare('INSERT IGNORE INTO favorites (user_id,note_id) VALUES (?,?)')->execute([$user['id'], $id]); flash('success', 'Added to favorites.'); }
    else flash('info', 'Removed from favorites.');
}
redirect(($_POST['from'] ?? '') === 'favorites' ? 'favorites.php' : 'note.php?id=' . $id);
