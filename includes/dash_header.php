<?php require __DIR__ . '/header.php'; ?>
<div class="row g-4"><aside class="col-lg-3 d-none d-lg-block"><?php require __DIR__ . '/sidebar.php'; ?></aside>
<section class="col-lg-9">
<div class="d-lg-none mb-3 d-flex gap-2 overflow-auto pb-2"><?php foreach (dash_items() as [$f,$i,$l]) echo '<a class="btn btn-outline-light btn-sm text-nowrap" href="'.url($f).'"><i class="bi '.$i.'"></i> '.e($l).'</a>'; ?></div>
