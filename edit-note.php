<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$s = db()->prepare('SELECT * FROM notes WHERE id=? AND user_id=?'); $s->execute([(int)($_GET['id'] ?? 0), $user['id']]); $n = $s->fetch();
if (!$n) { flash('warning', 'Note not found.'); redirect('my-uploads.php'); }
$err = '';
$readPostText = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$postValue = static function (string $key, string $fallback) use ($readPostText): string {
    return array_key_exists($key, $_POST) ? $readPostText($key) : $fallback;
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $readPostText('title'); $desc = $readPostText('description'); $topic = $readPostText('topic');
    $subjectCode = $readPostText('subject_code'); $schemeName = $readPostText('scheme_name'); $admissionBatch = $readPostText('admission_batch');
    if (!verify_csrf()) $err = 'Session expired.';
    elseif (mb_strlen($title) < 5 || mb_strlen($title) > 200 || mb_strlen($desc) > 2000 || mb_strlen($topic) > 150 || mb_strlen($subjectCode) > 40 || mb_strlen($schemeName) > 100 || mb_strlen($admissionBatch) > 40) $err = 'Check title, description, topic, subject code, scheme and admission-batch lengths.';
    else {
        db()->prepare('UPDATE notes SET title=?, description=?, topic=?, subject_code=?, scheme_name=?, admission_batch=? WHERE id=?')
            ->execute([$title, $desc, $topic, $subjectCode ?: null, $schemeName ?: null, $admissionBatch ?: null, $n['id']]);
        save_tags((int)$n['id'], $_POST['tags'] ?? '');
        flash('success', 'Note updated.'); redirect('my-uploads.php');
    }
}
$pageTitle = 'Edit Note'; require 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">Edit Note</h3><div class="glass p-4">
<?php if ($err) echo '<div class="alert alert-danger">'.e($err).'</div>'; ?>
<form method="post"><?= csrf_field() ?>
 <div class="mb-3"><label class="form-label" for="editTitle">Title</label><input id="editTitle" class="form-control" name="title" required maxlength="200" value="<?= e($postValue('title', $n['title'])) ?>"></div>
 <div class="mb-3"><label class="form-label" for="editDescription">Description</label><textarea id="editDescription" class="form-control" name="description" rows="3" maxlength="2000"><?= e($postValue('description', $n['description'] ?? '')) ?></textarea></div>
 <div class="row g-3 mb-3">
  <div class="col-md-6"><label class="form-label" for="editTopic">Course subject / topic</label><input id="editTopic" class="form-control" name="topic" maxlength="150" value="<?= e($postValue('topic', $n['topic'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label" for="editCode">Subject code (optional)</label><input id="editCode" class="form-control" name="subject_code" maxlength="40" value="<?= e($postValue('subject_code', $n['subject_code'] ?? '')) ?>"></div>
 </div>
 <div class="row g-3 mb-3">
  <div class="col-md-6"><label class="form-label" for="editScheme">Scheme / syllabus version (optional)</label><input id="editScheme" class="form-control" name="scheme_name" maxlength="100" value="<?= e($postValue('scheme_name', $n['scheme_name'] ?? '')) ?>"></div>
  <div class="col-md-6"><label class="form-label" for="editBatch">Admission batch (optional)</label><input id="editBatch" class="form-control" name="admission_batch" maxlength="40" value="<?= e($postValue('admission_batch', $n['admission_batch'] ?? '')) ?>"></div>
 </div>
 <div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label" for="editTags">Tags</label><input id="editTags" class="form-control" name="tags" value="<?= e(isset($_POST['tags']) && is_string($_POST['tags']) ? $_POST['tags'] : implode(', ', note_tags((int)$n['id']))) ?>"></div></div>
 <button class="btn btn-grad">Save</button> <a class="btn btn-outline-light" href="<?= url('my-uploads.php') ?>">Cancel</a></form></div>
<?php require 'includes/dash_footer.php'; ?>
