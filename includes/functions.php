<?php
// includes/functions.php - shared helpers (sessions, CSRF, flash, auth guards)
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    $https = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax', 'secure' => $https !== '' && $https !== 'off',
    ]);
    session_start();
}

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }

/* ---------- CSRF ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg]; }
function get_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- Auth ---------- */
function current_user(): ?array {
    static $user = false;
    if ($user !== false) return $user;
    if (empty($_SESSION['user_id'])) return $user = null;
    $st = db()->prepare('SELECT id, full_name, email, enrollment_no, role, department_id, semester_id, points, is_active FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    $user = $st->fetch() ?: null;
    if ($user && !$user['is_active']) { session_destroy(); $user = null; }
    return $user;
}
function is_logged_in(): bool { return current_user() !== null; }
function require_login(): array {
    $u = current_user();
    if (!$u) { flash('warning', 'Please log in to continue.'); redirect('login.php'); }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('403 - Admins only.'); }
    return $u;
}
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }

function log_activity(?int $userId, string $action, string $details = ''): void {
    $st = db()->prepare('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)');
    $st->execute([$userId, $action, mb_substr($details, 0, 255), client_ip()]);
}

/* =====================  Phase 3-7 helpers  ===================== */
const NOTE_BASE = "SELECT n.*, s.name AS subject_name, s.icon AS subject_icon, sem.name AS semester_name, u.full_name AS contributor
  FROM notes n JOIN subjects s ON s.id=n.subject_id JOIN semesters sem ON sem.id=n.semester_id JOIN users u ON u.id=n.user_id";

function notify(?int $uid, string $title, string $msg): void {
    db()->prepare('INSERT INTO notifications (user_id,title,message) VALUES (?,?,?)')->execute([$uid, $title, mb_substr($msg, 0, 500)]);
}

/** Awards points once per (user, type, item). Returns true if awarded. */
function award_points(int $uid, int $pts, string $reason, string $type, int $refId): bool {
    $st = db()->prepare('INSERT IGNORE INTO contribution_points (user_id,points,reason,ref_type,ref_id) VALUES (?,?,?,?,?)');
    $st->execute([$uid, $pts, $reason, $type, $refId]);
    if ($st->rowCount() === 1) {
        db()->prepare('UPDATE users SET points = points + ? WHERE id = ?')->execute([$pts, $uid]);
        return true;
    }
    return false;
}

function format_size(int $b): string { return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024) . ' KB'; }

function status_badge(string $s): string {
    $c = ['pending' => 'warning text-dark', 'approved' => 'success', 'rejected' => 'danger'][$s] ?? 'secondary';
    return '<span class="badge bg-' . $c . '">' . e(ucfirst($s)) . '</span>';
}

function note_card(array $n): string {
    $h  = '<div class="col-md-6 col-lg-4"><div class="glass p-3 h-100 d-flex flex-column note-card">';
    $icon = resource_is_pdf($n) ? 'bi-file-earmark-pdf-fill text-danger' : (resource_is_image($n) ? 'bi-image text-primary' : 'bi-file-earmark-text text-info');
    $h .= '<div class="d-flex align-items-start gap-3 mb-2"><i class="bi ' . $icon . ' fs-1"></i><div>';
    $h .= '<h6 class="mb-1">' . e($n['title']) . '</h6>';
    $h .= '<span class="badge bg-primary me-1">' . e($n['subject_name']) . '</span><span class="badge bg-secondary">' . e($n['semester_name']) . '</span></div></div>';
    if (!empty($n['topic']) || !empty($n['subject_code'])) {
        $h .= '<div class="small text-muted-sn mb-2">';
        if (!empty($n['topic'])) $h .= '<span>Course: ' . e($n['topic']) . '</span>';
        if (!empty($n['subject_code'])) $h .= (!empty($n['topic']) ? ' &middot; ' : '') . '<span>Code: ' . e($n['subject_code']) . '</span>';
        $h .= '</div>';
    }
    $h .= '<div class="small text-muted-sn mb-3"><i class="bi bi-person"></i> ' . e($n['contributor']) . ' &middot; <i class="bi bi-download"></i> ' . (int)$n['download_count'];
    $h .= ' &middot; ' . e(date('d M Y', strtotime($n['approved_at'] ?? $n['created_at']))) . '</div>';
    $h .= '<div class="mt-auto d-flex gap-2"><a class="btn btn-grad btn-sm" href="' . url('preview.php?type=note&id=' . (int)$n['id']) . '"><i class="bi bi-eye"></i> Preview</a>';
    $h .= '<a class="btn btn-outline-light btn-sm" href="' . url('note.php?id=' . (int)$n['id']) . '">Details</a></div></div></div>';
    return $h;
}

function empty_state(string $icon, string $text): string {
    return '<div class="col-12"><div class="glass p-4 text-center text-muted-sn"><i class="bi ' . e($icon) . ' fs-1 d-block mb-2"></i>' . e($text) . '</div></div>';
}

/* ---- secure file delivery ---- */
function load_resource(string $type, int $id): ?array {
    $table = $type === 'paper' ? 'previous_year_papers' : 'notes';
    $st = db()->prepare("SELECT * FROM $table WHERE id = ?");
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) return null;
    $r['_type'] = $type === 'paper' ? 'paper' : 'note';
    $r['_path'] = UPLOAD_PATH . '/' . ($type === 'paper' ? 'papers' : 'notes') . '/' . basename($r['stored_name']);
    return $r;
}
function can_access_resource(array $r): bool {
    if ($r['status'] === 'approved') return true;
    $u = current_user();
    return $u && ($u['role'] === 'admin' || (int)$u['id'] === (int)$r['user_id']);
}
function resource_extension(array $r): string {
    return strtolower(pathinfo((string)($r['stored_name'] ?? ''), PATHINFO_EXTENSION));
}

function resource_mime_type(array $r): string {
    return [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'bmp' => 'image/bmp',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'csv' => 'text/csv; charset=utf-8',
    ][resource_extension($r)] ?? 'application/octet-stream';
}

function resource_is_pdf(array $r): bool {
    return resource_extension($r) === 'pdf';
}

function resource_is_image(array $r): bool {
    return in_array(resource_extension($r), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
}

function serve_inline_resource(array $r): never {
    if (!is_file($r['_path'])) { http_response_code(404); exit('File not found on server.'); }
    if (!resource_is_pdf($r) && !resource_is_image($r)) {
        http_response_code(415);
        exit('Inline preview is not available for this file type.');
    }
    while (ob_get_level()) ob_end_clean();
    $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $r['original_name']);
    header('Content-Type: ' . resource_mime_type($r));
    header('Content-Length: ' . filesize($r['_path']));
    header('Content-Disposition: inline; filename="' . $name . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=0');
    readfile($r['_path']);
    exit;
}

function serve_download(array $r): never {
    if (!is_file($r['_path'])) { http_response_code(404); exit('File not found on server.'); }
    while (ob_get_level()) ob_end_clean();
    $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $r['original_name']);
    header('Content-Type: ' . resource_mime_type($r));
    header('Content-Length: ' . filesize($r['_path']));
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=0');
    readfile($r['_path']);
    exit;
}

function delete_uploaded_file(string $type, string $storedName): bool {
    if (!in_array($type, ['notes', 'papers'], true)) {
        error_log('Invalid stored upload reference.');
        return false;
    }
    $allowedExtensions = $type === 'papers' ? 'pdf' : 'pdf|jpe?g|png|gif|webp|bmp|docx|csv';
    if (!preg_match('/\A[a-f0-9]{32}\.(?:' . $allowedExtensions . ')\z/i', $storedName)) {
        error_log('Invalid stored upload reference.');
        return false;
    }
    $path = UPLOAD_PATH . '/' . $type . '/' . $storedName;
    if (!is_file($path) || !unlink($path)) {
        error_log('Unable to remove stored upload: ' . $type . '/' . $storedName);
        return false;
    }
    return true;
}

/** Validates an uploaded PDF. Returns [error|null, hash, size]. */
function validate_pdf_upload(array $f): array {
    $uploadError = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!is_int($uploadError) || $uploadError !== UPLOAD_ERR_OK) {
        $message = in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'File is too large. Maximum size is ' . format_size(MAX_UPLOAD_BYTES) . '.'
            : 'Please choose a PDF file and try again.';
        return [$message, '', 0];
    }
    $tmpName = $f['tmp_name'] ?? null;
    if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['The uploaded file could not be verified.', '', 0];
    }
    $size = filesize($tmpName);
    if ($size === false || $size === 0) return ['The uploaded file is empty or could not be read.', '', 0];
    if ($size > MAX_UPLOAD_BYTES) return ['File is too large. Maximum size is ' . format_size(MAX_UPLOAD_BYTES) . '.', '', 0];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
    $sig = file_get_contents($tmpName, false, null, 0, 5);
    if ($mime !== 'application/pdf' || $sig !== '%PDF-') return ['Only genuine PDF files are allowed.', '', 0];
    $hash = hash_file('sha256', $tmpName);
    if ($hash === false) return ['The uploaded file could not be verified.', '', 0];
    return [null, $hash, (int)$size];
}

/** Validates supported study-note files. Returns [error|null, hash, size, extension]. */
function validate_note_upload(array $f): array {
    $uploadError = $f['error'] ?? UPLOAD_ERR_NO_FILE;
    if (!is_int($uploadError) || $uploadError !== UPLOAD_ERR_OK) {
        $message = in_array($uploadError, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'File is too large. Maximum size is ' . format_size(MAX_UPLOAD_BYTES) . '.'
            : 'Choose a PDF, JPG, PNG, GIF, WebP, BMP, DOCX, or CSV file.';
        return [$message, '', 0, ''];
    }
    $tmpName = $f['tmp_name'] ?? null;
    $originalName = $f['name'] ?? null;
    if (!is_string($tmpName) || $tmpName === '' || !is_uploaded_file($tmpName) || !is_string($originalName)) {
        return ['The uploaded file could not be verified.', '', 0, ''];
    }
    $size = filesize($tmpName);
    if ($size === false || $size === 0) return ['The uploaded file is empty or could not be read.', '', 0, ''];
    if ($size > MAX_UPLOAD_BYTES) return ['File is too large. Maximum size is ' . format_size(MAX_UPLOAD_BYTES) . '.', '', 0, ''];

    $extension = strtolower(pathinfo(basename($originalName), PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpName);
    if (!is_string($mime)) return ['The file type could not be verified.', '', 0, ''];
    $signature = file_get_contents($tmpName, false, null, 0, 8);
    if ($signature === false) return ['The uploaded file could not be read.', '', 0, ''];

    $imageMimes = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'gif' => ['image/gif'], 'webp' => ['image/webp'], 'bmp' => ['image/bmp', 'image/x-ms-bmp'],
    ];
    $valid = false;
    if ($extension === 'pdf') {
        $valid = $mime === 'application/pdf' && substr($signature, 0, 5) === '%PDF-';
    } elseif (isset($imageMimes[$extension])) {
        $image = getimagesize($tmpName);
        $imageMime = is_array($image) ? ($image['mime'] ?? '') : '';
        $valid = in_array($mime, $imageMimes[$extension], true) && in_array($imageMime, $imageMimes[$extension], true);
    } elseif ($extension === 'docx') {
        $valid = $size >= 30 && substr($signature, 0, 4) === "PK\x03\x04" && in_array($mime, [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
            'application/octet-stream',
        ], true);
    } elseif ($extension === 'csv' && in_array($mime, [
        'text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'text/comma-separated-values',
    ], true)) {
        $handle = fopen($tmpName, 'rb');
        if ($handle === false) return ['The uploaded file could not be read.', '', 0, ''];
        $valid = true;
        while (!feof($handle)) {
            $chunk = fread($handle, 8192);
            if ($chunk === false || strpos($chunk, "\0") !== false) {
                $valid = false;
                break;
            }
        }
        fclose($handle);
    }
    if (!$valid) return ['This file does not match a supported file type. Use PDF, JPG, PNG, GIF, WebP, BMP, DOCX, or CSV.', '', 0, ''];

    $hash = hash_file('sha256', $tmpName);
    if ($hash === false) return ['The uploaded file could not be verified.', '', 0, ''];
    return [null, $hash, (int)$size, $extension];
}

function save_tags(int $noteId, string $raw): void {
    $tags = array_unique(array_filter(array_map(fn($t) => mb_strtolower(trim($t)), explode(',', $raw)), fn($t) => $t !== '' && mb_strlen($t) <= 40));
    db()->prepare('DELETE FROM note_tags WHERE note_id = ?')->execute([$noteId]);
    foreach (array_slice($tags, 0, 8) as $t) {
        db()->prepare('INSERT IGNORE INTO tags (name) VALUES (?)')->execute([$t]);
        $tid = db()->prepare('SELECT id FROM tags WHERE name = ?'); $tid->execute([$t]);
        db()->prepare('INSERT IGNORE INTO note_tags (note_id, tag_id) VALUES (?,?)')->execute([$noteId, $tid->fetchColumn()]);
    }
}
function note_tags(int $noteId): array {
    $st = db()->prepare('SELECT t.name FROM tags t JOIN note_tags nt ON nt.tag_id=t.id WHERE nt.note_id=?');
    $st->execute([$noteId]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/* =====================  Part 3 helpers  ===================== */
function unread_count(int $uid): int {
    $s = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0'); $s->execute([$uid]); return (int)$s->fetchColumn();
}
function badges_for(int $points, int $approvedNotes): array {
    $b = [];
    if ($approvedNotes >= 1) $b[] = ['First Upload', 'bi-upload'];
    if ($approvedNotes >= 5) $b[] = ['Prolific Sharer', 'bi-collection'];
    if ($points >= 10)  $b[] = ['Contributor', 'bi-star'];
    if ($points >= 50)  $b[] = ['Rising Star', 'bi-stars'];
    if ($points >= 100) $b[] = ['Top Scholar', 'bi-mortarboard'];
    if ($points >= 250) $b[] = ['Legend', 'bi-trophy'];
    return $b ?: [['Newcomer', 'bi-emoji-smile']];
}
function dash_items(): array {
    return [['dashboard.php','bi-speedometer2','Overview'],['notes.php','bi-search','Explore Notes'],['upload.php','bi-cloud-arrow-up','Upload Notes'],
     ['my-uploads.php','bi-folder2-open','My Uploads'],['upload-paper.php','bi-file-earmark-arrow-up','Upload Paper'],['papers.php','bi-file-earmark-text','Previous Year Papers'],
     ['favorites.php','bi-heart','Favorites'],['history.php','bi-clock-history','Recently Viewed'],['history.php#downloads','bi-download','Download History'],
     ['points.php','bi-award','Contribution Points'],['leaderboard.php','bi-bar-chart','Leaderboard'],['notifications.php','bi-bell','Notifications'],['ai-assistant.php','bi-stars','AI Study Assistant'],['profile.php','bi-person-circle','My Profile']];
}

/* =====================  Part 4 helpers  ===================== */
function get_setting(string $k, string $default = ''): string {
    $s = db()->prepare('SELECT v FROM settings WHERE k=?');
    $s->execute([$k]);
    $v = $s->fetchColumn();
    return $v === false ? $default : (string)$v;
}
function set_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)')->execute([$k, $v]);
}
function admin_items(): array {
    return [['admin/dashboard.php','bi-speedometer2','Overview'],['admin/students.php','bi-people','Manage Students'],['admin/notes.php','bi-journal-text','Manage Notes'],
     ['admin/approvals.php','bi-hourglass-split','Pending Approvals'],['admin/papers.php','bi-file-earmark-text','Manage Papers'],['admin/subjects.php','bi-collection','Manage Subjects'],
     ['admin/semesters.php','bi-calendar3','Manage Semesters'],['admin/departments.php','bi-building','Manage Departments'],['admin/categories.php','bi-tags','Manage Categories'],
     ['admin/reports.php','bi-flag','Manage Reports'],['admin/notifications.php','bi-megaphone','Notifications'],['admin/analytics.php','bi-graph-up','Analytics'],
     ['admin/ai-settings.php','bi-stars','AI Settings'],['profile.php','bi-person-circle','Profile']];
}
