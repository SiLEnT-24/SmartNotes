<?php $cur = basename($_SERVER['SCRIPT_NAME']); $unread = ($u = current_user()) ? unread_count((int)$u['id']) : 0; ?>
<nav class="glass sidebar">
  <?php foreach (dash_items() as [$f,$i,$l]): ?><a href="<?= url($f) ?>" class="<?= $cur===$f?'active':'' ?>"><i class="bi <?= $i ?>"></i> <?= $l ?>
    <?php if ($f==='notifications.php' && $unread) echo '<span class="badge bg-danger ms-auto">'.$unread.'</span>'; ?></a><?php endforeach; ?>
  <hr class="border-secondary"><a href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
</nav>
