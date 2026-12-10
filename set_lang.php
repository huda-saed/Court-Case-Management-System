<?php
require_once __DIR__ . '/includes/bootstrap.php';
$l = qs('l');
if (in_array($l, ['en', 'so'], true)) {
    $_SESSION['lang'] = $l;
    setcookie('ccms_lang', $l, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'httponly' => true]);
    if ($u = current_user()) q('UPDATE users SET language = ? WHERE id = ?', [$l, $u['id']]);
}
// go back to the page we came from, but only when it is on this same host
$ref  = $_SERVER['HTTP_REFERER'] ?? '';
$same = $ref !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
if ($same) { header('Location: ' . $ref); exit; }
redirect(current_user() ? 'dashboard.php' : 'login.php');
