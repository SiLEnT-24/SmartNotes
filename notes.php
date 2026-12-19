<?php
require_once __DIR__ . '/includes/functions.php';
$q = trim($_GET['q'] ?? ''); $subject = (int)($_GET['subject'] ?? 0); $sem = (int)($_GET['semester'] ?? 0);
$dept = (int)($_GET['department'] ?? 0); $sort = $_GET['sort'] ?? 'latest'; $page = max(1, (int)($_GET['page'] ?? 1));
$where = ["n.status='approved'"]; $args = [];
if ($q !== '') {
    $where[] = "(n.title LIKE ? OR n.description LIKE ? OR n.topic LIKE ? OR n.subject_code LIKE ? OR n.scheme_name LIKE ? OR n.admission_batch LIKE ? OR s.name LIKE ? OR EXISTS (SELECT 1 FROM note_tags nt JOIN tags t ON t.id=nt.tag_id WHERE nt.note_id=n.id AND t.name LIKE ?))";
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($args, $like, $like, $like, $like, $like, $like, $like, $like);
}
if ($subject) { $where[] = 'n.subject_id=?'; $args[] = $subject; }
if ($sem) { $where[] = 'n.semester_id=?'; $args[] = $sem; }
if ($dept) { $where[] = 'n.department_id=?'; $args[] = $dept; }
$order = ['latest' => 'n.approved_at DESC', 'popular' => 'n.download_count DESC, n.approved_at DESC', 'oldest' => 'n.approved_at ASC', 'title' => 'n.title ASC'][$sort] ?? 'n.approved_at DESC';
$W = implode(' AND ', $where); $per = 9;
$c = db()->prepare("SELECT COUNT(*) FROM notes n JOIN subjects s ON s.id=n.subject_id WHERE $W"); $c->execute($args);
$total = (int)$c->fetchColumn(); $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$st = db()->prepare(NOTE_BASE . " WHERE $W ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per)); $st->execute($args);
$rows = $st->fetchAll();
$subjects = db()->query('SELECT id,name FROM subjects ORDER BY name')->fetchAll();
$sems = db()->query('SELECT id,name FROM semesters ORDER BY sort_order')->fetchAll();
$depts = db()->query('SELECT id,name FROM departments ORDER BY name')->fetchAll();
$qs = fn($p) => '?' . http_build_query(array_merge($_GET, ['page' => $p]));
$pageTitle = 'Explore Notes'; $extraScripts = [url('assets/js/search.js')];
require 'includes/header.php';
?>
<h2 class="brand-grad mb-3">Explore Notes</h2>
<form class="glass p-3 mb-4 row g-2" method="get">
  <div class="col-lg-4"><div class="input-group"><input id="searchBox" list="sugg" autocomplete="off" data-api="<?= url('api/search.php') ?>" class="form-control" name="q" placeholder="Search title, topic, tag..." value="<?= e($q) ?>"><button type="button" id="micBtn" class="btn btn-outline-secondary" aria-label="Voice search"><i class="bi bi-mic"></i></button></div><datalist id="sugg"></datalist></div>
  <div class="col-6 col-lg-2"><select class="form-select" name="subject"><option value="">All subjects</option><?php foreach ($subjects as $s) echo '<option value="'.$s['id'].'"'.($subject==$s['id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div>
  <div class="col-6 col-lg-2"><select class="form-select" name="semester"><option value="">All semesters</option><?php foreach ($sems as $s) echo '<option value="'.$s['id'].'"'.($sem==$s['id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div>
  <div class="col-6 col-lg-2"><select class="form-select" name="department"><option value="">All departments</option><?php foreach ($depts as $s) echo '<option value="'.$s['id'].'"'.($dept==$s['id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div>
  <div class="col-6 col-lg-2"><select class="form-select" name="sort"><?php foreach (['latest'=>'Newest','popular'=>'Most downloaded','oldest'=>'Oldest','title'=>'Title A-Z'] as $k=>$v) echo '<option value="'.$k.'"'.($sort===$k?' selected':'').'>'.$v.'</option>'; ?></select></div>
  <div class="col-12"><button class="btn btn-grad btn-sm" type="submit"><i class="bi bi-search"></i> Search</button> <a class="btn btn-outline-light btn-sm" href="<?= url('notes.php') ?>">Reset</a>
   <span class="text-muted-sn small ms-2"><?= $total ?> result(s)</span></div>
</form>
<div class="row g-3"><?php foreach ($rows as $n) echo note_card($n); if (!$rows) echo empty_state('bi-search', 'No notes matched your search. Try different keywords or filters.'); ?></div>
<?php if ($pages > 1): ?><nav class="mt-4"><ul class="pagination justify-content-center">
<?php for ($i = 1; $i <= $pages; $i++) echo '<li class="page-item'.($i==$page?' active':'').'"><a class="page-link" href="'.e($qs($i)).'">'.$i.'</a></li>'; ?></ul></nav><?php endif; ?>
<?php require 'includes/footer.php'; ?>
