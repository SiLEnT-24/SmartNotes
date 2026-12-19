<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$days = []; for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
foreach (db()->query('SELECT DATE(downloaded_at) d, COUNT(*) c FROM downloads WHERE downloaded_at >= CURDATE() - INTERVAL 13 DAY GROUP BY d')->fetchAll() as $r) $days[$r['d']] = (int)$r['c'];
$subj = db()->query("SELECT s.name, COUNT(n.id) c FROM subjects s LEFT JOIN notes n ON n.subject_id=s.id AND n.status='approved' GROUP BY s.id ORDER BY c DESC")->fetchAll();
$stat = db()->query('SELECT status, COUNT(*) c FROM notes GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$top = db()->query("SELECT title, download_count FROM notes WHERE status='approved' ORDER BY download_count DESC LIMIT 5")->fetchAll();
$data = ['days' => array_keys($days), 'dl' => array_values($days), 'subjects' => array_column($subj, 'name'), 'counts' => array_map('intval', array_column($subj, 'c')),
         'status' => [(int)($stat['pending'] ?? 0), (int)($stat['approved'] ?? 0), (int)($stat['rejected'] ?? 0)]];
$extraScripts = ['https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js', url('assets/js/analytics.js')];
$pageTitle = 'Analytics'; require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="brand-grad mb-3">Analytics</h3>
<script type="application/json" id="chartData"><?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<div class="row g-3"><div class="col-lg-8"><div class="glass p-3"><h6>Downloads – last 14 days</h6><canvas id="c1" height="120"></canvas></div></div>
<div class="col-lg-4"><div class="glass p-3"><h6>Notes by status</h6><canvas id="c3"></canvas></div></div>
<div class="col-lg-8"><div class="glass p-3"><h6>Approved notes per subject</h6><canvas id="c2" height="120"></canvas></div></div>
<div class="col-lg-4"><div class="glass p-3"><h6>Most downloaded</h6><?php if ($top) { echo '<ol class="mb-0 small">'; foreach ($top as $t) echo '<li>'.e($t['title']).' <span class="text-muted-sn">('.(int)$t['download_count'].')</span></li>'; echo '</ol>'; } else echo '<p class="text-muted-sn mb-0">No downloads yet.</p>'; ?></div></div></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
