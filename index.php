<?php
require_once __DIR__ . '/includes/functions.php';
$pdo = db();
$stats = [
  ['Registered Students', (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn(), 'bi-people'],
  ['Available Notes', (int)$pdo->query("SELECT COUNT(*) FROM notes WHERE status='approved'")->fetchColumn(), 'bi-journal-text'],
  ['Total Downloads', (int)$pdo->query("SELECT COUNT(*) FROM downloads")->fetchColumn(), 'bi-download'],
  ['Subjects', (int)$pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn(), 'bi-collection'],
];
$subjects = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM notes n WHERE n.subject_id=s.id AND n.status='approved') cnt FROM subjects s ORDER BY s.name")->fetchAll();
$trending = $pdo->query("SELECT n.*, s.name AS subject_name, s.icon AS subject_icon, sem.name AS semester_name, u.full_name AS contributor,
  (SELECT COUNT(*) FROM downloads d WHERE d.note_id=n.id AND d.downloaded_at > NOW() - INTERVAL 30 DAY) AS recent
  FROM notes n JOIN subjects s ON s.id=n.subject_id JOIN semesters sem ON sem.id=n.semester_id JOIN users u ON u.id=n.user_id
  WHERE n.status='approved' ORDER BY recent DESC, n.download_count DESC, n.id DESC LIMIT 6")->fetchAll();
$latest = $pdo->query(NOTE_BASE . " WHERE n.status='approved' ORDER BY n.approved_at DESC LIMIT 6")->fetchAll();
$papers = $pdo->query("SELECT p.*, s.name subject_name, sem.name semester_name FROM previous_year_papers p JOIN subjects s ON s.id=p.subject_id JOIN semesters sem ON sem.id=p.semester_id WHERE p.status='approved' ORDER BY p.approved_at DESC LIMIT 6")->fetchAll();
$pageTitle = 'Home';
require 'includes/header.php';
?>
<section class="home-hero">
  <p class="home-eyebrow">A shared library for better study</p>
  <h1>A clearer path to<br><span>better learning.</span></h1>
  <p class="home-hero-copy">Find clear notes, practise with past papers, and share what you know — all in one calm place.</p>
  <div class="home-actions">
    <a class="btn btn-grad" href="<?= url('notes.php') ?>">Explore the library <i class="bi bi-arrow-up-right"></i></a>
    <a class="home-secondary-link" href="<?= url(is_logged_in() ? 'upload.php' : 'register.php') ?>"><?= is_logged_in() ? 'Share your notes' : 'Create an account' ?> <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="home-stats">
    <?php foreach ($stats as [$label,$value]): ?>
    <div class="home-stat"><span class="home-stat-value"><?= number_format($value) ?></span><span class="home-stat-label"><?= e($label) ?></span></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="home-intro">
  <p class="home-eyebrow">Made for the way students learn</p>
  <h2>Everything in its place.<br><span>More time for understanding.</span></h2>
  <p class="text-muted-sn">A thoughtful home for course notes, exam papers, and the ideas that make them easier to learn.</p>
</section>

<section class="home-features" aria-label="SmartNotes features">
  <article class="home-feature">
    <div class="home-visual home-visual-library" aria-hidden="true">
      <div class="visual-label">STUDY LIBRARY <span>01 / 03</span></div>
      <div class="visual-list">
        <div class="visual-resource"><span class="visual-icon"><i class="bi bi-journal-text"></i></span><span><strong>Data Structures</strong><small>Computer Science · Sem 3</small></span><i class="bi bi-arrow-up-right visual-arrow"></i></div>
        <div class="visual-resource"><span class="visual-icon"><i class="bi bi-file-earmark-pdf"></i></span><span><strong>Database Systems</strong><small>Information Technology · Sem 4</small></span><i class="bi bi-arrow-up-right visual-arrow"></i></div>
        <div class="visual-resource"><span class="visual-icon"><i class="bi bi-card-text"></i></span><span><strong>Operating Systems</strong><small>Computer Science · Sem 5</small></span><i class="bi bi-arrow-up-right visual-arrow"></i></div>
      </div>
    </div>
    <div class="home-feature-copy">
      <p class="home-eyebrow">01 / Find your focus</p>
      <h2>Good notes make<br>the next step easier.</h2>
      <p>Browse shared study material by subject and semester. Preview a note first, then save the resources that help you most.</p>
      <a class="home-text-link" href="<?= url('notes.php') ?>">Browse study notes <i class="bi bi-arrow-right"></i></a>
    </div>
  </article>

  <article class="home-feature">
    <div class="home-visual home-visual-papers" aria-hidden="true">
      <div class="visual-label">PAST PAPERS <span>02 / 03</span></div>
      <div class="paper-stack">
        <div class="paper-sheet paper-sheet-back"></div>
        <div class="paper-sheet">
          <div class="paper-mark"><i class="bi bi-mortarboard"></i><span>SMARTNOTES</span></div>
          <div class="paper-lines"><i></i><i></i><i></i></div>
          <div class="paper-question"><b>01</b><span>Review the key concepts<br>before your next exam.</span></div>
          <div class="paper-lines paper-lines-short"><i></i><i></i></div>
          <span class="paper-stamp">REVISION</span>
        </div>
      </div>
    </div>
    <div class="home-feature-copy">
      <p class="home-eyebrow">02 / Prepare with purpose</p>
      <h2>Use past papers<br>with purpose.</h2>
      <p>Use previous-year papers to understand exam formats, revisit important topics, and make revision feel more deliberate.</p>
      <a class="home-text-link" href="<?= url('papers.php') ?>">Explore past papers <i class="bi bi-arrow-right"></i></a>
    </div>
  </article>

  <article class="home-feature">
    <div class="home-visual home-visual-share" aria-hidden="true">
      <div class="visual-label">COMMUNITY CONTRIBUTIONS <span>03 / 03</span></div>
      <div class="share-card">
        <div class="share-card-icon"><i class="bi bi-cloud-arrow-up"></i></div>
        <div class="share-card-copy"><strong>Share what you know</strong><small>Your notes can help someone else.</small></div>
        <span class="share-card-status"><i class="bi bi-check2"></i> Reviewed</span>
        <div class="share-progress"><span></span></div>
      </div>
      <div class="share-orbit share-orbit-one"></div><div class="share-orbit share-orbit-two"></div>
    </div>
    <div class="home-feature-copy">
      <p class="home-eyebrow">03 / Learn together</p>
      <h2>One useful note<br>can go a long way.</h2>
      <p>Share your own study material with the community. Every upload is reviewed before it joins the library.</p>
      <a class="home-text-link" href="<?= url(is_logged_in() ? 'upload.php' : 'register.php') ?>">Contribute to SmartNotes <i class="bi bi-arrow-right"></i></a>
    </div>
  </article>
</section>

<section id="subjects" class="home-section">
  <div class="home-section-heading">
    <div><p class="home-eyebrow">Start somewhere</p><h2>Choose your subject.</h2></div>
    <a class="home-text-link" href="<?= url('notes.php') ?>">All study notes <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="row g-3">
    <?php foreach ($subjects as $s): ?>
    <div class="col-12 col-sm-6 col-lg-3"><a class="subject-tile" href="<?= url('notes.php?subject=' . (int)$s['id']) ?>">
      <span class="subject-icon"><i class="bi <?= e($s['icon']) ?>"></i></span>
      <span class="subject-details"><strong><?= e($s['name']) ?></strong><small><?= (int)$s['cnt'] ?> approved notes</small></span>
      <i class="bi bi-arrow-up-right subject-arrow"></i>
    </a></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="home-section">
  <div class="home-section-heading">
    <div><p class="home-eyebrow">Popular this month</p><h2>Notes students return to.</h2></div>
    <a class="home-text-link" href="<?= url('notes.php') ?>">Explore all notes <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="row g-3">
    <?php foreach ($trending as $n) echo note_card($n); if (!$trending) echo empty_state('bi-graph-up', 'Approved notes will appear here as students start sharing.'); ?>
  </div>
</section>

<section class="home-section">
  <div class="home-section-heading">
    <div><p class="home-eyebrow">Recently approved</p><h2>Fresh from the library.</h2></div>
  </div>
  <div class="row g-3">
    <?php foreach ($latest as $n) echo note_card($n); if (!$latest) echo empty_state('bi-journal', 'The newest approved notes will show up here.'); ?>
  </div>
</section>

<section class="home-section">
  <div class="home-section-heading">
    <div><p class="home-eyebrow">Revision, organised</p><h2>Previous-year papers.</h2></div>
    <a class="home-text-link" href="<?= url('papers.php') ?>">Browse all papers <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="row g-3">
    <?php foreach ($papers as $p): ?>
    <div class="col-md-6 col-lg-4"><article class="paper-tile">
      <span class="paper-tile-icon"><i class="bi bi-file-earmark-text"></i></span>
      <div class="paper-tile-content"><h3><?= e($p['title']) ?></h3>
        <p><?= e($p['subject_name']) ?> <span>·</span> <?= e($p['semester_name']) ?></p>
        <div class="paper-tile-meta"><span><?= (int)$p['exam_year'] ?></span><span><?= e($p['exam_type']) ?></span>
          <a href="<?= url('preview.php?type=paper&id=' . (int)$p['id']) ?>">Preview <i class="bi bi-arrow-up-right"></i></a></div>
      </div>
    </article></div>
    <?php endforeach; ?>
    <?php if (!$papers): ?><div class="col-12"><?= empty_state('bi-file-earmark-text', 'Approved question papers will appear here.') ?></div><?php endif; ?>
  </div>
</section>

<section class="home-ai">
  <div><p class="home-eyebrow">Optional study tools</p><h2>Make room for<br>the “why”.</h2>
    <p>Turn course material into summaries, practice questions, and explanations with the optional AI study assistant.</p>
    <a class="home-text-link" href="<?= url('ai-assistant.php') ?>">Explore AI tools <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="home-ai-tools" aria-hidden="true">
    <span><i class="bi bi-card-text"></i> Summaries</span><span><i class="bi bi-ui-radios"></i> Practice questions</span>
    <span><i class="bi bi-lightbulb"></i> Explanations</span><span><i class="bi bi-chat-dots"></i> Study chat</span>
  </div>
</section>

<section class="home-cta text-center">
  <p class="home-eyebrow">Your next study session starts here</p>
  <h2>Learn more.<br><span>Share what works.</span></h2>
  <div class="home-actions justify-content-center">
    <a class="btn btn-grad" href="<?= url('register.php') ?>">Create your free account <i class="bi bi-arrow-up-right"></i></a>
    <a class="home-secondary-link" href="<?= url('notes.php') ?>">Explore the library <i class="bi bi-arrow-right"></i></a>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
