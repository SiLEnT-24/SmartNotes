<?php
// Shared CRUD page for subjects / semesters / departments / categories
require_once __DIR__ . '/../includes/functions.php';
function lookup_page(string $table, string $title, string $extra = '', string $extraLabel = ''): void {
    if (!in_array($table, ['subjects', 'semesters', 'departments', 'categories'], true)) exit('Invalid table');
    $admin = require_admin(); $file = 'admin/' . basename($_SERVER['SCRIPT_NAME']);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verify_csrf()) flash('danger', 'Session expired.');
        else {
            $act = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['name'] ?? ''); $ex = trim($_POST['extra'] ?? '');
            try {
                if ($act === 'delete') { db()->prepare("DELETE FROM $table WHERE id=?")->execute([$id]); log_activity((int)$admin['id'], "$table:delete", "#$id"); flash('success', 'Deleted.'); }
                elseif (mb_strlen($name) < 2 || mb_strlen($name) > 120) flash('danger', 'Name must be 2-120 characters.');
                elseif ($extra === 'icon' && !preg_match('/^bi-[a-z0-9-]{2,40}$/', $ex)) flash('danger', 'Icon must be a Bootstrap Icons class such as bi-book.');
                elseif ($extra === 'sort_order' && !ctype_digit($ex)) flash('danger', 'Sort order must be a number.');
                elseif ($act === 'add') {
                    $extra ? db()->prepare("INSERT INTO $table (name,$extra) VALUES (?,?)")->execute([$name, $ex]) : db()->prepare("INSERT INTO $table (name) VALUES (?)")->execute([$name]);
                    log_activity((int)$admin['id'], "$table:add", $name); flash('success', 'Added.');
                } elseif ($act === 'edit') {
                    $extra ? db()->prepare("UPDATE $table SET name=?, $extra=? WHERE id=?")->execute([$name, $ex, $id]) : db()->prepare("UPDATE $table SET name=? WHERE id=?")->execute([$name, $id]);
                    log_activity((int)$admin['id'], "$table:edit", "#$id"); flash('success', 'Saved.');
                }
            } catch (PDOException $e) {
                if ((string)$e->getCode() === '23000') {
                    flash('danger', 'That name already exists, or the item is still in use and cannot be deleted.');
                } else {
                    error_log('Admin lookup operation failed: ' . $e->getMessage());
                    flash('danger', 'Database error. Check the server log and try again.');
                }
            }
        }
        redirect($file);
    }
    $rows = db()->query("SELECT * FROM $table ORDER BY " . ($extra === 'sort_order' ? 'sort_order' : 'name'))->fetchAll();
    $pageTitle = $title; require __DIR__ . '/../includes/admin_header.php';
    echo '<h3 class="brand-grad mb-3">' . e($title) . '</h3><div class="glass p-3 mb-3"><form method="post" class="row g-2">' . csrf_field() . '<input type="hidden" name="action" value="add">';
    echo '<div class="col"><input class="form-control" name="name" placeholder="New name" required maxlength="120"></div>';
    if ($extra) echo '<div class="col-3"><input class="form-control" name="extra" placeholder="' . e($extraLabel) . '" required></div>';
    echo '<div class="col-auto"><button class="btn btn-grad">Add</button></div></form></div><div class="glass p-3">';
    if (!$rows) echo '<p class="text-center text-muted-sn mb-0">Nothing here yet.</p>';
    foreach ($rows as $r) {
        echo '<form method="post" class="row g-2 mb-2 align-items-center">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '">';
        echo '<div class="col"><input class="form-control form-control-sm" name="name" value="' . e($r['name']) . '"></div>';
        if ($extra) echo '<div class="col-3"><input class="form-control form-control-sm" name="extra" value="' . e($r[$extra]) . '"></div>';
        echo '<div class="col-auto"><button name="action" value="edit" class="btn btn-sm btn-grad">Save</button> <button name="action" value="delete" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'Delete this item?\')"><i class="bi bi-trash"></i></button></div></form>';
    }
    echo '</div>'; require __DIR__ . '/../includes/admin_footer.php';
}
