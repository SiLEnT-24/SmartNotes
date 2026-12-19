<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) flash('danger', 'Session expired.');
    else {
        $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
        $s = db()->prepare('SELECT * FROM previous_year_papers WHERE id=?'); $s->execute([$id]); $p = $s->fetch();
        if ($p && $act === 'approve' && $p['status'] === 'pending') {
            db()->prepare("UPDATE previous_year_papers SET status='approved', approved_at=NOW(), reject_reason=NULL WHERE id=?")->execute([$id]);
            $got = award_points((int)$p['user_id'], 15, 'Approved question paper', 'paper', $id);
            notify((int)$p['user_id'], 'Paper approved', 'Your paper "' . $p['title'] . '" is now live.' . ($got ? ' You earned 15 points!' : ''));
            log_activity((int)$admin['id'], 'paper_approve', "paper #$id"); flash('success', 'Paper approved.');
        } elseif ($p && $act === 'reject' && $p['status'] === 'pending') {
            $reason = mb_substr(trim($_POST['reason'] ?? ''), 0, 250) ?: 'Did not meet guidelines.';
            db()->prepare("UPDATE previous_year_papers SET status='rejected', reject_reason=? WHERE id=?")->execute([$reason, $id]);
            notify((int)$p['user_id'], 'Paper rejected', 'Your paper "' . $p['title'] . '" was rejected. Reason: ' . $reason);
            log_activity((int)$admin['id'], 'paper_reject', "paper #$id"); flash('success', 'Paper rejected.');
        } elseif ($p && $act === 'delete') {
            db()->prepare('DELETE FROM previous_year_papers WHERE id=?')->execute([$id]);
            $fileRemoved = delete_uploaded_file('papers', $p['stored_name']);
            log_activity((int)$admin['id'], 'paper_delete', "paper #$id");
            flash($fileRemoved ? 'success' : 'warning', $fileRemoved ? 'Paper deleted.' : 'Paper deleted, but its file could not be removed. Check the server log.');
        }
    }
    redirect('admin/papers.php');
}
$rows = db()->query('SELECT p.*, s.name subject_name, sem.name semester_name, u.full_name FROM previous_year_papers p JOIN subjects s ON s.id=p.subject_id JOIN semesters sem ON sem.id=p.semester_id JOIN users u ON u.id=p.user_id ORDER BY FIELD(p.status,"pending","approved","rejected"), p.id DESC LIMIT 100')->fetchAll();
$pageTitle = 'Manage Papers'; require __DIR__ . '/../includes/admin_header.php';
?>
<div class="d-flex justify-content-between mb-3"><h3 class="brand-grad mb-0">Manage Previous Year Papers</h3><a class="btn btn-outline-light btn-sm" href="<?= url('admin/dashboard.php') ?>">&larr; Dashboard</a></div>
<?php if (!$rows): ?><div class="glass p-5 text-center text-muted-sn">No papers uploaded yet.</div><?php else: ?>
<div class="glass p-3 table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Paper</th><th>By</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr><td><?= e($p['title']) ?><div class="small text-muted-sn"><?= e($p['subject_name']) ?> · <?= e($p['semester_name']) ?> · <?= (int)$p['exam_year'] ?> · <?= e($p['exam_type']) ?></div></td>
<td><?= e($p['full_name']) ?></td><td><?= status_badge($p['status']) ?></td><td>
<form method="post" class="d-flex flex-wrap gap-1"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>">
<a class="btn btn-outline-light btn-sm" target="_blank" href="<?= url('preview.php?type=paper&id='.$p['id']) ?>"><i class="bi bi-eye"></i></a>
<?php if ($p['status']==='pending'): ?><button name="action" value="approve" class="btn btn-success btn-sm">Approve</button>
<input class="form-control form-control-sm w-auto" name="reason" placeholder="Reject reason" maxlength="250"><button name="action" value="reject" class="btn btn-danger btn-sm">Reject</button><?php endif; ?>
<button name="action" value="delete" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this paper permanently?')"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
