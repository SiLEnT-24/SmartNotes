<?php
// Inline PDF/image delivery (approved files are public; pending only owner/admin)
require_once __DIR__ . '/includes/functions.php';
$type = ($_GET['type'] ?? 'note') === 'paper' ? 'paper' : 'note';
$r = load_resource($type, (int)($_GET['id'] ?? 0));
if (!$r || !can_access_resource($r)) { http_response_code(404); exit('Not found.'); }
serve_inline_resource($r);
