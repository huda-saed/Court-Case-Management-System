<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$link = null; $sent = false;
if (is_post()) {
    csrf_check();
    $email = strtolower(input('email'));
    $sent = true;                       // same answer whether or not the account exists
    $user = filter_var($email, FILTER_VALIDATE_EMAIL) ? fetch_one("SELECT id FROM users WHERE email = ? AND status = 'active'", [$email]) : null;
    if ($user) {
        $token = bin2hex(random_bytes(32));
        q('UPDATE password_resets SET used = 1 WHERE user_id = ?', [$user['id']]);
        q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)', [$user['id'], hash('sha256', $token)]);
        if (DEMO_MODE) $link = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . url('reset_password.php?token=' . $token);
    }
}
?><!DOCTYPE html>
<html lang="<?= e(lang()) ?>" data-bs-theme="light"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(t('auth.forgot')) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet"></head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh">
<div class="card shadow-sm" style="width:100%;max-width:440px"><div class="card-body p-4">
  <h1 class="h4 fw-bold"><i class="fa-solid fa-key text-gold me-2"></i><?= e(t('auth.forgot')) ?></h1>
  <p class="text-muted"><?= e(t('auth.forgot_hint')) ?></p>
  <?php if ($sent): ?><div class="alert alert-success"><?= e(t('auth.reset_sent')) ?></div><?php endif; ?>
  <?php if ($link): ?><div class="alert alert-warning small"><strong>Demo mode:</strong> <a href="<?= e($link) ?>"><?= e($link) ?></a></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="mb-3"><label class="form-label"><?= e(t('common.email')) ?></label><input type="email" class="form-control" name="email" required></div>
    <button class="btn btn-navy w-100" type="submit"><?= e(t('auth.send_link')) ?></button>
  </form>
  <div class="text-center mt-3"><a href="<?= e(url('login.php')) ?>"><?= e(t('common.back')) ?></a></div>
</div></div></body></html>
