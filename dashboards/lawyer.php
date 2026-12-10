<?php
/* Lawyer dashboard - cases assigned to this lawyer. */
?>
<div class="row g-3 mb-3">
  <?= stat_card('fa-folder-open', t('dash.my_cases'), count_cases(), 'navy', 'modules/cases.php') ?>
  <?= stat_card('fa-spinner', t('dash.open_cases'), count_cases('c.status IN (' . open_status_sql() . ')'), 'gold', 'modules/cases.php') ?>
  <?= stat_card('fa-calendar-days', t('dash.upcoming_hearings'), count_upcoming_hearings(), 'red', 'modules/hearings.php') ?>
  <?= stat_card('fa-circle-check', t('dash.closed_cases'), count_cases("c.status IN ('judgment_issued','closed','archived')"), 'green', 'modules/cases.php') ?>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.my_cases')) ?></div><?= render_case_table(recent_cases(10)) ?></div></div>
  <div class="col-lg-5"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.upcoming_hearings')) ?></div><?= render_hearing_table(upcoming_hearings(8)) ?></div></div>
</div>
