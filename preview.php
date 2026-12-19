<?php
require_once __DIR__ . '/includes/functions.php';
$type = ($_GET['type'] ?? 'note') === 'paper' ? 'paper' : 'note';
$r = load_resource($type, (int)($_GET['id'] ?? 0));
if (!$r || !can_access_resource($r)) { http_response_code(404); exit('Not found.'); }
$isPdf = resource_is_pdf($r);
$isImage = resource_is_image($r);
$startPage = 1; $csrfJs = '';
if ($type === 'note' && ($u = current_user())) {
    $sp = db()->prepare('SELECT last_page FROM recently_viewed WHERE user_id=? AND note_id=?'); $sp->execute([$u['id'], $r['id']]); $startPage = max(1, (int)$sp->fetchColumn());
    $csrfJs = csrf_token();
    db()->prepare('INSERT INTO recently_viewed (user_id,note_id) VALUES (?,?) ON DUPLICATE KEY UPDATE viewed_at=NOW()')->execute([$u['id'], $r['id']]);
}
if ($type === 'note') db()->prepare('UPDATE notes SET view_count=view_count+1 WHERE id=?')->execute([$r['id']]);
$pageTitle = 'Preview: ' . $r['title'];
$extraScripts = $isPdf ? ['https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js', url('assets/js/pdf-viewer.js')] : [];
require 'includes/header.php';
?>
<?php if ($isPdf): ?>
<div class="glass p-3" id="pdfApp" data-src="<?= url('stream.php?type='.$type.'&id='.(int)$r['id']) ?>" data-worker="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js" data-start="<?= $startPage ?>" data-csrf="<?= e($csrfJs) ?>" data-id="<?= (int)$r['id'] ?>" data-progress="<?= e(url('api/progress.php')) ?>">
  <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <h5 class="mb-0 me-auto"><?= e($r['title']) ?></h5>
    <button class="btn btn-outline-light btn-sm" id="prev" aria-label="Previous page"><i class="bi bi-chevron-left"></i></button>
    <span class="small">Page <span id="pg">1</span> / <span id="pc">-</span></span>
    <button class="btn btn-outline-light btn-sm" id="next" aria-label="Next page"><i class="bi bi-chevron-right"></i></button>
    <button class="btn btn-outline-light btn-sm" id="zout" aria-label="Zoom out"><i class="bi bi-zoom-out"></i></button>
    <button class="btn btn-outline-light btn-sm" id="zin" aria-label="Zoom in"><i class="bi bi-zoom-in"></i></button>
    <button class="btn btn-outline-light btn-sm" id="full" aria-label="Fullscreen"><i class="bi bi-fullscreen"></i></button>
    <a class="btn btn-grad btn-sm" href="<?= url(is_logged_in() ? 'download.php?type='.$type.'&id='.(int)$r['id'] : 'login.php') ?>"><i class="bi bi-download"></i> <?= is_logged_in() ? 'Download' : 'Log in to download' ?></a>
  </div>
  <div class="pdf-wrap" id="wrap"><div id="msg" class="text-muted-sn p-5"><span class="spinner-border spinner-border-sm"></span> Loading PDF...</div><canvas id="cv" class="d-none"></canvas></div>
</div>
<?php elseif ($isImage): ?>
<div class="glass p-3">
 <div class="d-flex flex-wrap align-items-center gap-2 mb-3"><h5 class="mb-0 me-auto"><?= e($r['title']) ?></h5><a class="btn btn-grad btn-sm" href="<?= url(is_logged_in() ? 'download.php?type='.$type.'&id='.(int)$r['id'] : 'login.php') ?>"><i class="bi bi-download"></i> <?= is_logged_in() ? 'Download' : 'Log in to download' ?></a></div>
 <div class="text-center"><img class="img-fluid rounded" style="max-height:80vh" src="<?= url('stream.php?type='.$type.'&id='.(int)$r['id']) ?>" alt="<?= e($r['title']) ?>"></div>
</div>
<?php else: ?>
<div class="glass p-4">
 <h5><?= e($r['title']) ?></h5>
 <p class="text-muted-sn">Preview is not available for this file type. Download the file to open it.</p>
 <a class="btn btn-grad" href="<?= url(is_logged_in() ? 'download.php?type='.$type.'&id='.(int)$r['id'] : 'login.php') ?>"><i class="bi bi-download"></i> <?= is_logged_in() ? 'Download file' : 'Log in to download' ?></a>
</div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
