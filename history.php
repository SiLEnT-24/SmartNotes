<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf() && ($_POST['action'] ?? '') === 'clear') {
    db()->prepare('DELETE FROM recently_viewed WHERE user_id=?')->execute([$user['id']]); flash('success', 'Viewing history cleared.'); redirect('history.php');
}
$v = db()->prepare("SELECT n.id,n.title,s.name subject_name,rv.viewed_at FROM recently_viewed rv JOIN notes n ON n.id=rv.note_id JOIN subjects s ON s.id=n.subject_id WHERE rv.user_id=? AND n.status='approved' ORDER BY rv.viewed_at DESC LIMIT 30"); $v->execute([$user['id']]); $views = $v->fetchAll();
$d = db()->prepare("SELECT d.downloaded_at, d.note_id, d.paper_id, COALESCE(n.title,p.title) title FROM downloads d LEFT JOIN notes n ON n.id=d.note_id LEFT JOIN previous_year_papers p ON p.id=d.paper_id WHERE d.user_id=? ORDER BY d.id DESC LIMIT 50"); $d->execute([$user['id']]); $dl = $d->fetchAll();
$pageTitle = 'History'; require 'includes/dash_header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="brand-grad mb-0">Recently Viewed</h3>
<?php if ($views): ?><form method="post" onsubmit="return confirm('Clear your viewing history?')"><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-outline-danger btn-sm">Clear history</button></form><?php endif; ?></div>
<div class="glass p-3 mb-4"><?php if ($views): ?><table class="table align-middle mb-0"><tbody><?php foreach ($views as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['subject_name']) ?></td><td class="small text-muted-sn"><?= e(date('d M Y, H:i', strtotime($r['viewed_at']))) ?></td>
<td><a class="btn btn-grad btn-sm" href="<?= url('preview.php?type=note&id='.$r['id']) ?>">Continue</a></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><p class="text-muted-sn text-center mb-0 py-3">No viewing history yet.</p><?php endif; ?></div>
<h3 class="brand-grad mb-3" id="downloads">Download History</h3>
<div class="glass p-3"><?php if ($dl): ?><table class="table mb-0"><tbody><?php foreach ($dl as $r): ?><tr><td><?= e($r['title'] ?? 'Removed item') ?></td><td><?= $r['paper_id'] ? 'Paper' : 'Note' ?></td><td class="small text-muted-sn"><?= e(date('d M Y, H:i', strtotime($r['downloaded_at']))) ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><p class="text-muted-sn text-center mb-0 py-3">You haven't downloaded anything yet.</p><?php endif; ?></div>
<?php require 'includes/dash_footer.php'; ?>
