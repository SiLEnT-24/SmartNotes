<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$errors = []; $old = [];
$readText = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};
$subjects = db()->query('SELECT id,name FROM subjects ORDER BY name')->fetchAll();
$sems = db()->query('SELECT id,name FROM semesters ORDER BY sort_order')->fetchAll();
$depts = db()->query('SELECT id,name FROM departments ORDER BY name')->fetchAll();
$rgpvReference = require __DIR__ . '/config/rgpv_subjects.php';
$referenceCodes = [];
foreach ($rgpvReference as $code => $reference) $referenceCodes[$reference['department']] = $code;
$departmentLabels = [
    'Computer Science' => 'Computer Science & Engineering (CSE)',
    'Mechanical' => 'Mechanical Engineering (ME)',
    'Electronics' => 'Electronics & Communication Engineering (ECE)',
    'Information Technology' => 'Information Technology (IT)',
    'Civil' => 'Civil Engineering (CE)',
];
$subjectGuide = [];
foreach ($depts as $department) {
    $code = $referenceCodes[$department['name']] ?? null;
    if ($code !== null) $subjectGuide[(string)$department['id']] = $rgpvReference[$code]['semesters'];
}
foreach ($depts as &$department) $department['display_name'] = $departmentLabels[$department['name']] ?? $department['name'];
unset($department);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!verify_csrf()) $errors[] = 'Session expired. Please try again.';
    else {
        $title = $readText('title'); $desc = $readText('description');
        $subjectCode = $readText('subject_code'); $schemeName = $readText('scheme_name'); $admissionBatch = $readText('admission_batch');
        $sub = (int)($_POST['subject_id'] ?? 0); $sem = (int)($_POST['semester_id'] ?? 0); $dep = (int)($_POST['department_id'] ?? 0);
        $courseSubject = $readText('course_subject'); $customTopic = $readText('custom_topic');
        $topic = $courseSubject === '__other__' ? $customTopic : $courseSubject;
        if (mb_strlen($title) < 5 || mb_strlen($title) > 200) $errors[] = 'Title must be 5-200 characters.';
        if (mb_strlen($desc) > 2000) $errors[] = 'Description is too long (max 2000 characters).';
        if ($courseSubject === '') $errors[] = 'Please select a course subject.';
        elseif ($courseSubject === '__other__') {
            if ($customTopic === '') $errors[] = 'Enter the exact course subject name.';
        } elseif (!in_array($courseSubject, $subjectGuide[(string)$dep][(string)$sem] ?? [], true)) {
            $errors[] = 'Please select a course subject listed for the chosen department and semester.';
        }
        if (mb_strlen($topic) > 150) $errors[] = 'Course subject must be 150 characters or fewer.';
        if (mb_strlen($subjectCode) > 40) $errors[] = 'Subject code must be 40 characters or fewer.';
        if (mb_strlen($schemeName) > 100) $errors[] = 'Scheme name must be 100 characters or fewer.';
        if (mb_strlen($admissionBatch) > 40) $errors[] = 'Admission batch must be 40 characters or fewer.';
        $ok = db()->prepare('SELECT (SELECT COUNT(*) FROM subjects WHERE id=?)+(SELECT COUNT(*) FROM semesters WHERE id=?)+(SELECT COUNT(*) FROM departments WHERE id=?)');
        $ok->execute([$sub, $sem, $dep]);
        if ((int)$ok->fetchColumn() !== 3) $errors[] = 'Please select a valid library category, semester and department.';
        [$ferr, $hash, $size, $extension] = validate_note_upload($_FILES['file'] ?? []);
        if ($ferr) $errors[] = $ferr;
        if (!$errors) {
            $dup = db()->prepare('SELECT id FROM notes WHERE file_hash=?'); $dup->execute([$hash]);
            if ($dup->fetch()) $errors[] = 'This exact file has already been uploaded to SmartNotes.';
        }
        if (!$errors) {
            $stored = bin2hex(random_bytes(16)) . '.' . $extension;
            $pdo = db();
            $pdo->beginTransaction();
            if (!move_uploaded_file($_FILES['file']['tmp_name'], UPLOAD_PATH . '/notes/' . $stored)) {
                $pdo->rollBack();
                $errors[] = 'Could not save the file. Check folder permissions on uploads/notes.';
            }
            else {
                $orig = mb_substr(basename($_FILES['file']['name']), 0, 255);
                try {
                    $pdo->prepare('INSERT INTO notes (user_id,subject_id,semester_id,department_id,title,description,topic,subject_code,scheme_name,admission_batch,stored_name,original_name,file_size,file_hash) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                        ->execute([$user['id'], $sub, $sem, $dep, $title, $desc, $topic, $subjectCode ?: null, $schemeName ?: null, $admissionBatch ?: null, $stored, $orig, $size, $hash]);
                    $nid = (int)$pdo->lastInsertId();
                    save_tags($nid, $_POST['tags'] ?? '');
                    log_activity((int)$user['id'], 'note_upload', "note #$nid");
                    $pdo->commit();
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    delete_uploaded_file('notes', $stored);
                    throw $e;
                }
                flash('success', 'Uploaded! Your note is pending admin approval.');
                redirect('my-uploads.php');
            }
        }
    }
}
$opt = function (array $rows, string $key) use ($old, $user): string {
    $default = $key === 'department_id' ? ($user['department_id'] ?? '') : ($key === 'semester_id' ? ($user['semester_id'] ?? '') : '');
    $selectedValue = $old[$key] ?? $default;
    $selected = is_scalar($selectedValue) ? (string)$selectedValue : '';
    return implode('', array_map(static function (array $row) use ($key, $selected): string {
        $label = $row['display_name'] ?? $row['name'];
        return '<option value="' . (int)$row['id'] . '"' . ((string)$row['id'] === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }, $rows));
};
$oldValue = static function (string $key) use ($old): string {
    $value = $old[$key] ?? '';
    return is_string($value) ? $value : '';
};
$selectedCourseSubject = $oldValue('course_subject');
$customTopicValue = $oldValue('custom_topic');
if ($selectedCourseSubject === '' && $oldValue('topic') !== '') {
    $oldDepartment = $old['department_id'] ?? $user['department_id'] ?? '';
    $oldSemester = $old['semester_id'] ?? $user['semester_id'] ?? '';
    $oldDepartment = is_scalar($oldDepartment) ? (string)$oldDepartment : '';
    $oldSemester = is_scalar($oldSemester) ? (string)$oldSemester : '';
    $previousTopic = $oldValue('topic');
    if (in_array($previousTopic, $subjectGuide[$oldDepartment][$oldSemester] ?? [], true)) $selectedCourseSubject = $previousTopic;
    else { $selectedCourseSubject = '__other__'; $customTopicValue = $previousTopic; }
}
$selectedDepartment = $old['department_id'] ?? $user['department_id'] ?? '';
$selectedSemester = $old['semester_id'] ?? $user['semester_id'] ?? '';
$selectedDepartment = is_scalar($selectedDepartment) ? (string)$selectedDepartment : '';
$selectedSemester = is_scalar($selectedSemester) ? (string)$selectedSemester : '';
$initialCourseOptions = $subjectGuide[$selectedDepartment][$selectedSemester] ?? [];
$pageTitle = 'Upload Notes'; $extraScripts = [url('assets/js/upload-subjects.js')]; require 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">Upload Notes</h3>
<div class="glass p-4">
<?php if ($errors): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<script id="rgpvSubjectGuide" type="application/json"><?= json_encode((object)$subjectGuide, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<form method="post" enctype="multipart/form-data">
 <?= csrf_field() ?>
 <div class="mb-3"><label class="form-label" for="noteTitle">Note title *</label><input id="noteTitle" class="form-control" name="title" required maxlength="200" value="<?= e($oldValue('title')) ?>"></div>
 <div class="mb-3"><label class="form-label" for="noteDescription">Description</label><textarea id="noteDescription" class="form-control" name="description" rows="3" maxlength="2000"><?= e($oldValue('description')) ?></textarea></div>
 <div class="row g-3 mb-3">
  <div class="col-md-4"><label class="form-label" for="uploadDepartment">Department *</label><select class="form-select" id="uploadDepartment" name="department_id" required><option value="">Select department...</option><?= $opt($depts, 'department_id') ?></select></div>
  <div class="col-md-4"><label class="form-label" for="uploadSemester">Semester *</label><select class="form-select" id="uploadSemester" name="semester_id" required><option value="">Select semester...</option><?= $opt($sems, 'semester_id') ?></select></div>
  <div class="col-md-4">
   <label class="form-label" for="courseSubject">Course subject *</label>
   <select class="form-select" id="courseSubject" name="course_subject" data-selected="<?= e($selectedCourseSubject) ?>" required>
    <option value="">Select department and semester first...</option>
    <?php foreach ($initialCourseOptions as $courseOption): ?><option value="<?= e($courseOption) ?>"<?= $selectedCourseSubject === $courseOption ? ' selected' : '' ?>><?= e($courseOption) ?></option><?php endforeach; ?>
    <option value="__other__"<?= $selectedCourseSubject === '__other__' ? ' selected' : '' ?>>Other / enter manually</option>
   </select>
   <div id="customCourseSubjectWrap" class="mt-2"<?= $selectedCourseSubject === '__other__' ? '' : ' hidden' ?>>
    <label class="form-label" for="customCourseSubject">Enter exact subject name</label>
    <input id="customCourseSubject" class="form-control" name="custom_topic" maxlength="150" value="<?= e($customTopicValue) ?>">
   </div>
   <div class="form-text text-muted-sn" id="subjectSuggestionHelp" aria-live="polite">Choose a department and semester to load the matching RGPV subject list.</div>
  </div>
 </div>
 <div class="row g-3 mb-3">
  <div class="col-md-4"><label class="form-label" for="subjectArea">Library category *</label><select class="form-select" id="subjectArea" name="subject_id" required><option value="">Select category...</option><?= $opt($subjects, 'subject_id') ?></select><div class="form-text text-muted-sn">Broad category used for library browsing and filters.</div></div>
  <div class="col-md-4"><label class="form-label" for="subjectCode">Subject code (optional)</label><input id="subjectCode" class="form-control" name="subject_code" maxlength="40" value="<?= e($oldValue('subject_code')) ?>" placeholder="Enter only if confirmed"></div>
  <div class="col-md-4"><label class="form-label" for="schemeName">Scheme / syllabus version (optional)</label><input id="schemeName" class="form-control" name="scheme_name" maxlength="100" value="<?= e($oldValue('scheme_name')) ?>" placeholder="Use the official scheme name"></div>
 </div>
 <div class="row g-3 mb-3">
  <div class="col-md-6"><label class="form-label" for="admissionBatch">Admission batch (optional)</label><input id="admissionBatch" class="form-control" name="admission_batch" maxlength="40" value="<?= e($oldValue('admission_batch')) ?>" placeholder="For example, the batch shown by your college"></div>
  <div class="col-md-6"><label class="form-label" for="noteTags">Tags (comma separated)</label><input id="noteTags" class="form-control" name="tags" placeholder="sql, joins, unit 2" value="<?= e($oldValue('tags')) ?>"></div>
 </div>
 <div class="mb-4"><label class="form-label" for="noteFile">File * (PDF, JPG, PNG, GIF, WebP, BMP, DOCX or CSV; max <?= format_size(MAX_UPLOAD_BYTES) ?>)</label><input id="noteFile" type="file" class="form-control" name="file" accept="application/pdf,image/jpeg,image/png,image/gif,image/webp,image/bmp,.pdf,.jpg,.jpeg,.png,.gif,.webp,.bmp,.docx,.csv" required></div>
 <button class="btn btn-grad" type="submit"><i class="bi bi-cloud-arrow-up"></i> Upload for Review</button>
</form></div>
<?php require 'includes/dash_footer.php'; ?>
