<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$h = db()->prepare('SELECT * FROM contribution_points WHERE user_id=? ORDER BY id DESC LIMIT 50'); $h->execute([$user['id']]); $hist = $h->fetchAll();
$a = db()->prepare("SELECT COUNT(*) FROM notes WHERE user_id=? AND status='approved'"); $a->execute([$user['id']]);
$pts = (int)$user['points']; $badges = badges_for($pts, (int)$a->fetchColumn());
$pageTitle = 'Contribution Points'; require 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">Contribution Points</h3>
<div class="row g-3 mb-4"><div class="col-md-4"><div class="glass stat"><i class="bi bi-trophy fs-2 text-warning"></i><div class="num"><?= $pts ?></div><div class="small text-muted-sn">Total points</div></div></div>
<div class="col-md-8"><div class="glass p-3 h-100"><h6>Your badges</h6><?php foreach ($badges as [$l,$i]) echo '<span class="badge bg-primary fs-6 me-2 mb-2"><i class="bi '.$i.'"></i> '.e($l).'</span>'; ?>
<div class="small text-muted-sn">Earn points: approved note +10 · approved question paper +15.</div></div></div></div>
<div class="glass p-3"><h5>Points history</h5><?php if ($hist): ?><table class="table mb-0"><tbody><?php foreach ($hist as $r) echo '<tr><td>'.e($r['reason']).'</td><td class="text-success">+'.(int)$r['points'].'</td><td class="small text-muted-sn">'.e(date('d M Y', strtotime($r['created_at']))).'</td></tr>'; ?></tbody></table>
<?php else: ?><p class="text-muted-sn text-center py-3 mb-0">No points yet. Upload a note – once approved you earn 10 points!</p><?php endif; ?></div>
<?php require 'includes/dash_footer.php'; ?>
