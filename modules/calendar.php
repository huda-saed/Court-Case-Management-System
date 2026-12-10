<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('cases.view');
$pageTitle = t('nav.calendar');
$active = 'calendar';
$m = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', qs('m')) ? qs('m') : date('Y-m');
$first = strtotime($m . '-01');
$days = (int)date('t', $first);
$startDow = (int)date('N', $first);                      // 1 = Monday
[$w, $p] = case_scope('c');
$rows = fetch_all("SELECT h.id, h.case_id, h.hearing_date, h.hearing_time, h.status, h.courtroom, c.case_number
                   FROM hearings h JOIN cases c ON c.id = h.case_id WHERE $w AND h.hearing_date BETWEEN ? AND ? ORDER BY h.hearing_time",
                  array_merge($p, [$m . '-01', $m . '-' . str_pad((string)$days, 2, '0', STR_PAD_LEFT)]));
$byDay = [];
foreach ($rows as $r) $byDay[(int)substr($r['hearing_date'], 8, 2)][] = $r;
$prev = date('Y-m', strtotime('-1 month', $first));
$next = date('Y-m', strtotime('+1 month', $first));
$dayKeys = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e(t('month.' . (int)date('n', $first))) ?> <?= e(date('Y', $first)) ?></h1>
  <div class="btn-group"><a class="btn btn-outline-secondary" href="?m=<?= $prev ?>"><i class="fa-solid fa-chevron-left"></i></a><a class="btn btn-outline-secondary" href="?m=<?= date('Y-m') ?>"><?= e(t('cal.today')) ?></a><a class="btn btn-outline-secondary" href="?m=<?= $next ?>"><i class="fa-solid fa-chevron-right"></i></a></div></div>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-bordered cal mb-0" style="min-width:760px"><thead><tr>
<?php foreach ($dayKeys as $dk): ?><th class="text-center"><?= e(t('cal.' . $dk)) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php
$cell = 1 - ($startDow - 1);
while ($cell <= $days) {
    echo '<tr>';
    for ($i = 0; $i < 7; $i++, $cell++) {
        if ($cell < 1 || $cell > $days) { echo '<td class="bg-body-tertiary"></td>'; continue; }
        $isToday = $m . '-' . str_pad((string)$cell, 2, '0', STR_PAD_LEFT) === date('Y-m-d');
        echo '<td class="' . ($isToday ? 'today' : '') . '"><div class="day">' . $cell . '</div>';
        foreach ($byDay[$cell] ?? [] as $ev) {
            $cls = $ev['status'] === 'completed' ? 'done' : ($ev['status'] === 'scheduled' ? '' : 'off');
            echo '<a class="ev ' . $cls . '" href="' . e(url('modules/case_view.php?id=' . (int)$ev['case_id'] . '&tab=hearings')) . '" title="' . e($ev['case_number'] . ' — ' . $ev['courtroom']) . '">'
               . e(fmt_time($ev['hearing_time'])) . ' ' . e($ev['case_number']) . '</a>';
        }
        echo '</td>';
    }
    echo '</tr>';
}
?>
</tbody></table></div></div>
<div class="small text-muted mt-2"><span class="badge" style="background:var(--navy-2)">&nbsp;</span> <?= e(t('state.scheduled')) ?> &nbsp; <span class="badge bg-success">&nbsp;</span> <?= e(t('state.completed')) ?> &nbsp; <span class="badge bg-secondary">&nbsp;</span> <?= e(t('state.postponed')) ?>/<?= e(t('state.cancelled')) ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
