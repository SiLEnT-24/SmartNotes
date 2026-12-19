<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!verify_csrf()) flash('danger', 'Session expired.');
    else {
        $s = db()->prepare("SELECT * FROM notes WHERE id=? AND user_id=? AND status IN ('pending','rejected')");
        $s->execute([(int)$_POST['id'], $user['id']]); $n = $s->fetch();
        if ($n) {
            db()->prepare('DELETE FROM notes WHERE id=?')->execute([$n['id']]);
            $fileRemoved = delete_uploaded_file('notes', $n['stored_name']);
            log_activity((int)$user['id'], 'note_delete', 'note #' . $n['id']);
            flash($fileRemoved ? 'success' : 'warning', $fileRemoved ? 'Upload deleted.' : 'Upload deleted, but its file could not be removed. Check the server log.');
        } else flash('warning', 'Only your pending or rejected uploads can be deleted.');
    }
    redirect('my-uploads.php');
}
$st = db()->prepare(NOTE_BASE . ' WHERE n.user_id=? ORDER BY n.created_at DESC'); $st->execute([$user['id']]); $rows = $st->fetchAll();
$pageTitle = 'My Uploads'; require 'includes/dash_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="brand-grad mb-0">My Uploads</h3><a class="btn btn-grad btn-sm" href="<?= url('upload.php') ?>">+ New Upload</a></div>
<?php if (!$rows): ?><div class="glass p-5 text-center text-muted-sn"><i class="bi bi-folder2-open fs-1 d-block"></i>You haven't uploaded anything yet.</div><?php else: ?>
<div class="glass p-3 table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Title</th><th>Subject</th><th>Status</th><th>Downloads</th><th>Date</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $n): ?><tr><td><?= e($n['title']) ?><?php if ($n['status']==='rejected' && $n['reject_reason']) echo '<div class="small text-danger">Reason: '.e($n['reject_reason']).'</div>'; ?></td>
 <td><?= e($n['subject_name']) ?></td><td><?= status_badge($n['status']) ?></td><td><?= (int)$n['download_count'] ?></td><td><?= e(date('d M Y', strtotime($n['created_at']))) ?></td>
 <td class="text-nowrap"><a class="btn btn-sm btn-outline-light" href="<?= url('preview.php?type=note&id='.$n['id']) ?>" title="Preview"><i class="bi bi-eye"></i></a>
  <a class="btn btn-sm btn-outline-light" href="<?= url('edit-note.php?id='.$n['id']) ?>" title="Edit"><i class="bi bi-pencil"></i></a>
  <?php if ($n['status'] !== 'approved'): ?><form method="post" class="d-inline" onsubmit="return confirm('Delete this upload permanently?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $n['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php require 'includes/dash_footer.php'; ?>
