<?php
/* Judge dashboard - only cases assigned to this judge. */
$judgeId = (int)fetch_val('SELECT id FROM judges WHERE user_id = ?', [$u['id']]);
$decided = (int)fetch_val('SELECT COUNT(*) FROM judgments WHERE judge_id = ?', [$judgeId]);
$today = upcoming_hearings(50);
$todayN = count(array_filter($today, fn($h) => $h['hearing_date'] === date('Y-m-d')));
?>
<div class="row g-3 mb-3">
  <?= stat_card('fa-folder-open', t('dash.my_cases'), count_cases(), 'navy', 'modules/cases.php') ?>
  <?= stat_card('fa-spinner', t('dash.open_cases'), count_cases('c.status IN (' . open_status_sql() . ')'), 'gold', 'modules/cases.php') ?>
  <?= stat_card('fa-calendar-day', t('dash.today_hearings'), $todayN, 'red', 'modules/hearings.php') ?>
  <?= stat_card('fa-file-signature', t('dash.judgments_issued'), $decided, 'green', 'modules/judgments.php') ?>
</div>
<div class="row g-3">
  <div class="col-lg-6"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.upcoming_hearings')) ?></div><?= render_hearing_table(array_slice($today, 0, 7)) ?></div></div>
  <div class="col-lg-6"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.my_cases')) ?></div><?= render_case_table(recent_cases(7)) ?></div></div>
</div>
