<?php
require_once __DIR__ . '/includes/functions.php';
if ($u = current_user()) log_activity((int)$u['id'], 'logout');
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
session_start();
flash('success', 'You have been logged out.');
redirect('login.php');
