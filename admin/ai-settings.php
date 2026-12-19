<?php
require_once __DIR__ . '/../config/ai.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    set_setting('ai_enabled', isset($_POST['enabled']) ? '1' : '0'); log_activity((int)$admin['id'], 'ai_setting', isset($_POST['enabled']) ? 'on' : 'off');
    flash('success', 'AI settings saved.'); redirect('admin/ai-settings.php');
}
$usage = db()->query('SELECT feature, COUNT(*) c FROM ai_history GROUP BY feature')->fetchAll(PDO::FETCH_KEY_PAIR);
$pageTitle = 'AI Settings'; require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="brand-grad mb-3">AI Settings</h3>
<div class="glass p-4 mb-3"><p>Provider: <strong><?= e(ai_provider()) ?></strong> · API key: <?= ai_configured() ? '<span class="badge bg-success">configured</span>' : '<span class="badge bg-warning text-dark">missing</span>' ?>
 <span class="small text-muted-sn d-block mt-1">Keys are set in the <code>.env</code> file on the server and are never shown in the browser.</span></p>
<form method="post"><?= csrf_field() ?><div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="enabled" id="en" <?= get_setting('ai_enabled', '1') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="en">Enable AI features for students</label></div><button class="btn btn-grad">Save</button></form></div>
<div class="glass p-3"><h6>Usage so far</h6><?php if ($usage) foreach ($usage as $f => $c) echo '<span class="badge bg-secondary me-2">'.e($f).': '.(int)$c.'</span>'; else echo '<span class="text-muted-sn">No AI requests yet.</span>'; ?>
<p class="small text-muted-sn mt-3 mb-0">Free tiers have per-minute and daily limits set by Google/OpenRouter and may change; check their pricing pages. SmartNotes also limits each student to 5 requests per minute.</p></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
