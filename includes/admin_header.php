<?php require __DIR__ . '/header.php'; $cur = 'admin/' . basename($_SERVER['SCRIPT_NAME']); ?>
<div class="row g-4"><aside class="col-lg-3 d-none d-lg-block"><nav class="glass sidebar">
<?php foreach (admin_items() as [$f,$i,$l]) echo '<a href="'.url($f).'" class="'.($cur===$f?'active':'').'"><i class="bi '.$i.'"></i> '.e($l).'</a>'; ?>
<hr class="border-secondary"><a href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a></nav></aside>
<section class="col-lg-9">
<div class="d-lg-none mb-3 d-flex gap-2 overflow-auto pb-2"><?php foreach (admin_items() as [$f,$i,$l]) echo '<a class="btn btn-outline-light btn-sm text-nowrap" href="'.url($f).'">'.e($l).'</a>'; ?></div>
