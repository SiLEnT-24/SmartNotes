<?php
require_once __DIR__ . '/includes/functions.php';
$q = trim($_GET['q'] ?? ''); $sub = (int)($_GET['subject'] ?? 0); $sem = (int)($_GET['semester'] ?? 0);
$yr = (int)($_GET['year'] ?? 0); $et = $_GET['exam_type'] ?? '';
$types = ['Mid-Term', 'End-Term', 'Internal', 'Practical', 'Supplementary'];
$w = ["p.status='approved'"]; $a = [];
if ($q !== '') { $w[] = 'p.title LIKE ?'; $a[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; }
if ($sub) { $w[] = 'p.subject_id=?'; $a[] = $sub; } if ($sem) { $w[] = 'p.semester_id=?'; $a[] = $sem; }
if ($yr) { $w[] = 'p.exam_year=?'; $a[] = $yr; } if (in_array($et, $types, true)) { $w[] = 'p.exam_type=?'; $a[] = $et; }
$st = db()->prepare('SELECT p.*, s.name subject_name, sem.name semester_name FROM previous_year_papers p JOIN subjects s ON s.id=p.subject_id JOIN semesters sem ON sem.id=p.semester_id WHERE ' . implode(' AND ', $w) . ' ORDER BY p.exam_year DESC, p.id DESC LIMIT 60');
$st->execute($a); $rows = $st->fetchAll();
$subjects = db()->query('SELECT id,name FROM subjects ORDER BY name')->fetchAll();
$sems = db()->query('SELECT id,name FROM semesters ORDER BY sort_order')->fetchAll();
$pageTitle = 'Previous Year Papers'; require 'includes/header.php';
?>
<h2 class="brand-grad mb-3">Previous Year Papers</h2>
<form class="glass p-3 mb-4 row g-2" method="get">
 <div class="col-lg-3"><input class="form-control" name="q" placeholder="Search papers..." value="<?= e($q) ?>"></div>
 <div class="col-6 col-lg-2"><select class="form-select" name="subject"><option value="">Subject</option><?php foreach ($subjects as $s) echo '<option value="'.$s['id'].'"'.($sub==$s['id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div>
 <div class="col-6 col-lg-2"><select class="form-select" name="semester"><option value="">Semester</option><?php foreach ($sems as $s) echo '<option value="'.$s['id'].'"'.($sem==$s['id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div>
 <div class="col-6 col-lg-2"><input class="form-control" type="number" name="year" placeholder="Year" min="1990" max="<?= date('Y') ?>" value="<?= $yr ?: '' ?>"></div>
 <div class="col-6 col-lg-2"><select class="form-select" name="exam_type"><option value="">Exam type</option><?php foreach ($types as $t) echo '<option'.($et===$t?' selected':'').'>'.$t.'</option>'; ?></select></div>
 <div class="col-lg-1"><button class="btn btn-grad w-100"><i class="bi bi-search"></i></button></div></form>
<div class="row g-3"><?php foreach ($rows as $p): ?><div class="col-md-6 col-lg-4"><div class="glass p-3 h-100"><h6><?= e($p['title']) ?></h6>
 <span class="badge bg-primary"><?= e($p['subject_name']) ?></span> <span class="badge bg-secondary"><?= e($p['semester_name']) ?></span> <span class="badge bg-info text-dark"><?= (int)$p['exam_year'] ?> · <?= e($p['exam_type']) ?></span>
 <div class="mt-3"><a class="btn btn-grad btn-sm" href="<?= url('preview.php?type=paper&id='.(int)$p['id']) ?>">Preview</a>
 <a class="btn btn-outline-light btn-sm" href="<?= url(is_logged_in() ? 'download.php?type=paper&id='.(int)$p['id'] : 'login.php') ?>"><?= is_logged_in() ? 'Download' : 'Log in to download' ?></a></div></div></div><?php endforeach;
 if (!$rows) echo empty_state('bi-file-earmark-text', 'No papers found. Paper uploads are added in the next release.'); ?></div>
<?php require 'includes/footer.php'; ?>
