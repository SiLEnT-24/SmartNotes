<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_admin();
$c = fn($sql) => (int)db()->query($sql)->fetchColumn();
$pendingNotes = $c("SELECT COUNT(*) FROM notes WHERE status='pending'");
$pendingPapers = $c("SELECT COUNT(*) FROM previous_year_papers WHERE status='pending'");
$pendingComments = $c("SELECT COUNT(*) FROM note_comments WHERE status='pending'");
$cards = [
 ['Student accounts',$c("SELECT COUNT(*) FROM users WHERE role='student'"),'bi-people','Registered learners'],
 ['Total notes',$c('SELECT COUNT(*) FROM notes'),'bi-journal-text','All review statuses'],
 ['Pending notes',$pendingNotes,'bi-hourglass-split','Need your review'],
 ['Pending comments',$pendingComments,'bi-chat-left-text','Comments and solutions'],
 ['Approved notes',$c("SELECT COUNT(*) FROM notes WHERE status='approved'"),'bi-check-circle','Available to students'],
 ['Rejected notes',$c("SELECT COUNT(*) FROM notes WHERE status='rejected'"),'bi-x-circle','Not in the library'],
 ['Downloads',$c('SELECT COUNT(*) FROM downloads'),'bi-download','All-time activity'],
 ['Question papers',$c('SELECT COUNT(*) FROM previous_year_papers'),'bi-file-earmark-text','All review statuses'],
];
$logs = db()->query('SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 10')->fetchAll();
$pageTitle = 'Admin Dashboard'; require __DIR__ . '/../includes/admin_header.php';
?>
<div class="dashboard-page">
  <section class="dashboard-welcome mb-4" aria-labelledby="admin-dashboard-title">
    <div>
      <p class="dashboard-eyebrow">Admin overview</p>
      <h1 id="admin-dashboard-title">Welcome, <?= e($admin['full_name']) ?></h1>
      <p>Review shared resources and keep the SmartNotes library organized.</p>
    </div>
    <div class="dashboard-welcome-actions">
      <a class="btn btn-grad" href="<?= url('admin/approvals.php') ?>"><i class="bi bi-hourglass-split"></i> Review notes <span class="badge rounded-pill bg-dark"><?= number_format($pendingNotes) ?></span></a>
      <a class="btn btn-outline-light" href="<?= url('admin/approvals.php#comments') ?>"><i class="bi bi-chat-left-text"></i> Review discussions <span class="badge rounded-pill bg-secondary"><?= number_format($pendingComments) ?></span></a>
      <a class="btn btn-outline-light" href="<?= url('admin/papers.php') ?>"><i class="bi bi-file-earmark-text"></i> Review papers <span class="badge rounded-pill bg-secondary"><?= number_format($pendingPapers) ?></span></a>
    </div>
  </section>

  <section class="dashboard-metrics mb-4" aria-label="SmartNotes activity summary">
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-3">
      <?php foreach ($cards as [$label, $value, $icon, $caption]): ?>
        <div class="col">
          <article class="dashboard-stat">
            <span class="dashboard-stat-icon" aria-hidden="true"><i class="bi <?= e($icon) ?>"></i></span>
            <div class="dashboard-stat-value"><?= number_format($value) ?></div>
            <h2 class="dashboard-stat-label"><?= e($label) ?></h2>
            <p class="dashboard-stat-caption"><?= e($caption) ?></p>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="dashboard-panel" aria-labelledby="activity-title">
    <div class="dashboard-panel-heading">
      <div>
        <p class="dashboard-eyebrow">Latest updates</p>
        <h2 id="activity-title">Recent activity</h2>
      </div>
      <span class="text-muted-sn small">Last 10 events</span>
    </div>
    <?php if ($logs): ?>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th scope="col">When</th><th scope="col">User</th><th scope="col">Activity</th><th scope="col">Details</th></tr></thead>
          <tbody>
            <?php foreach ($logs as $log): ?>
              <tr>
                <td class="text-nowrap"><?= e(date('d M Y, H:i', strtotime($log['created_at']))) ?></td>
                <td><?= e($log['full_name'] ?? 'System') ?></td>
                <td><?= e(ucwords(str_replace(['_', '-'], ' ', $log['action']))) ?></td>
                <td><?= $log['details'] !== '' ? e($log['details']) : '<span class="text-muted-sn">No extra details</span>' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="dashboard-empty">
        <span class="dashboard-empty-icon" aria-hidden="true"><i class="bi bi-activity"></i></span>
        <div>
          <h3>No activity yet</h3>
          <p>Updates will appear here as students and admins use the library.</p>
        </div>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
