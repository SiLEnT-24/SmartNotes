<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$types = ['Mid-Term', 'End-Term', 'Internal', 'Practical', 'Supplementary'];
$errors = []; $old = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!verify_csrf()) $errors[] = 'Session expired. Please try again.';
    else {
        $title = trim($_POST['title'] ?? ''); $sub = (int)($_POST['subject_id'] ?? 0); $sem = (int)($_POST['semester_id'] ?? 0);
        $yr = (int)($_POST['exam_year'] ?? 0); $et = $_POST['exam_type'] ?? '';
        if (mb_strlen($title) < 5 || mb_strlen($title) > 200) $errors[] = 'Title must be 5-200 characters.';
        if ($yr < 1990 || $yr > (int)date('Y')) $errors[] = 'Enter a valid examination year.';
        if (!in_array($et, $types, true)) $errors[] = 'Select an examination type.';
        $ok = db()->prepare('SELECT (SELECT COUNT(*) FROM subjects WHERE id=?)+(SELECT COUNT(*) FROM semesters WHERE id=?)'); $ok->execute([$sub, $sem]);
        if ((int)$ok->fetchColumn() !== 2) $errors[] = 'Select a valid subject and semester.';
        [$ferr, $hash, $size] = validate_pdf_upload($_FILES['pdf'] ?? []);
        if ($ferr) $errors[] = $ferr;
        if (!$errors) { $d = db()->prepare('SELECT id FROM previous_year_papers WHERE file_hash=?'); $d->execute([$hash]); if ($d->fetch()) $errors[] = 'This exact paper has already been uploaded.'; }
        if (!$errors) {
            $stored = bin2hex(random_bytes(16)) . '.pdf';
            $pdo = db();
            $pdo->beginTransaction();
            if (!move_uploaded_file($_FILES['pdf']['tmp_name'], UPLOAD_PATH . '/papers/' . $stored)) {
                $pdo->rollBack();
                $errors[] = 'Could not save the file. Check permissions on uploads/papers.';
            }
            else {
                try {
                    $pdo->prepare('INSERT INTO previous_year_papers (user_id,subject_id,semester_id,title,exam_year,exam_type,stored_name,original_name,file_size,file_hash) VALUES (?,?,?,?,?,?,?,?,?,?)')
                        ->execute([$user['id'], $sub, $sem, $title, $yr, $et, $stored, mb_substr(basename($_FILES['pdf']['name']), 0, 255), $size, $hash]);
                    log_activity((int)$user['id'], 'paper_upload', 'paper #' . $pdo->lastInsertId());
                    $pdo->commit();
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    delete_uploaded_file('papers', $stored);
                    throw $e;
                }
                flash('success', 'Paper uploaded! It will appear after admin approval.'); redirect('papers.php');
            }
        }
    }
}
$subjects = db()->query('SELECT id,name FROM subjects ORDER BY name')->fetchAll();
$sems = db()->query('SELECT id,name FROM semesters ORDER BY sort_order')->fetchAll();
$mine = db()->prepare('SELECT title,exam_year,exam_type,status,reject_reason FROM previous_year_papers WHERE user_id=? ORDER BY id DESC LIMIT 10'); $mine->execute([$user['id']]); $mine = $mine->fetchAll();
$pageTitle = 'Upload Paper'; require 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">Upload Question Paper</h3><div class="glass p-4 mb-4">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>'.e($er).'</li>'; ?></ul></div><?php endif; ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
 <div class="mb-3"><label class="form-label">Paper title *</label><input class="form-control" name="title" required maxlength="200" placeholder="DBMS End-Term Examination 2023" value="<?= e($old['title'] ?? '') ?>"></div>
 <div class="row g-3 mb-3">
  <div class="col-md-6"><label class="form-label">Subject *</label><select class="form-select" name="subject_id" required><option value="">Select...</option><?php foreach ($subjects as $s) echo '<option value="'.$s['id'].'"'.(($old['subject_id'] ?? '')==$s['id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div>
  <div class="col-md-6"><label class="form-label">Semester *</label><select class="form-select" name="semester_id" required><option value="">Select...</option><?php foreach ($sems as $s) echo '<option value="'.$s['id'].'"'.(($old['semester_id'] ?? '')==$s['id']?' selected':'').'>'.e($s['name']).'</option>'; ?></select></div>
  <div class="col-md-6"><label class="form-label">Examination year *</label><input type="number" class="form-control" name="exam_year" required min="1990" max="<?= date('Y') ?>" value="<?= e($old['exam_year'] ?? date('Y')) ?>"></div>
  <div class="col-md-6"><label class="form-label">Examination type *</label><select class="form-select" name="exam_type" required><?php foreach ($types as $t) echo '<option'.(($old['exam_type'] ?? '')===$t?' selected':'').'>'.$t.'</option>'; ?></select></div></div>
 <div class="mb-4"><label class="form-label">PDF file * (max <?= format_size(MAX_UPLOAD_BYTES) ?>)</label><input type="file" class="form-control" name="pdf" accept="application/pdf,.pdf" required></div>
 <button class="btn btn-grad"><i class="bi bi-cloud-arrow-up"></i> Upload for Review</button></form></div>
<?php if ($mine): ?><div class="glass p-3"><h5>My recent paper uploads</h5><table class="table table-sm mb-0"><tbody><?php foreach ($mine as $m) echo '<tr><td>'.e($m['title']).'</td><td>'.(int)$m['exam_year'].' · '.e($m['exam_type']).'</td><td>'.status_badge($m['status']).($m['reject_reason'] ? ' <small class="text-danger">'.e($m['reject_reason']).'</small>' : '').'</td></tr>'; ?></tbody></table></div><?php endif; ?>
<?php require 'includes/dash_footer.php'; ?>
