<?php
/* Client dashboard - the client's own cases only. */
$notes = fetch_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$u['id']]);
$next = upcoming_hearings(1);
?>
<div class="row g-3 mb-3">
  <?= stat_card('fa-folder-open', t('dash.my_cases'), count_cases(), 'navy', 'modules/cases.php') ?>
  <?= stat_card('fa-spinner', t('dash.open_cases'), count_cases('c.status IN (' . open_status_sql() . ')'), 'gold', 'modules/cases.php') ?>
  <?= stat_card('fa-calendar-days', t('dash.upcoming_hearings'), count_upcoming_hearings(), 'red', 'modules/hearings.php') ?>
  <?= stat_card('fa-bell', t('dash.unread'), (int)fetch_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$u['id']]), 'green', 'modules/notifications.php') ?>
</div>
<?php if ($next): ?>
<div class="alert alert-warning d-flex align-items-center"><i class="fa-solid fa-gavel fa-lg me-3"></i>
  <div><strong><?= e(t('dash.next_hearing')) ?>:</strong> <?= e(fmt_date($next[0]['hearing_date'])) ?> <?= e(fmt_time($next[0]['hearing_time'])) ?> &middot;
  <?= e($next[0]['case_number']) ?> &middot; <?= e($next[0]['courtroom']) ?></div></div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-7"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('dash.my_cases')) ?></div><?= render_case_table(recent_cases(10)) ?></div></div>
  <div class="col-lg-5"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><?= e(t('nav.notifications')) ?></div>
    <ul class="list-group list-group-flush">
    <?php foreach ($notes as $n): [$nt, $nm] = render_notification($n); ?>
      <li class="list-group-item<?= $n['is_read'] ? '' : ' fw-semibold' ?>"><div><?= e($nt) ?></div><div class="small text-muted"><?= e($nm) ?> &middot; <?= e(fmt_datetime($n['created_at'])) ?></div></li>
    <?php endforeach; ?>
    <?php if (!$notes): ?><li class="list-group-item text-center text-muted"><?= e(t('common.no_records')) ?></li><?php endif; ?>
    </ul></div></div>
</div>
