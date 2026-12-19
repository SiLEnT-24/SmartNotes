<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
$rows = db()->query("SELECT u.id,u.full_name,u.points,(SELECT COUNT(*) FROM notes n WHERE n.user_id=u.id AND n.status='approved') approved FROM users u WHERE u.role='student' AND u.is_active=1 AND u.points>0 ORDER BY u.points DESC, u.id ASC LIMIT 20")->fetchAll();
$pageTitle = 'Leaderboard'; require 'includes/dash_header.php';
?>
<h3 class="brand-grad mb-3">Top Contributors</h3>
<div class="glass p-3"><?php if ($rows): ?><table class="table align-middle mb-0"><thead><tr><th>#</th><th>Student</th><th>Approved notes</th><th>Points</th><th>Badge</th></tr></thead><tbody>
<?php foreach ($rows as $i => $r): $b = badges_for((int)$r['points'], (int)$r['approved']); $top = end($b); ?>
<tr class="<?= $r['id']==$user['id'] ? 'table-active' : '' ?>"><td><?= $i < 3 ? ['🥇','🥈','🥉'][$i] : $i + 1 ?></td><td><?= e($r['full_name']) ?><?= $r['id']==$user['id'] ? ' <span class="badge bg-info text-dark">You</span>' : '' ?></td>
<td><?= (int)$r['approved'] ?></td><td><strong><?= (int)$r['points'] ?></strong></td><td><i class="bi <?= $top[1] ?>"></i> <?= e($top[0]) ?></td></tr><?php endforeach; ?></tbody></table>
<?php else: ?><p class="text-muted-sn text-center py-4 mb-0">No contributors yet. Be the first on the board!</p><?php endif; ?></div>
<?php require 'includes/dash_footer.php'; ?>
