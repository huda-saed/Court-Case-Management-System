<?php
$u = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$active = $active ?? '';
$unread = $u ? (int)fetch_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]) : 0;
$sysName = setting('system_name', APP_NAME);
$menu = [
    ['dashboard', 'fa-gauge-high', 'nav.dashboard', 'dashboard.php', true],
    ['courts', 'fa-landmark', is_super() ? 'nav.courts' : 'nav.my_court', 'modules/courts.php', in_array($u['role'], ['super_admin', 'court_admin'], true)],
    ['users', 'fa-users-gear', 'nav.users', 'modules/users.php', can('users.manage')],
    ['judges', 'fa-gavel', 'nav.judges', 'modules/judges.php', can('judges.manage')],
    ['lawyers', 'fa-scale-balanced', 'nav.lawyers', 'modules/lawyers.php', can('lawyers.manage')],
    ['clients', 'fa-user-tie', 'nav.clients', 'modules/clients.php', can('clients.manage')],
    ['cases', 'fa-folder-open', 'nav.cases', 'modules/cases.php', can('cases.view')],
    ['case_new', 'fa-circle-plus', 'nav.register_case', 'modules/case_form.php', can('cases.create')],
    ['hearings', 'fa-calendar-days', 'nav.hearings', 'modules/hearings.php', can('cases.view')],
    ['calendar', 'fa-calendar-check', 'nav.calendar', 'modules/calendar.php', can('cases.view')],
    ['documents', 'fa-file-lines', 'nav.documents', 'modules/documents.php', can('cases.view')],
    ['judgments', 'fa-file-signature', 'nav.judgments', 'modules/judgments.php', can('cases.view')],
    ['reports', 'fa-chart-pie', 'nav.reports', 'modules/reports.php', can('reports.view')],
    ['regions', 'fa-map-location-dot', 'nav.regions', 'modules/regions.php', is_super()],
    ['logs', 'fa-clock-rotate-left', 'nav.logs', 'modules/logs.php', can('logs.view')],
    ['settings', 'fa-gear', 'nav.settings', 'modules/settings.php', is_super()],
];
?><!DOCTYPE html>
<html lang="<?= e(lang()) ?>" data-bs-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | <?= e($sysName) ?></title>
<script>(function(){try{var t=localStorage.getItem('ccms_theme');if(t){document.documentElement.setAttribute('data-bs-theme',t);}}catch(e){}})();</script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="<?= e(url('assets/css/style.css')) ?>" rel="stylesheet">
<?php if (!empty($useChart)): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script><?php endif; ?>
</head>
<body>
<div class="sb-backdrop" id="sbBackdrop"></div>
<aside class="sidebar" id="sidebar">
  <a class="brand" href="<?= e(url('dashboard.php')) ?>">
    <span class="logo"><i class="fa-solid fa-scale-balanced"></i></span>
    <span><strong class="d-block lh-sm"><?= e(t('app.short')) ?></strong><small class="text-gold"><?= e(t('app.country')) ?></small></span>
  </a>
  <nav class="nav flex-column py-2">
    <?php foreach ($menu as [$key, $icon, $label, $path, $show]): if (!$show) continue; ?>
      <a class="nav-link<?= $active === $key ? ' active' : '' ?>" href="<?= e(url($path)) ?>"><i class="fa-solid <?= e($icon) ?> fa-fw"></i><span><?= e(t($label)) ?></span></a>
    <?php endforeach; ?>
  </nav>
</aside>
<div class="main">
  <header class="topbar">
    <button class="btn btn-sm btn-outline-secondary d-lg-none" id="sbToggle" type="button" aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
    <div class="me-auto ms-2 text-truncate">
      <span class="fw-semibold"><?= e($pageTitle) ?></span>
      <span class="text-muted small d-none d-md-inline ms-2"><i class="fa-solid fa-landmark"></i> <?= e($u['court_name'] ?? t('role.super_admin')) ?></span>
    </div>
    <div class="btn-group btn-group-sm me-2" role="group" aria-label="Language">
      <a class="btn btn-outline-secondary<?= lang() === 'en' ? ' active' : '' ?>" href="<?= e(url('set_lang.php?l=en')) ?>">EN</a>
      <a class="btn btn-outline-secondary<?= lang() === 'so' ? ' active' : '' ?>" href="<?= e(url('set_lang.php?l=so')) ?>">SO</a>
    </div>
    <button class="btn btn-sm btn-outline-secondary me-2" id="themeToggle" type="button" title="<?= e(t('common.theme')) ?>"><i class="fa-solid fa-circle-half-stroke"></i></button>
    <a class="btn btn-sm btn-outline-secondary position-relative me-2" href="<?= e(url('modules/notifications.php')) ?>" title="<?= e(t('nav.notifications')) ?>">
      <i class="fa-solid fa-bell"></i>
      <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle<?= $unread ? '' : ' d-none' ?>" id="notifBadge"><?= $unread ?></span>
    </a>
    <div class="dropdown">
      <button class="btn btn-sm btn-navy dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="fa-solid fa-circle-user me-1"></i><span class="d-none d-sm-inline"><?= e($u['full_name']) ?></span></button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li class="dropdown-header"><?= e(t('role.' . $u['role'])) ?></li>
        <li><a class="dropdown-item" href="<?= e(url('modules/profile.php')) ?>"><i class="fa-solid fa-id-badge fa-fw me-2"></i><?= e(t('nav.profile')) ?></a></li>
        <li><hr class="dropdown-divider"></li>
        <li><form method="post" action="<?= e(url('logout.php')) ?>"><?= csrf_field() ?><button class="dropdown-item text-danger" type="submit"><i class="fa-solid fa-right-from-bracket fa-fw me-2"></i><?= e(t('auth.logout')) ?></button></form></li>
      </ul>
    </div>
  </header>
  <main class="content">
  <?php foreach (flashes() as $f): ?>
    <div class="alert alert-<?= e($f['t']) ?> alert-dismissible fade show" role="alert"><?= e($f['m']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
  <?php endforeach; ?>
