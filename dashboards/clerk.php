<?php
/* Court Clerk dashboard - registration and scheduling shortcuts. */
$month = count_cases("DATE_FORMAT(c.filing_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
[$w, $p] = case_scope('c');
$docs = (int)fetch_val("SELECT COUNT(*) FROM documents d JOIN cases c ON c.id = d.case_id WHERE $w", $p);
?>
<div class="row g-3 mb-3">
  <?= stat_card('fa-folder-open', t('dash.total_cases'), count_cases(), 'navy', 'modules/cases.php') ?>
  <?= stat_card('fa-file-circle-plus', t('dash.registered_month'), $month, 'gold', 'modules/cases.php') ?>
  <?= stat_card('fa-hourglass-half', t('dash.pending_cases'), count_cases('c.status IN (' . pending_status_sql() . ')'), 'red', 'modules/cases.php?status=pending') ?>
  <?= stat_card('fa-file-lines', t('nav.documents'), $docs, 'green', 'modules/documents.php') ?>
</div>
<div class="card shadow-sm mb-3"><div class="card-body d-flex flex-wrap gap-2">
  <a class="btn btn-navy" href="<?= e(url('modules/case_form.php')) ?>"><i class="fa-solid fa-circle-plus me-1"></i><?= e(t('nav.register_case')) ?></a>
  <a class="btn btn-outline-secondary" href="<?= e(url('modules/clients.php')) ?>"><i class="fa-solid fa-user-plus me-1"></i><?= e(t('client.add')) ?></a>
  <a class="btn btn-outline-secondary" href="<?= e(url('modules/hearings.php?open=1')) ?>"><i class="fa-solid fa-calendar-plus me-1"></i><?= e(t('hearing.schedule')) ?></a>
  <a class="btn btn-outline-secondary" href="<?= e(url('modules/documents.php?open=1')) ?>"><i class="fa-solid fa-upload me-1"></i><?= e(t('doc.upload')) ?></a>
</div></div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.recent_cases')) ?></div><?= render_case_table(recent_cases(8)) ?></div></div>
  <div class="col-lg-5"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.upcoming_hearings')) ?></div><?= render_hearing_table(upcoming_hearings(6)) ?></div></div>
</div>
