</main>
<footer class="sn-nav mt-5 py-5">
  <div class="container"><div class="row g-4">
    <div class="col-lg-4"><h5 class="brand-grad"><i class="bi bi-journal-bookmark-fill"></i> SmartNotes</h5>
      <p class="text-muted-sn small">A free student-built library of notes, question papers and AI study tools.</p></div>
    <div class="col-6 col-lg-2"><h6>Quick Links</h6><ul class="list-unstyled small">
      <li><a href="<?= url('index.php') ?>">Home</a></li><li><a href="<?= url('notes.php') ?>">Explore Notes</a></li>
      <li><a href="<?= url('papers.php') ?>">Papers</a></li><li><a href="<?= url('about.php') ?>">About</a></li></ul></div>
    <div class="col-6 col-lg-2"><h6>Student Resources</h6><ul class="list-unstyled small">
      <li><a href="<?= url('upload.php') ?>">Upload Notes</a></li><li><a href="<?= url('register.php') ?>">Register</a></li>
      <li><a href="<?= url('login.php') ?>">Login</a></li></ul></div>
    <div class="col-lg-4"><h6>Contact</h6><p class="small text-muted-sn mb-1"><i class="bi bi-envelope"></i> support@smartnotes.local</p>
      <p class="small mb-0"><a href="<?= url('about.php#privacy') ?>">Privacy Policy</a> &middot; <a href="<?= url('about.php#terms') ?>">Terms &amp; Conditions</a></p></div>
  </div>
  <hr class="border-secondary"><p class="text-center text-muted-sn small mb-0">&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p></div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/js/main.js') ?>"></script>
<?php foreach (($extraScripts ?? []) as $src) echo '<script src="' . e($src) . '"></script>' . "\n"; ?>
</body></html>
