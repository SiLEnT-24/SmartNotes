<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
if ($user['role'] === 'admin') redirect('admin/dashboard.php');
$id = (int)$user['id'];
$statsQuery = db()->prepare("SELECT COUNT(*) AS notes_uploaded,
  COALESCE(SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END),0) AS approved_notes,
  COALESCE(SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END),0) AS pending_notes,
  COALESCE(SUM(download_count),0) AS note_downloads
  FROM notes WHERE user_id=?");
$statsQuery->execute([$id]);
$stats = $statsQuery->fetch();
$cards = [
  ['Notes uploaded', (int)$stats['notes_uploaded'], 'bi-cloud-arrow-up', 'Your contributions'],
  ['Approved notes', (int)$stats['approved_notes'], 'bi-check-circle', 'Available in the library'],
  ['Awaiting review', (int)$stats['pending_notes'], 'bi-hourglass-split', 'Being reviewed'],
  ['Downloads', (int)$stats['note_downloads'], 'bi-download', 'Across your notes'],
  ['Contribution points', (int)$user['points'], 'bi-trophy', 'Earned by sharing'],
];
$rv = db()->prepare('SELECT n.id,n.title,s.name subject_name,rv.viewed_at FROM recently_viewed rv JOIN notes n ON n.id=rv.note_id JOIN subjects s ON s.id=n.subject_id WHERE rv.user_id=? AND n.status="approved" ORDER BY rv.viewed_at DESC LIMIT 5');
$rv->execute([$id]); $recent = $rv->fetchAll();
$trending = db()->query("SELECT n.*, s.name AS subject_name, s.icon AS subject_icon, sem.name AS semester_name, u.full_name AS contributor,
  (SELECT COUNT(*) FROM downloads d WHERE d.note_id=n.id AND d.downloaded_at > NOW() - INTERVAL 30 DAY) AS recent
  FROM notes n JOIN subjects s ON s.id=n.subject_id JOIN semesters sem ON sem.id=n.semester_id JOIN users u ON u.id=n.user_id
  WHERE n.status='approved' ORDER BY recent DESC, n.download_count DESC, n.id DESC LIMIT 3")->fetchAll();
$pageTitle = 'Dashboard'; require 'includes/dash_header.php';
?>
<div class="dashboard-page">
  <section class="dashboard-welcome mb-4" aria-labelledby="dashboard-title">
    <div>
      <p class="dashboard-eyebrow">Your study space</p>
      <h1 id="dashboard-title">Welcome back, <?= e($user['full_name']) ?></h1>
      <p>Pick up where you left off or add something useful to the study library.</p>
    </div>
    <div class="dashboard-welcome-actions">
      <a class="btn btn-grad" href="<?= url('upload.php') ?>"><i class="bi bi-cloud-arrow-up"></i> Upload notes</a>
      <a class="btn btn-outline-light" href="<?= url('upload-paper.php') ?>"><i class="bi bi-file-earmark-arrow-up"></i> Upload a paper</a>
    </div>
  </section>

  <section class="dashboard-metrics mb-4" aria-label="Your contribution summary">
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3">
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

  <div class="row g-3 mb-5">
    <div class="col-lg-7">
      <section class="dashboard-panel h-100" aria-labelledby="recent-title">
        <div class="dashboard-panel-heading">
          <div>
            <p class="dashboard-eyebrow">Continue learning</p>
            <h2 id="recent-title">Recently viewed</h2>
          </div>
          <a class="dashboard-panel-link" href="<?= url('history.php') ?>">View history <i class="bi bi-arrow-right"></i></a>
        </div>
        <?php if ($recent): ?>
          <ul class="dashboard-recent-list">
            <?php foreach ($recent as $r): $previewUrl = url('preview.php?type=note&id=' . (int)$r['id']); ?>
              <li class="dashboard-recent-item">
                <span class="dashboard-recent-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                <div class="dashboard-recent-copy">
                  <a href="<?= $previewUrl ?>"><?= e($r['title']) ?></a>
                  <span><?= e($r['subject_name']) ?> · <time datetime="<?= e(date('c', strtotime($r['viewed_at']))) ?>">Viewed <?= e(date('d M, H:i', strtotime($r['viewed_at']))) ?></time></span>
                </div>
                <a class="dashboard-continue" href="<?= $previewUrl ?>" aria-label="Continue reading <?= e($r['title']) ?>">Continue <i class="bi bi-arrow-up-right"></i></a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="dashboard-empty">
            <span class="dashboard-empty-icon" aria-hidden="true"><i class="bi bi-book"></i></span>
            <div>
              <h3>No recently viewed notes</h3>
              <p>Explore the library and your latest previews will appear here.</p>
              <a class="dashboard-panel-link" href="<?= url('notes.php') ?>">Browse study notes <i class="bi bi-arrow-right"></i></a>
            </div>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <div class="col-lg-5">
      <section class="dashboard-panel h-100" aria-labelledby="actions-title">
        <div class="dashboard-panel-heading">
          <div>
            <p class="dashboard-eyebrow">Your shortcuts</p>
            <h2 id="actions-title">Quick actions</h2>
          </div>
        </div>
        <div class="dashboard-actions-list">
          <a class="dashboard-action" href="<?= url('my-uploads.php') ?>">
            <span class="dashboard-action-icon" aria-hidden="true"><i class="bi bi-folder2-open"></i></span>
            <span><strong>My uploads</strong><small>Check review status and downloads</small></span>
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
          </a>
          <a class="dashboard-action" href="<?= url('favorites.php') ?>">
            <span class="dashboard-action-icon" aria-hidden="true"><i class="bi bi-heart"></i></span>
            <span><strong>Saved notes</strong><small>Return to your favorite resources</small></span>
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
          </a>
          <a class="dashboard-action" href="<?= url('points.php') ?>">
            <span class="dashboard-action-icon" aria-hidden="true"><i class="bi bi-award"></i></span>
            <span><strong>Contribution points</strong><small>See your progress and badges</small></span>
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
          </a>
        </div>
      </section>
    </div>
  </div>

  <section class="dashboard-trending mb-4" aria-labelledby="trending-title">
    <div class="dashboard-panel-heading mb-3">
      <div>
        <p class="dashboard-eyebrow">Picked by the community</p>
        <h2 id="trending-title">Trending study notes</h2>
        <p class="dashboard-section-copy">Popular resources to help you keep moving.</p>
      </div>
      <a class="dashboard-panel-link" href="<?= url('notes.php') ?>">Explore all notes <i class="bi bi-arrow-right"></i></a>
    </div>
    <?php if ($trending): ?>
      <div class="row g-3 dashboard-note-grid"><?php foreach ($trending as $n) echo note_card($n); ?></div>
    <?php else: ?>
      <div class="dashboard-empty dashboard-empty-wide">
        <span class="dashboard-empty-icon" aria-hidden="true"><i class="bi bi-graph-up-arrow"></i></span>
        <div>
          <h3>Popular notes will show up here</h3>
          <p>Browse approved study notes while the community library grows.</p>
          <a class="dashboard-panel-link" href="<?= url('notes.php') ?>">Explore study notes <i class="bi bi-arrow-right"></i></a>
        </div>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php require 'includes/dash_footer.php'; ?>
