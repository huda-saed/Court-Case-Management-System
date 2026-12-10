<?php
/* Super Administrator dashboard - system-wide statistics. */
$pendingCourts = fetch_all("SELECT ct.id, ct.name, ct.code, r.name AS region FROM courts ct LEFT JOIN regions r ON r.id = ct.region_id WHERE ct.status = 'pending' ORDER BY ct.created_at");
$byCourt = fetch_all('SELECT ct.code AS k, COUNT(c.id) AS n FROM courts ct LEFT JOIN cases c ON c.court_id = ct.id GROUP BY ct.id, ct.code ORDER BY n DESC');
[$stL, $stD] = group_to_chart(cases_group('status'), 'status.');
[$mL, $mD]   = cases_monthly(12);
$logs = fetch_all('SELECT l.*, u.full_name FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 8');
?>
<div class="row g-3 mb-3">
  <?= stat_card('fa-landmark', t('dash.courts'), (int)fetch_val("SELECT COUNT(*) FROM courts WHERE status = 'approved'"), 'navy', 'modules/courts.php') ?>
  <?= stat_card('fa-users', t('dash.users'), (int)fetch_val('SELECT COUNT(*) FROM users'), 'gold', 'modules/users.php') ?>
  <?= stat_card('fa-folder-open', t('dash.total_cases'), count_cases(), 'navy', 'modules/cases.php') ?>
  <?= stat_card('fa-hourglass-half', t('dash.pending_cases'), count_cases('c.status IN (' . pending_status_sql() . ')'), 'red', 'modules/cases.php?status=pending') ?>
  <?= stat_card('fa-gavel', t('nav.judges'), (int)fetch_val('SELECT COUNT(*) FROM judges'), 'gold', 'modules/judges.php') ?>
  <?= stat_card('fa-scale-balanced', t('nav.lawyers'), (int)fetch_val('SELECT COUNT(*) FROM lawyers'), 'navy', 'modules/lawyers.php') ?>
  <?= stat_card('fa-user-tie', t('nav.clients'), (int)fetch_val('SELECT COUNT(*) FROM clients'), 'green', 'modules/clients.php') ?>
  <?= stat_card('fa-calendar-days', t('dash.upcoming_hearings'), count_upcoming_hearings(), 'gold', 'modules/hearings.php') ?>
</div>
<div class="row g-3 mb-3">
  <?= chart_box('chCourt', t('dash.cases_by_court'), 'bar', array_column($byCourt, 'k'), array_map('intval', array_column($byCourt, 'n')), t('dash.total_cases'), 'col-lg-5') ?>
  <?= chart_box('chStatus', t('dash.cases_by_status'), 'doughnut', $stL, $stD, '', 'col-lg-3') ?>
  <?= chart_box('chMonth', t('dash.monthly'), 'line', $mL, $mD, t('dash.total_cases'), 'col-lg-4') ?>
</div>
<div class="row g-3">
  <div class="col-lg-5"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><i class="fa-solid fa-circle-check text-gold me-2"></i><?= e(t('dash.pending_courts')) ?></div>
    <div class="card-body p-0">
    <?php if (!$pendingCourts): ?><div class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></div><?php endif; ?>
    <?php foreach ($pendingCourts as $c): ?>
      <div class="d-flex align-items-center justify-content-between border-bottom px-3 py-2">
        <div><strong><?= e($c['name']) ?></strong><div class="small text-muted"><?= e($c['code']) ?> &middot; <?= e($c['region'] ?? '') ?></div></div>
        <form method="post" action="<?= e(url('modules/courts.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <button class="btn btn-sm btn-success" name="status" value="approved"><i class="fa-solid fa-check"></i> <?= e(t('court.approve')) ?></button></form>
      </div>
    <?php endforeach; ?>
    </div></div></div>
  <div class="col-lg-7"><div class="card shadow-sm h-100"><div class="card-header d-flex justify-content-between"><span class="fw-semibold"><?= e(t('dash.recent_activity')) ?></span><a href="<?= e(url('modules/logs.php')) ?>" class="small"><?= e(t('common.view')) ?></a></div>
    <ul class="list-group list-group-flush">
    <?php foreach ($logs as $l): ?>
      <li class="list-group-item small"><strong><?= e($l['full_name'] ?? '—') ?></strong> &middot; <?= e($l['action']) ?> <?= e($l['entity'] ?? '') ?>
        <span class="text-muted float-end"><?= e(fmt_datetime($l['created_at'])) ?></span></li>
    <?php endforeach; ?>
    </ul></div></div>
</div>
