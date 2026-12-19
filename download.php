<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$type = ($_GET['type'] ?? 'note') === 'paper' ? 'paper' : 'note';
$r = load_resource($type, (int)($_GET['id'] ?? 0));
if (!$r || !can_access_resource($r)) { http_response_code(404); exit('Not found.'); }
$col = $type === 'paper' ? 'paper_id' : 'note_id'; $tbl = $type === 'paper' ? 'previous_year_papers' : 'notes';
db()->prepare("INSERT INTO downloads (user_id, $col) VALUES (?,?)")->execute([$user['id'], $r['id']]);
db()->prepare("UPDATE $tbl SET download_count = download_count + 1 WHERE id = ?")->execute([$r['id']]);
serve_download($r);
