<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('dashboard.php');

$error = '';
if (is_post()) {
    csrf_check();
    $login = input('login');
    $pass  = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $ip    = client_ip();

    $ipFails = (int)fetch_val('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)', [$ip]);
    if ($ipFails >= MAX_IP_ATTEMPTS) {
        $error = t('auth.too_many');
    } else {
        $user = $login !== '' ? fetch_one('SELECT u.*, c.status AS court_status, (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS is_locked
                                           FROM users u LEFT JOIN courts c ON c.id = u.court_id WHERE u.username = ? OR u.email = ?', [$login, strtolower($login)]) : null;
        if ($user && $user['is_locked']) {
            $error = t('auth.locked', ['min' => LOCK_MINUTES]);
        } elseif ($user && password_verify($pass, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $error = t('auth.inactive');
            } elseif ($user['role'] !== 'super_admin' && $user['court_status'] !== 'approved') {
                $error = t('auth.court_not_approved');
            } else {
                session_regenerate_id(true);                       // prevent session fixation
                $_SESSION = ['uid' => (int)$user['id'], 'last' => time(), 'lang' => $user['language'], 'csrf' => bin2hex(random_bytes(32))];
                if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $user['id']]);
                }
                q('UPDATE users SET failed_attempts = 0, locked_until = NULL, last_login = NOW() WHERE id = ?', [$user['id']]);
                q('DELETE FROM login_attempts WHERE ip_address = ?', [$ip]);
                current_user(true);
                log_activity('login', 'user', (int)$user['id']);
                redirect('dashboard.php');
            }
        } else {
            q('INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)', [mb_substr($login, 0, 100), $ip]);
            if ($user) {
                q('UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = ?', [$user['id']]);
                if ((int)$user['failed_attempts'] + 1 >= MAX_LOGIN_ATTEMPTS) {
                    q('UPDATE users SET locked_until = NOW() + INTERVAL ' . (int)LOCK_MINUTES . ' MINUTE, failed_attempts = 0 WHERE id = ?', [$user['id']]);
                }
            }
            $error = t('auth.invalid');
        }
    }
}
?><!DOCTYPE html>
<html lang="<?= e(lang()) ?>" data-bs-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(t('auth.login')) ?> | <?= e(setting('system_name', APP_NAME)) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
  <section class="auth-side">
    <div class="logo"><i class="fa-solid fa-scale-balanced"></i></div>
    <h1 class="fw-bold"><?= e(setting('system_name', APP_NAME)) ?></h1>
    <p class="lead opacity-75"><?= e(t('auth.tagline')) ?></p>
    <ul class="list-unstyled mt-3 opacity-90">
      <li class="mb-2"><i class="fa-solid fa-circle-check text-gold me-2"></i><?= e(t('auth.f1')) ?></li>
      <li class="mb-2"><i class="fa-solid fa-circle-check text-gold me-2"></i><?= e(t('auth.f2')) ?></li>
      <li class="mb-2"><i class="fa-solid fa-circle-check text-gold me-2"></i><?= e(t('auth.f3')) ?></li>
    </ul>
  </section>
  <section class="auth-form">
    <div style="width:100%;max-width:410px">
      <div class="text-end mb-3">
        <div class="btn-group btn-group-sm">
          <a class="btn btn-outline-secondary<?= lang() === 'en' ? ' active' : '' ?>" href="<?= e(url('set_lang.php?l=en')) ?>">English</a>
          <a class="btn btn-outline-secondary<?= lang() === 'so' ? ' active' : '' ?>" href="<?= e(url('set_lang.php?l=so')) ?>">Soomaali</a>
        </div>
      </div>
      <h2 class="h3 fw-bold mb-1"><?= e(t('auth.welcome')) ?></h2>
      <p class="text-muted mb-4"><?= e(t('auth.signin_hint')) ?></p>
      <?php foreach (flashes() as $f): ?><div class="alert alert-<?= e($f['t']) ?>"><?= e($f['m']) ?></div><?php endforeach; ?>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3"><label class="form-label"><?= e(t('auth.login_id')) ?></label>
          <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-user"></i></span><input class="form-control" name="login" required autofocus value="<?= e($_POST['login'] ?? '') ?>"></div></div>
        <div class="mb-3"><label class="form-label"><?= e(t('common.password')) ?></label>
          <div class="input-group"><span class="input-group-text"><i class="fa-solid fa-lock"></i></span><input class="form-control" type="password" name="password" required></div></div>
        <button class="btn btn-navy w-100 py-2" type="submit"><i class="fa-solid fa-right-to-bracket me-2"></i><?= e(t('auth.login')) ?></button>
        <div class="text-center mt-3"><a href="<?= e(url('forgot_password.php')) ?>"><?= e(t('auth.forgot')) ?></a></div>
      </form>
    </div>
  </section>
</div>
</body>
</html>
