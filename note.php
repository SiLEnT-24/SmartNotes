<?php
require_once __DIR__ . '/includes/functions.php';
$noteId = (int)($_GET['id'] ?? $_POST['note_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actor = require_login();
    if ($actor['role'] !== 'student') { http_response_code(403); exit('Only students can post comments or solutions.'); }
    if (!verify_csrf()) { flash('warning', 'Session expired. Please try again.'); redirect('note.php?id=' . $noteId . '#discussion'); }

    $postType = $_POST['comment_type'] ?? '';
    $rawBody = $_POST['body'] ?? '';
    $body = is_string($rawBody) ? trim($rawBody) : '';
    $noteStatus = db()->prepare('SELECT status FROM notes WHERE id=?'); $noteStatus->execute([$noteId]);
    if ($noteStatus->fetchColumn() !== 'approved') {
        flash('warning', 'Comments and solutions can only be added to approved notes.');
    } elseif (!in_array($postType, ['comment', 'solution'], true)) {
        flash('danger', 'Choose whether your post is a comment or a solution.');
    } elseif (mb_strlen($body) < 1 || mb_strlen($body) > 2000) {
        flash('danger', 'Your post must contain 1-2000 characters.');
    } else {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO note_comments (note_id,user_id,comment_type,body) VALUES (?,?,?,?)")
                ->execute([$noteId, $actor['id'], $postType, $body]);
            $commentId = (int)$pdo->lastInsertId();
            log_activity((int)$actor['id'], 'note_discussion_submit', "note #$noteId post #$commentId");
            $pdo->commit();
            flash('success', 'Submitted for admin review. It will appear here after approval.');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
    redirect('note.php?id=' . $noteId . '#discussion');
}
$st = db()->prepare(NOTE_BASE . ' WHERE n.id=?'); $st->execute([$noteId]); $n = $st->fetch();
if (!$n || !can_access_resource($n)) { http_response_code(404); $pageTitle = 'Not found'; require 'includes/header.php'; echo '<div class="glass p-5 text-center">Note not found.</div>'; require 'includes/footer.php'; exit; }
$u = current_user();
$tags = note_tags((int)$n['id']); $pageTitle = $n['title'];
$comments = [];
if ($n['status'] === 'approved') {
    $commentQuery = db()->prepare("SELECT c.comment_type,c.body,c.created_at,u.full_name FROM note_comments c JOIN users u ON u.id=c.user_id WHERE c.note_id=? AND c.status='approved' ORDER BY c.created_at DESC LIMIT 100");
    $commentQuery->execute([(int)$n['id']]);
    $comments = $commentQuery->fetchAll();
}
$extraScripts = ['https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js', url('assets/js/qr.js')];
require 'includes/header.php';
?>
<div class="glass p-4"><div class="d-flex justify-content-between flex-wrap gap-2"><h3 class="brand-grad"><?= e($n['title']) ?></h3><?= status_badge($n['status']) ?></div>
 <p class="text-muted-sn"><?= nl2br(e($n['description'] ?: 'No description provided.')) ?></p>
 <ul class="list-unstyled small">
  <li><strong>Subject:</strong> <?= e($n['subject_name']) ?></li><li><strong>Semester:</strong> <?= e($n['semester_name']) ?></li>
  <li><strong>Course subject / topic:</strong> <?= e($n['topic'] ?: '-') ?></li>
  <?php if (!empty($n['subject_code'])): ?><li><strong>Subject code:</strong> <?= e($n['subject_code']) ?></li><?php endif; ?>
  <?php if (!empty($n['scheme_name'])): ?><li><strong>Scheme:</strong> <?= e($n['scheme_name']) ?></li><?php endif; ?>
  <?php if (!empty($n['admission_batch'])): ?><li><strong>Admission batch:</strong> <?= e($n['admission_batch']) ?></li><?php endif; ?>
  <li><strong>Contributor:</strong> <?= e($n['contributor']) ?></li>
  <li><strong>Size:</strong> <?= format_size((int)$n['file_size']) ?> &middot; <strong>Downloads:</strong> <?= (int)$n['download_count'] ?> &middot; <strong>Uploaded:</strong> <?= e(date('d M Y', strtotime($n['created_at']))) ?></li>
  <?php if ($tags): ?><li class="mt-2"><?php foreach ($tags as $t) echo '<span class="badge bg-secondary me-1">#'.e($t).'</span>'; ?></li><?php endif; ?></ul>
 <a class="btn btn-grad" href="<?= url('preview.php?type=note&id='.(int)$n['id']) ?>"><i class="bi bi-eye"></i> Preview</a>
  <?php if ($u) { $f = db()->prepare('SELECT 1 FROM favorites WHERE user_id=? AND note_id=?'); $f->execute([$u['id'], $n['id']]); $isFav = (bool)$f->fetchColumn(); }
 if (!empty($u) && $n['status']==='approved'): ?>
 <form method="post" action="<?= url('favorite.php') ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>">
  <button class="btn btn-outline-light"><i class="bi bi-heart<?= $isFav ? '-fill text-danger' : '' ?>"></i> <?= $isFav ? 'Remove favorite' : 'Add to favorites' ?></button></form><?php endif; ?>
 <a class="btn btn-outline-light" href="<?= url(is_logged_in() ? 'download.php?type=note&id='.(int)$n['id'] : 'login.php') ?>"><i class="bi bi-download"></i> <?= is_logged_in() ? 'Download' : 'Log in to download' ?></a>
<?php if (!empty($u) && $n['status']==='approved' && (int)$n['user_id'] !== (int)$u['id']): ?>
 <details class="mt-3"><summary class="small text-muted-sn">Report a problem with this note</summary>
 <form method="post" action="<?= url('report.php') ?>" class="row g-2 mt-1"><?= csrf_field() ?><input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>">
  <div class="col-md-4"><select class="form-select form-select-sm" name="reason"><?php foreach (['Copyright violation','Wrong subject or content','Inappropriate content','Poor quality / unreadable','Other'] as $r) echo '<option>'.e($r).'</option>'; ?></select></div>
  <div class="col-md-6"><input class="form-control form-control-sm" name="details" maxlength="500" placeholder="Details (optional)"></div><div class="col-md-2"><button class="btn btn-sm btn-outline-danger w-100">Report</button></div></form></details><?php endif; ?>
 <?php if ($n['status']==='approved'): ?><div class="mt-4"><div class="small text-muted-sn mb-1">Share via QR code</div><div id="qr" data-url="<?= e((!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url('note.php?id='.(int)$n['id'])) ?>" style="background:#fff;padding:8px;display:inline-block;border-radius:8px"></div></div><?php endif; ?>
</div>
<?php if ($n['status'] === 'approved'): ?>
<section class="glass p-4 mt-4" id="discussion" aria-labelledby="discussion-title">
 <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
  <div><h4 id="discussion-title" class="brand-grad mb-1">Comments &amp; solutions</h4><p class="text-muted-sn small mb-0">Share a helpful comment or solution. Posts appear after admin approval.</p></div>
  <span class="badge bg-secondary"><?= count($comments) ?> approved</span>
 </div>
 <?php if ($u && $u['role'] === 'student'): ?>
 <form method="post" action="<?= url('note.php?id=' . (int)$n['id'] . '#discussion') ?>" class="mb-4">
  <?= csrf_field() ?><input type="hidden" name="note_id" value="<?= (int)$n['id'] ?>">
  <div class="row g-2">
   <div class="col-sm-3"><label class="form-label" for="commentType">Post type</label><select class="form-select" id="commentType" name="comment_type"><option value="comment">Comment</option><option value="solution">Solution</option></select></div>
   <div class="col-12"><label class="form-label" for="commentBody">Your comment or solution</label><textarea class="form-control" id="commentBody" name="body" rows="4" maxlength="2000" required placeholder="Share an explanation, correction, or helpful study tip..."></textarea><div class="form-text text-muted-sn">Plain text only, up to 2000 characters.</div></div>
   <div class="col-12"><button class="btn btn-grad" type="submit"><i class="bi bi-send"></i> Submit for review</button></div>
  </div>
 </form>
 <?php elseif (!$u): ?>
 <div class="glass p-3 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
  <span class="text-muted-sn">Log in as a student to add a comment or solution.</span><a class="btn btn-grad btn-sm" href="<?= url('login.php') ?>">Log in</a>
 </div>
 <?php endif; ?>
 <?php if ($comments): ?>
  <div class="d-grid gap-3">
   <?php foreach ($comments as $comment): ?>
    <article class="border-top pt-3">
     <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
      <strong><?= e($comment['full_name']) ?></strong>
      <span class="badge <?= $comment['comment_type'] === 'solution' ? 'bg-success' : 'bg-secondary' ?>"><?= $comment['comment_type'] === 'solution' ? 'Solution' : 'Comment' ?></span>
     </div>
     <div><?= nl2br(e($comment['body'])) ?></div>
     <time class="d-block text-muted-sn small mt-2" datetime="<?= e(date('c', strtotime($comment['created_at']))) ?>"><?= e(date('d M Y, H:i', strtotime($comment['created_at']))) ?></time>
    </article>
   <?php endforeach; ?>
  </div>
 <?php else: ?>
  <p class="text-muted-sn mb-0">No approved comments yet. Be the first to share something useful.</p>
 <?php endif; ?>
</section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
