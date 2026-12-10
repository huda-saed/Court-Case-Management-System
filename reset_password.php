<?php
require_once __DIR__ . '/includes/bootstrap.php';
$token = is_string($_GET['token'] ?? $_POST['token'] ?? null) ? (string)($_GET['token'] ?? $_POST['token']) : '';
$row = $token !== '' ? fetch_one('SELECT * FROM password_resets WHERE token_hash = ? AND used = 0 AND expires_at > NOW()', [hash('sha256', $token)]) : null;
$errors = []; $done = false;
if ($row && is_post()) {
    csrf_check();
    $p1 = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['password2'] ?? '');
    if ($pe = password_error($p1)) $errors[] = $pe;
    if ($p1 !== $p2) $errors[] = t('err.password_match');
    if (!$errors) {
        q('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($p1, PASSWORD_DEFAULT), $row['user_id']]);
        q('UPDATE password_resets SET used = 1 WHERE id = ?', [$row['id']]);
        $done = true;
    }
}
?><!DOCTYPE html>
<html lang="<?= e(lang()) ?>" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(t('auth.reset_title')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh">
<div class="card shadow-sm" style="width:100%;max-width:440px"><div class="card-body p-4">
  <h1 class="h4 fw-bold"><?= e(t('auth.reset_title')) ?></h1>
  <?php if ($done): ?>
    <div class="alert alert-success"><?= e(t('auth.reset_done')) ?></div><a class="btn btn-navy w-100" href="<?= e(url('login.php')) ?>"><?= e(t('auth.login')) ?></a>
  <?php elseif (!$row): ?>
    <div class="alert alert-danger"><?= e(t('auth.reset_invalid')) ?></div><a href="<?= e(url('forgot_password.php')) ?>"><?= e(t('auth.forgot')) ?></a>
  <?php else: ?>
    <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
      <div class="mb-3"><label class="form-label"><?= e(t('profile.new_password')) ?></label><input type="password" class="form-control" name="password" required minlength="8"></div>
      <div class="mb-3"><label class="form-label"><?= e(t('profile.confirm_password')) ?></label><input type="password" class="form-control" name="password2" required minlength="8"></div>
      <button class="btn btn-navy w-100" type="submit"><?= e(t('common.save')) ?></button>
    </form>
  <?php endif; ?>
</div></div></body></html>
