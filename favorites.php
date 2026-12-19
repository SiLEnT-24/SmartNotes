<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$q = trim($_GET['q'] ?? ''); $args = [$user['id']]; $w = '';
if ($q !== '') { $w = ' AND (n.title LIKE ? OR n.topic LIKE ? OR n.subject_code LIKE ? OR n.scheme_name LIKE ? OR n.admission_batch LIKE ? OR s.name LIKE ?)'; $l = '%' . str_replace(['%','_'], ['\%','\_'], $q) . '%'; array_push($args, $l, $l, $l, $l, $l, $l); }
$st = db()->prepare(NOTE_BASE . " JOIN favorites f ON f.note_id=n.id WHERE f.user_id=? AND n.status='approved'$w ORDER BY f.created_at DESC"); $st->execute($args); $rows = $st->fetchAll();
$pageTitle = 'Favorites'; require 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">My Favorites</h3>
<form class="glass p-3 mb-3 d-flex gap-2" method="get"><input class="form-control" name="q" placeholder="Search your saved notes..." value="<?= e($q) ?>"><button class="btn btn-grad">Search</button></form>
<div class="row g-3"><?php foreach ($rows as $n) {
  echo note_card($n);
}
if (!$rows) echo empty_state('bi-heart', $q ? 'No saved notes match your search.' : 'No favorites yet. Open a note and tap "Add to favorites".'); ?></div>
<?php if ($rows): ?><p class="small text-muted-sn mt-3">To remove a favorite, open the note's Details page and choose "Remove favorite".</p><?php endif; ?>
<?php require 'includes/dash_footer.php'; ?>
