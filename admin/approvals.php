<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) flash('danger', 'Session expired.');
    else {
        $act = $_POST['action'] ?? '';
        if (in_array($act, ['approve_comment', 'reject_comment'], true)) {
            $commentId = (int)($_POST['comment_id'] ?? 0);
            $commentQuery = db()->prepare("SELECT c.id,c.user_id,c.note_id,c.comment_type,n.title note_title,n.status note_status FROM note_comments c JOIN notes n ON n.id=c.note_id WHERE c.id=? AND c.status='pending'");
            $commentQuery->execute([$commentId]); $comment = $commentQuery->fetch();
            if (!$comment) {
                flash('warning', 'That comment is no longer pending.');
            } elseif ($act === 'approve_comment' && $comment['note_status'] !== 'approved') {
                flash('warning', 'This note is no longer public. The comment cannot be approved.');
            } else {
                if ($act === 'approve_comment') {
                    $update = db()->prepare("UPDATE note_comments c JOIN notes n ON n.id=c.note_id SET c.status='approved',c.reviewed_at=NOW(),c.reviewed_by=? WHERE c.id=? AND c.status='pending' AND n.status='approved'");
                    $update->execute([(int)$admin['id'], $commentId]);
                } else {
                    $update = db()->prepare("UPDATE note_comments SET status='rejected',reviewed_at=NOW(),reviewed_by=? WHERE id=? AND status='pending'");
                    $update->execute([(int)$admin['id'], $commentId]);
                }
                if ($update->rowCount() !== 1) {
                    flash('warning', 'That comment changed before it could be reviewed. Refresh and try again.');
                } else {
                    $label = $comment['comment_type'] === 'solution' ? 'Solution' : 'Comment';
                    $approved = $act === 'approve_comment';
                    notify((int)$comment['user_id'], $label . ($approved ? ' approved' : ' not approved'), $label . ' on "' . $comment['note_title'] . '" ' . ($approved ? 'is now visible to students.' : 'was not approved.'));
                    log_activity((int)$admin['id'], $approved ? 'note_discussion_approve' : 'note_discussion_reject', "post #$commentId on note #{$comment['note_id']}");
                    flash('success', $label . ($approved ? ' approved.' : ' rejected.'));
                }
            }
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $s = db()->prepare("SELECT * FROM notes WHERE id=? AND status='pending'"); $s->execute([$id]); $n = $s->fetch();
            if (!$n) flash('warning', 'That note is no longer pending.');
            elseif ($act === 'approve') {
                db()->prepare("UPDATE notes SET status='approved', approved_at=NOW(), reject_reason=NULL WHERE id=?")->execute([$id]);
                $got = award_points((int)$n['user_id'], 10, 'Approved note upload', 'note', $id);
                notify((int)$n['user_id'], 'Note approved', 'Your note "' . $n['title'] . '" is now live.' . ($got ? ' You earned 10 points!' : ''));
                log_activity((int)$admin['id'], 'note_approve', "note #$id");
                flash('success', 'Note approved.');
            } elseif ($act === 'reject') {
                $reason = mb_substr(trim($_POST['reason'] ?? ''), 0, 250) ?: 'Did not meet guidelines.';
                db()->prepare("UPDATE notes SET status='rejected', reject_reason=? WHERE id=?")->execute([$reason, $id]);
                notify((int)$n['user_id'], 'Note rejected', 'Your note "' . $n['title'] . '" was rejected. Reason: ' . $reason);
                log_activity((int)$admin['id'], 'note_reject', "note #$id");
                flash('success', 'Note rejected.');
            }
        }
    }
    redirect('admin/approvals.php');
}
$rows = db()->query(NOTE_BASE . " WHERE n.status='pending' ORDER BY n.created_at ASC")->fetchAll();
$comments = db()->query("SELECT c.id,c.body,c.comment_type,c.created_at,n.id note_id,n.title note_title,n.status note_status,u.full_name contributor
  FROM note_comments c JOIN notes n ON n.id=c.note_id JOIN users u ON u.id=c.user_id
  WHERE c.status='pending' ORDER BY c.created_at ASC LIMIT 100")->fetchAll();
$pageTitle = 'Pending Approvals'; require __DIR__ . '/../includes/admin_header.php';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4"><h3 class="brand-grad mb-0">Review submissions</h3><a class="btn btn-outline-light btn-sm" href="<?= url('admin/dashboard.php') ?>">&larr; Dashboard</a></div>
<?php if (!$rows && !$comments): ?><div class="glass p-5 text-center text-muted-sn mb-4"><i class="bi bi-check2-all fs-1 d-block"></i>All caught up. Nothing is waiting for review.</div><?php endif; ?>
<section class="mb-5" aria-labelledby="pending-notes-title">
 <div class="d-flex align-items-center gap-2 mb-3"><h4 id="pending-notes-title" class="brand-grad mb-0">Pending notes</h4><span class="badge bg-secondary"><?= count($rows) ?></span></div>
 <?php if (!$rows): ?><p class="text-muted-sn">No notes are waiting for review.</p><?php endif; ?>
 <?php foreach ($rows as $n): ?><div class="glass p-3 mb-3"><div class="row g-3 align-items-center">
 <div class="col-lg-6"><h6 class="mb-1"><?= e($n['title']) ?></h6><div class="small text-muted-sn"><?= e($n['subject_name']) ?> · <?= e($n['semester_name']) ?> · by <?= e($n['contributor']) ?> · <?= format_size((int)$n['file_size']) ?></div>
  <div class="small text-muted-sn mt-1"><?= e($n['topic'] ?: 'Course subject not specified') ?><?php if (!empty($n['subject_code'])): ?> · Code: <?= e($n['subject_code']) ?><?php endif; ?><?php if (!empty($n['scheme_name'])): ?> · <?= e($n['scheme_name']) ?><?php endif; ?><?php if (!empty($n['admission_batch'])): ?> · Batch: <?= e($n['admission_batch']) ?><?php endif; ?></div>
  <div class="small mt-1"><?= e(mb_strimwidth($n['description'] ?? '', 0, 160, '...')) ?></div>
  <a class="btn btn-outline-light btn-sm mt-2" target="_blank" href="<?= url('preview.php?type=note&id='.$n['id']) ?>"><i class="bi bi-eye"></i> Review file</a></div>
 <div class="col-lg-6"><form method="post" class="d-flex flex-wrap gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $n['id'] ?>">
  <button name="action" value="approve" class="btn btn-success btn-sm"><i class="bi bi-check-lg"></i> Approve</button>
  <input class="form-control form-control-sm w-auto flex-grow-1" name="reason" placeholder="Rejection reason (optional)" maxlength="250">
  <button name="action" value="reject" class="btn btn-danger btn-sm" onclick="return confirm('Reject this note?')"><i class="bi bi-x-lg"></i> Reject</button></form></div>
</div></div><?php endforeach; ?>
</section>
<section id="comments" aria-labelledby="pending-comments-title">
 <div class="d-flex align-items-center gap-2 mb-3"><h4 id="pending-comments-title" class="brand-grad mb-0">Pending comments &amp; solutions</h4><span class="badge bg-secondary"><?= count($comments) ?></span></div>
 <?php if (!$comments): ?><p class="text-muted-sn">No comments or solutions are waiting for review.</p><?php endif; ?>
 <?php foreach ($comments as $comment): ?>
  <article class="glass p-3 mb-3">
   <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
    <div><h6 class="mb-1"><?= e($comment['note_title']) ?></h6><span class="small text-muted-sn">By <?= e($comment['contributor']) ?> · <?= e(date('d M Y, H:i', strtotime($comment['created_at']))) ?></span></div>
    <span class="badge <?= $comment['comment_type'] === 'solution' ? 'bg-success' : 'bg-secondary' ?>"><?= $comment['comment_type'] === 'solution' ? 'Solution' : 'Comment' ?></span>
   </div>
   <div class="mb-3"><?= nl2br(e($comment['body'])) ?></div>
   <?php if ($comment['note_status'] !== 'approved'): ?><p class="small text-warning mb-2">The note is not currently public; this post cannot be approved.</p><?php endif; ?>
   <form method="post" class="d-flex flex-wrap gap-2"><?= csrf_field() ?><input type="hidden" name="comment_id" value="<?= (int)$comment['id'] ?>">
    <?php if ($comment['note_status'] === 'approved'): ?><button name="action" value="approve_comment" class="btn btn-success btn-sm"><i class="bi bi-check-lg"></i> Approve</button><?php endif; ?>
    <button name="action" value="reject_comment" class="btn btn-outline-danger btn-sm" onclick="return confirm('Reject this post?')"><i class="bi bi-x-lg"></i> Reject</button>
    <a class="btn btn-outline-light btn-sm" href="<?= url('note.php?id=' . (int)$comment['note_id']) ?>" target="_blank">View note</a>
   </form>
  </article>
 <?php endforeach; ?>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
