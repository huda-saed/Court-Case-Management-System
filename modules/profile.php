<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$pageTitle = t('nav.profile');
$active = 'profile';
if (is_post()) {
    csrf_check();
    $act = input('action');
    try {
        if ($act === 'profile') {
            $d = ['full_name' => input('full_name'), 'username' => $u['username'], 'email' => strtolower(input('email')), 'phone' => input('phone'), 'password' => ''];
            $err = validate_user_input($d, (int)$u['id']);
            $lang = in_array(input('language'), ['en', 'so'], true) ? input('language') : 'en';
            if ($err) throw new RuntimeException(implode(' • ', $err));
            q('UPDATE users SET full_name = ?, email = ?, phone = ?, language = ? WHERE id = ?', [$d['full_name'], $d['email'], $d['phone'] ?: null, $lang, $u['id']]);
            $_SESSION['lang'] = $lang;
            log_activity('profile_update', 'user', (int)$u['id']);
            flash('success', t('common.saved'));
        } elseif ($act === 'password') {
            $cur = (string)($_POST['current_password'] ?? ''); $n1 = (string)($_POST['new_password'] ?? ''); $n2 = (string)($_POST['confirm_password'] ?? '');
            $err = [];
            if (!password_verify($cur, $u['password_hash'])) $err[] = t('profile.err_current');
            if ($pe = password_error($n1)) $err[] = $pe;
            if ($n1 !== $n2) $err[] = t('err.password_match');
            if ($err) throw new RuntimeException(implode(' • ', $err));
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($n1, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            log_activity('password_change', 'user', (int)$u['id']);
            flash('success', t('profile.pw_changed'));
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('modules/profile.php');
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold"><i class="fa-solid fa-id-badge text-gold me-1"></i><?= e(t('profile.details')) ?></div>
    <form method="post" class="card-body row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="col-12"><label class="form-label"><?= e(t('common.name')) ?> *</label><input class="form-control" name="full_name" required value="<?= e($u['full_name']) ?>"></div>
      <div class="col-md-6"><label class="form-label"><?= e(t('common.username')) ?></label><input class="form-control" value="<?= e($u['username']) ?>" disabled></div>
      <div class="col-md-6"><label class="form-label"><?= e(t('common.role')) ?></label><input class="form-control" value="<?= e(t('role.' . $u['role'])) ?>" disabled></div>
      <div class="col-md-6"><label class="form-label"><?= e(t('common.email')) ?> *</label><input type="email" class="form-control" name="email" required value="<?= e($u['email']) ?>"></div>
      <div class="col-md-6"><label class="form-label"><?= e(t('common.phone')) ?></label><input class="form-control" name="phone" value="<?= e($u['phone']) ?>"></div>
      <div class="col-md-6"><label class="form-label"><?= e(t('common.court')) ?></label><input class="form-control" value="<?= e($u['court_name'] ?? '—') ?>" disabled></div>
      <div class="col-md-6"><label class="form-label"><?= e(t('common.language')) ?></label><select class="form-select" name="language"><option value="en"<?= $u['language'] === 'en' ? ' selected' : '' ?>>English</option><option value="so"<?= $u['language'] === 'so' ? ' selected' : '' ?>>Soomaali</option></select></div>
      <div class="col-12"><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div></form></div></div>
  <div class="col-lg-6"><div class="card shadow-sm"><div class="card-header fw-semibold"><i class="fa-solid fa-lock text-gold me-1"></i><?= e(t('profile.change_password')) ?></div>
    <form method="post" class="card-body row g-3" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="col-12"><label class="form-label"><?= e(t('profile.current_password')) ?></label><input type="password" class="form-control" name="current_password" required autocomplete="current-password"></div>
      <div class="col-12"><label class="form-label"><?= e(t('profile.new_password')) ?></label><input type="password" class="form-control" name="new_password" required minlength="8" autocomplete="new-password"><div class="form-text"><?= e(t('user.password_hint')) ?></div></div>
      <div class="col-12"><label class="form-label"><?= e(t('profile.confirm_password')) ?></label><input type="password" class="form-control" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
      <div class="col-12"><button class="btn btn-gold"><?= e(t('profile.change_password')) ?></button></div></form></div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
