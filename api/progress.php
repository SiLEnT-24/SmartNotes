<?php
require_once __DIR__ . '/../includes/functions.php';
$u = current_user();
if ($u && $_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    db()->prepare('UPDATE recently_viewed SET last_page=? WHERE user_id=? AND note_id=?')->execute([max(1, min(9999, (int)$_POST['page'])), $u['id'], (int)$_POST['note_id']]);
}
http_response_code(204);
