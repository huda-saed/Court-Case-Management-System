<?php
/* Court Administrator dashboard - own court only (all queries are court scoped). */
$cid = (int)$u['court_id'];
[$stL, $stD] = group_to_chart(cases_group('status'), 'status.');
[$tyL, $tyD] = group_to_chart(cases_group('case_type'), 'type.');
[$mL, $mD]   = cases_monthly(12);
$workload = fetch_all("SELECT us.full_name, COUNT(DISTINCT a.case_id) AS assigned,
                              COUNT(DISTINCT CASE WHEN c.status IN (" . open_status_sql() . ") THEN c.id END) AS open_cases
                       FROM judges j JOIN users us ON us.id = j.user_id
                       LEFT JOIN case_assignments a ON a.judge_id = j.id AND a.is_active = 1
                       LEFT JOIN cases c ON c.id = a.case_id
                       WHERE j.court_id = ? GROUP BY j.id, us.full_name ORDER BY open_cases DESC", [$cid]);
?>
<div class="row g-3 mb-3">
  <?= stat_card('fa-folder-open', t('dash.total_cases'), count_cases(), 'navy', 'modules/cases.php') ?>
  <?= stat_card('fa-hourglass-half', t('dash.pending_cases'), count_cases('c.status IN (' . pending_status_sql() . ')'), 'red', 'modules/cases.php?status=pending') ?>
  <?= stat_card('fa-circle-check', t('dash.closed_cases'), count_cases("c.status IN ('closed','archived')"), 'green', 'modules/cases.php?status=closed') ?>
  <?= stat_card('fa-calendar-days', t('dash.upcoming_hearings'), count_upcoming_hearings(), 'gold', 'modules/hearings.php') ?>
  <?= stat_card('fa-gavel', t('nav.judges'), (int)fetch_val('SELECT COUNT(*) FROM judges WHERE court_id = ?', [$cid]), 'navy', 'modules/judges.php') ?>
  <?= stat_card('fa-scale-balanced', t('nav.lawyers'), (int)fetch_val('SELECT COUNT(*) FROM lawyers WHERE court_id = ?', [$cid]), 'gold', 'modules/lawyers.php') ?>
  <?= stat_card('fa-user-tie', t('nav.clients'), (int)fetch_val('SELECT COUNT(*) FROM clients WHERE court_id = ?', [$cid]), 'green', 'modules/clients.php') ?>
  <?= stat_card('fa-user-shield', t('dash.staff'), (int)fetch_val("SELECT COUNT(*) FROM users WHERE court_id = ? AND role = 'clerk'", [$cid]), 'navy', 'modules/users.php') ?>
</div>
<div class="row g-3 mb-3">
  <?= chart_box('chStatus', t('dash.cases_by_status'), 'doughnut', $stL, $stD, '', 'col-lg-4') ?>
  <?= chart_box('chType', t('dash.cases_by_type'), 'bar', $tyL, $tyD, t('dash.total_cases'), 'col-lg-4') ?>
  <?= chart_box('chMonth', t('dash.monthly'), 'line', $mL, $mD, t('dash.total_cases'), 'col-lg-4') ?>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.upcoming_hearings')) ?></div><?= render_hearing_table(upcoming_hearings(6)) ?></div></div>
  <div class="col-lg-5"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('rep.judge_workload')) ?></div>
    <div class="table-responsive"><table class="table mb-0"><thead><tr><th><?= e(t('nav.judges')) ?></th><th><?= e(t('rep.assigned')) ?></th><th><?= e(t('rep.open')) ?></th></tr></thead><tbody>
    <?php foreach ($workload as $w): ?><tr><td><?= e($w['full_name']) ?></td><td><?= (int)$w['assigned'] ?></td><td><span class="badge text-bg-warning"><?= (int)$w['open_cases'] ?></span></td></tr><?php endforeach; ?>
    <?php if (!$workload): ?><tr><td colspan="3" class="text-center text-muted"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
    </tbody></table></div></div></div>
</div>
<div class="card shadow-sm mt-3"><div class="card-header fw-semibold"><?= e(t('dash.recent_cases')) ?></div><?= render_case_table(recent_cases(6)) ?></div>
