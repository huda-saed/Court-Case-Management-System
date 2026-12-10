<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$pageTitle = t('nav.dashboard');
$active = 'dashboard';
$useChart = true;
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
  <div>
    <h1><?= e(t('dash.welcome', ['name' => $u['full_name']])) ?></h1>
    <div class="text-muted small"><?= e(t('role.' . $u['role'])) ?> &middot; <?= e($u['court_name'] ?? t('dash.all_courts')) ?> &middot; <?= e(date('l, d M Y')) ?></div>
  </div>
  <?php if (can('cases.create')): ?><a class="btn btn-gold" href="<?= e(url('modules/case_form.php')) ?>"><i class="fa-solid fa-circle-plus me-1"></i><?= e(t('nav.register_case')) ?></a><?php endif; ?>
</div>
<?php require __DIR__ . '/dashboards/' . $u['role'] . '.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
