<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $s = db()->prepare("SELECT r.*, n.title, n.user_id owner FROM reports r JOIN notes n ON n.id=r.note_id WHERE r.id=? AND r.status='open'"); $s->execute([(int)$_POST['id']]); $r = $s->fetch();
    if ($r && ($_POST['action'] ?? '') === 'accept') {
        db()->prepare("UPDATE reports SET status='accepted' WHERE id=?")->execute([$r['id']]);
        db()->prepare("UPDATE notes SET status='rejected', reject_reason=? WHERE id=?")->execute(['Removed after a valid report: ' . $r['reason'], $r['note_id']]);
        award_points((int)$r['reporter_id'], 5, 'Helpful report accepted', 'report', (int)$r['id']);
        notify((int)$r['reporter_id'], 'Report accepted', 'Thanks! Your report on "' . $r['title'] . '" was accepted (+5 points).');
        notify((int)$r['owner'], 'Note removed', 'Your note "' . $r['title'] . '" was unpublished after a report: ' . $r['reason']);
        log_activity((int)$admin['id'], 'report_accept', 'report #' . $r['id']); flash('success', 'Report accepted; note unpublished.');
    } elseif ($r && ($_POST['action'] ?? '') === 'dismiss') {
        db()->prepare("UPDATE reports SET status='dismissed' WHERE id=?")->execute([$r['id']]); log_activity((int)$admin['id'], 'report_dismiss', 'report #' . $r['id']); flash('success', 'Report dismissed.');
    }
    redirect('admin/reports.php');
}
$rows = db()->query("SELECT r.*, n.title, u.full_name reporter FROM reports r JOIN notes n ON n.id=r.note_id JOIN users u ON u.id=r.reporter_id ORDER BY FIELD(r.status,'open','accepted','dismissed'), r.id DESC LIMIT 100")->fetchAll();
$pageTitle = 'Manage Reports'; require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="brand-grad mb-3">Reported Content</h3>
<?php if (!$rows) echo '<div class="glass p-5 text-center text-muted-sn">No reports submitted.</div>'; foreach ($rows as $r): ?>
<div class="glass p-3 mb-2"><div class="d-flex justify-content-between flex-wrap"><div><strong><?= e($r['title']) ?></strong> <span class="badge bg-<?= ['open'=>'warning text-dark','accepted'=>'success','dismissed'=>'secondary'][$r['status']] ?>"><?= e($r['status']) ?></span>
<div class="small text-muted-sn">Reason: <?= e($r['reason']) ?> · by <?= e($r['reporter']) ?> · <?= e(date('d M Y', strtotime($r['created_at']))) ?></div><div class="small"><?= e($r['details']) ?></div></div>
<?php if ($r['status']==='open'): ?><form method="post" class="d-flex gap-2 align-items-start"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
<a class="btn btn-outline-light btn-sm" target="_blank" href="<?= url('preview.php?type=note&id='.$r['note_id']) ?>">View</a>
<button name="action" value="accept" class="btn btn-danger btn-sm" onclick="return confirm('Accept report and unpublish the note?')">Accept</button><button name="action" value="dismiss" class="btn btn-secondary btn-sm">Dismiss</button></form><?php endif; ?></div></div>
<?php endforeach; require __DIR__ . '/../includes/admin_footer.php'; ?>
