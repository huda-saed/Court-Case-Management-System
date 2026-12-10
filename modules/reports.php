<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('reports.view');
$pageTitle = t('nav.reports');
$active = 'reports';
$useChart = true;

[$w, $p] = case_scope('c');
$cw = $w; $cp = $p;
$from = valid_date(qs('from')) ? qs('from') : ''; $to = valid_date(qs('to')) ? qs('to') : '';
$dateSql = ''; $dateP = [];
if ($from) { $dateSql .= ' AND c.filing_date >= ?'; $dateP[] = $from; }
if ($to)   { $dateSql .= ' AND c.filing_date <= ?'; $dateP[] = $to; }
$cw .= $dateSql; $cp = array_merge($cp, $dateP);
$pend = pending_status_sql();

$reports = [];
// 1. summary: total / pending / closed ...
$s = fetch_one("SELECT COUNT(*) AS total, SUM(c.status IN ($pend)) AS pending, SUM(c.status IN ('closed','archived')) AS closed,
                SUM(c.status IN ('hearing_scheduled','in_progress')) AS active, SUM(c.status = 'judgment_issued') AS judged FROM cases c WHERE $cw", $cp);
$reports['summary'] = ['title' => t('rep.summary'), 'headers' => [t('rep.metric'), t('rep.value')], 'rows' => [
    [t('rep.total'), (int)$s['total']], [t('rep.pending'), (int)$s['pending']], [t('rep.active'), (int)$s['active']],
    [t('rep.judged'), (int)$s['judged']], [t('rep.closed'), (int)$s['closed']]]];
// 2. by category
$rows = fetch_all("SELECT c.case_type AS k, COUNT(*) AS n FROM cases c WHERE $cw GROUP BY c.case_type ORDER BY n DESC", $cp);
$reports['by_category'] = ['title' => t('rep.by_category'), 'headers' => [t('case.type'), t('rep.total')], 'rows' => array_map(fn($r) => [t('type.' . $r['k']), (int)$r['n']], $rows), 'raw' => $rows, 'prefix' => 'type.'];
// 3. by status
$rows = fetch_all("SELECT c.status AS k, COUNT(*) AS n FROM cases c WHERE $cw GROUP BY c.status ORDER BY n DESC", $cp);
$reports['by_status'] = ['title' => t('rep.by_status'), 'headers' => [t('case.status'), t('rep.total')], 'rows' => array_map(fn($r) => [t('status.' . $r['k']), (int)$r['n']], $rows)];
// 4. by court
$cpar = $dateP; $courtSql = '';
if (!is_super()) { $courtSql = ' AND ct.id = ?'; $cpar[] = (int)$u['court_id']; }
$rows = fetch_all("SELECT ct.name, COUNT(c.id) AS total, COALESCE(SUM(c.status IN ($pend)), 0) AS pending, COALESCE(SUM(c.status IN ('closed','archived')), 0) AS closed
                   FROM courts ct LEFT JOIN cases c ON c.court_id = ct.id $dateSql WHERE 1 = 1 $courtSql GROUP BY ct.id, ct.name ORDER BY total DESC", $cpar);
$reports['by_court'] = ['title' => t('rep.by_court'), 'headers' => [t('common.court'), t('rep.total'), t('rep.pending'), t('rep.closed')],
                        'rows' => array_map(fn($r) => [$r['name'], (int)$r['total'], (int)$r['pending'], (int)$r['closed']], $rows), 'raw' => $rows];
// 5. judge workload
$jp = [];
$rows = fetch_all("SELECT us.full_name, ct.name AS court, COUNT(DISTINCT a.case_id) AS assigned,
                   COUNT(DISTINCT CASE WHEN c.status IN (" . open_status_sql() . ") THEN c.id END) AS open_cases,
                   COUNT(DISTINCT CASE WHEN c.status IN ('judgment_issued','closed','archived') THEN c.id END) AS decided
                   FROM judges j JOIN users us ON us.id = j.user_id JOIN courts ct ON ct.id = j.court_id
                   LEFT JOIN case_assignments a ON a.judge_id = j.id AND a.is_active = 1 LEFT JOIN cases c ON c.id = a.case_id
                   WHERE 1 = 1" . court_clause('j.court_id', $jp) . ' GROUP BY j.id, us.full_name, ct.name ORDER BY open_cases DESC, us.full_name', $jp);
$reports['judge_workload'] = ['title' => t('rep.judge_workload'), 'headers' => [t('nav.judges'), t('common.court'), t('rep.assigned'), t('rep.open'), t('rep.decided')],
                              'rows' => array_map(fn($r) => [$r['full_name'], $r['court'], (int)$r['assigned'], (int)$r['open_cases'], (int)$r['decided']], $rows)];
// 6. upcoming hearings (next 30 days)
$rows = fetch_all("SELECT h.hearing_date, h.hearing_time, c.case_number, c.title, h.courtroom, us.full_name AS judge
                   FROM hearings h JOIN cases c ON c.id = h.case_id LEFT JOIN judges j ON j.id = h.judge_id LEFT JOIN users us ON us.id = j.user_id
                   WHERE $w AND h.status = 'scheduled' AND h.hearing_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                   ORDER BY h.hearing_date, h.hearing_time", $p);
$reports['upcoming'] = ['title' => t('rep.upcoming'), 'headers' => [t('common.date'), t('common.time'), t('case.number'), t('case.title'), t('hearing.courtroom'), t('case.judge')],
                        'rows' => array_map(fn($r) => [fmt_date($r['hearing_date']), fmt_time($r['hearing_time']), $r['case_number'], $r['title'], $r['courtroom'], $r['judge'] ?? '—'], $rows)];
// 7. monthly statistics (last 12 months, independent of the date filter)
[$mL, $mD] = cases_monthly(12);
$reports['monthly'] = ['title' => t('rep.monthly'), 'headers' => [t('rep.month'), t('rep.total')], 'rows' => array_map(null, $mL, $mD)];

/* ---------- exports ---------- */
$exp = qs('export');
if ($exp === 'excel' || $exp === 'csv') {
    $keys = qs('r') === 'all' ? array_keys($reports) : (isset($reports[qs('r')]) ? [qs('r')] : []);
    if (!$keys) abort(404, t('err.not_found'));
    log_activity('report_export', 'report', null, qs('r') . ' ' . $exp);
    $fname = 'report_' . qs('r') . '_' . date('Ymd');
    if ($exp === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($keys as $k) { fputcsv($out, [$reports[$k]['title']]); fputcsv($out, $reports[$k]['headers']); foreach ($reports[$k]['rows'] as $r) fputcsv($out, $r); fputcsv($out, []); }
        fclose($out); exit;
    }
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset=\"utf-8\"></head><body>";
    foreach ($keys as $k) {
        echo '<h3>' . e($reports[$k]['title']) . '</h3><table border="1"><tr>';
        foreach ($reports[$k]['headers'] as $h) echo '<th style="background:#0b2447;color:#fff">' . e($h) . '</th>';
        echo '</tr>';
        foreach ($reports[$k]['rows'] as $r) { echo '<tr>'; foreach ($r as $c) echo '<td>' . e($c) . '</td>'; echo '</tr>'; }
        echo '</table><br>';
    }
    echo '</body></html>';
    exit;
}

require __DIR__ . '/../includes/header.php';
$qsBase = http_build_query(['from' => $from, 'to' => $to]);
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><div class="d-flex gap-2 no-print flex-wrap">
  <a class="btn btn-outline-success" href="?<?= e($qsBase) ?>&export=excel&r=all"><i class="fa-solid fa-file-excel me-1"></i><?= e(t('rep.export_all')) ?></a>
  <button class="btn btn-outline-danger" onclick="window.print()"><i class="fa-solid fa-file-pdf me-1"></i><?= e(t('rep.print_pdf')) ?></button></div></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row no-print" method="get">
  <div class="col-md-3"><label class="form-label small mb-0"><?= e(t('common.from')) ?></label><input type="date" class="form-control" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-3"><label class="form-label small mb-0"><?= e(t('common.to')) ?></label><input type="date" class="form-control" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-navy"><i class="fa-solid fa-filter me-1"></i><?= e(t('common.filter')) ?></button><a class="btn btn-outline-secondary" href="reports.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="row g-3 mb-3">
  <?= stat_card('fa-folder-open', t('rep.total'), (int)$s['total'], 'navy') ?>
  <?= stat_card('fa-hourglass-half', t('rep.pending'), (int)$s['pending'], 'red') ?>
  <?= stat_card('fa-spinner', t('rep.active'), (int)$s['active'], 'gold') ?>
  <?= stat_card('fa-circle-check', t('rep.closed'), (int)$s['closed'], 'green') ?>
</div>
<div class="row g-3 mb-3">
  <?php [$cL, $cD] = group_to_chart($reports['by_category']['raw'], 'type.'); ?>
  <?= chart_box('rcCat', t('rep.by_category'), 'doughnut', $cL, $cD, '', 'col-lg-4') ?>
  <?= chart_box('rcCourt', t('rep.by_court'), 'bar', array_column($reports['by_court']['raw'], 'name'), array_map('intval', array_column($reports['by_court']['raw'], 'total')), t('rep.total'), 'col-lg-4') ?>
  <?= chart_box('rcMonth', t('rep.monthly'), 'line', $mL, $mD, t('rep.total'), 'col-lg-4') ?>
</div>
<?php foreach ($reports as $key => $rp): if ($key === 'summary') continue; ?>
<div class="card shadow-sm mb-3"><div class="card-header d-flex justify-content-between align-items-center"><span class="fw-semibold"><?= e($rp['title']) ?></span>
  <span class="no-print"><a class="btn btn-sm btn-outline-success" href="?<?= e($qsBase) ?>&export=excel&r=<?= e($key) ?>"><i class="fa-solid fa-file-excel"></i> Excel</a>
  <a class="btn btn-sm btn-outline-secondary" href="?<?= e($qsBase) ?>&export=csv&r=<?= e($key) ?>"><i class="fa-solid fa-file-csv"></i> CSV</a></span></div>
<div class="table-responsive"><table class="table table-sm table-striped align-middle mb-0"><thead><tr><?php foreach ($rp['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($rp['rows'] as $r): ?><tr><?php foreach ($r as $c): ?><td><?= e($c) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php if (!$rp['rows']): ?><tr><td colspan="<?= count($rp['headers']) ?>" class="text-center text-muted py-3"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
