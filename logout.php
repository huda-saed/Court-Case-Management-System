<?php
require_once __DIR__ . '/includes/bootstrap.php';
// Logout only works through a CSRF-protected POST, so it cannot be triggered by a malicious link/image.
if (!is_post()) redirect(current_user() ? 'dashboard.php' : 'login.php');
csrf_check();
if (current_user()) log_activity('logout', 'user', (int)$_SESSION['uid']);
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
session_start();
session_regenerate_id(true);
flash('success', t('auth.logged_out'));
redirect('login.php');
