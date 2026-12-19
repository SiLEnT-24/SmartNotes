<?php
require_once __DIR__ . '/../includes/functions.php';
$admin = require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf() && ($_POST['action'] ?? '') === 'delete') {
    $s = db()->prepare('SELECT * FROM notes WHERE id=?'); $s->execute([(int)$_POST['id']]); $n = $s->fetch();
    if ($n) { db()->prepare('DELETE FROM notes WHERE id=?')->execute([$n['id']]); $fileRemoved = delete_uploaded_file('notes', $n['stored_name']);
        notify((int)$n['user_id'], 'Note removed', 'Your note "' . $n['title'] . '" was removed by an administrator.');
        log_activity((int)$admin['id'], 'note_admin_delete', 'note #' . $n['id']);
        flash($fileRemoved ? 'success' : 'warning', $fileRemoved ? 'Note deleted.' : 'Note deleted, but its file could not be removed. Check the server log.'); }
    redirect('admin/notes.php');
}
$status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? ''); $w = '1=1'; $a = [];
if (in_array($status, ['pending', 'approved', 'rejected'], true)) { $w .= ' AND n.status=?'; $a[] = $status; }
if ($q !== '') { $w .= ' AND (n.title LIKE ? OR u.full_name LIKE ?)'; $l = '%' . str_replace(['%','_'], ['\%','\_'], $q) . '%'; array_push($a, $l, $l); }
$st = db()->prepare(NOTE_BASE . " WHERE $w ORDER BY n.id DESC LIMIT 100"); $st->execute($a); $rows = $st->fetchAll();
$pageTitle = 'Manage Notes'; require __DIR__ . '/../includes/admin_header.php';
?>
<h3 class="brand-grad mb-3">Manage Notes</h3>
<form class="glass p-3 mb-3 row g-2" method="get"><div class="col-md-6"><input class="form-control" name="q" placeholder="Search title or contributor" value="<?= e($q) ?>"></div>
<div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (['pending','approved','rejected'] as $s) echo '<option'.($status===$s?' selected':'').'>'.$s.'</option>'; ?></select></div><div class="col-md-3"><button class="btn btn-grad w-100">Filter</button></div></form>
<div class="glass p-3 table-responsive"><?php if (!$rows): ?><p class="text-center text-muted-sn mb-0">No notes found.</p><?php else: ?><table class="table align-middle mb-0"><tbody>
<?php foreach ($rows as $n): ?><tr><td><?= e($n['title']) ?><div class="small text-muted-sn"><?= e($n['subject_name']) ?> · <?= e($n['contributor']) ?> · <?= (int)$n['download_count'] ?> downloads</div></td><td><?= status_badge($n['status']) ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-light" target="_blank" href="<?= url('preview.php?type=note&id='.$n['id']) ?>"><i class="bi bi-eye"></i></a>
<form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $n['id'] ?>"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete this note and its file?')"><i class="bi bi-trash"></i></button></form></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
