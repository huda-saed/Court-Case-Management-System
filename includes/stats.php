<?php
/* Dashboard / report helpers. Every query goes through case_scope(), so statistics respect RBAC + court isolation. */
function count_cases(string $where = '', array $params = []): int
{
    [$w, $p] = case_scope('c');
    return (int)fetch_val("SELECT COUNT(*) FROM cases c WHERE $w" . ($where !== '' ? " AND $where" : ''), array_merge($p, $params));
}
function cases_group(string $col): array
{
    $col = $col === 'status' ? 'status' : 'case_type';
    [$w, $p] = case_scope('c');
    return fetch_all("SELECT c.$col AS k, COUNT(*) AS n FROM cases c WHERE $w GROUP BY c.$col ORDER BY n DESC", $p);
}
function cases_monthly(int $months = 12): array
{
    [$w, $p] = case_scope('c');
    $rows = fetch_all("SELECT DATE_FORMAT(c.filing_date, '%Y-%m') AS ym, COUNT(*) AS n FROM cases c
                       WHERE $w AND c.filing_date >= DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL " . ($months - 1) . " MONTH)
                       GROUP BY ym", $p);
    $map = array_column($rows, 'n', 'ym');
    $labels = []; $data = [];
    for ($i = $months - 1; $i >= 0; $i--) {
        $ts = mktime(0, 0, 0, (int)date('n') - $i, 1, (int)date('Y'));
        $labels[] = date('M Y', $ts);
        $data[] = (int)($map[date('Y-m', $ts)] ?? 0);
    }
    return [$labels, $data];
}
function count_upcoming_hearings(): int
{
    [$w, $p] = case_scope('c');
    return (int)fetch_val("SELECT COUNT(*) FROM hearings h JOIN cases c ON c.id = h.case_id WHERE $w AND h.status = 'scheduled' AND h.hearing_date >= CURDATE()", $p);
}
function upcoming_hearings(int $limit = 8): array
{
    [$w, $p] = case_scope('c');
    return fetch_all("SELECT h.*, c.case_number, c.title, u.full_name AS judge_name
                      FROM hearings h JOIN cases c ON c.id = h.case_id
                      LEFT JOIN judges j ON j.id = h.judge_id LEFT JOIN users u ON u.id = j.user_id
                      WHERE $w AND h.status = 'scheduled' AND h.hearing_date >= CURDATE()
                      ORDER BY h.hearing_date, h.hearing_time LIMIT " . (int)$limit, $p);
}
function recent_cases(int $limit = 8): array
{
    [$w, $p] = case_scope('c');
    return fetch_all("SELECT c.id, c.case_number, c.title, c.case_type, c.status, c.priority, c.next_hearing_date, ct.name AS court_name, " . case_extra_cols() . "
                      FROM cases c JOIN courts ct ON ct.id = c.court_id WHERE $w ORDER BY c.created_at DESC, c.id DESC LIMIT " . (int)$limit, $p);
}

function stat_card(string $icon, string $label, $value, string $tone = 'navy', ?string $href = null): string
{
    $inner = '<div class="stat-card tone-' . e($tone) . '"><div class="stat-icon"><i class="fa-solid ' . e($icon) . '"></i></div>'
           . '<div><div class="stat-value">' . e((string)$value) . '</div><div class="stat-label">' . e($label) . '</div></div></div>';
    return '<div class="col-6 col-xl-3">' . ($href ? '<a class="text-decoration-none" href="' . e(url($href)) . '">' . $inner . '</a>' : $inner) . '</div>';
}

function chart_script(string $id, string $type, array $labels, array $data, string $label = ''): void
{
    $pal = ['#0b2447', '#c9a227', '#19376d', '#576cbc', '#8fb3d9', '#2e7d32', '#b23a48', '#6c757d'];
    $line = $type === 'line';
    $bg = $line ? 'rgba(201,162,39,.25)' : $pal;
    $bd = $line ? '#c9a227' : $pal;
    $pie = in_array($type, ['doughnut', 'pie'], true);
    $scales = $pie ? '' : ',scales:{y:{beginAtZero:true,ticks:{precision:0}}}';
    echo '<script>document.addEventListener("DOMContentLoaded",function(){var c=document.getElementById(' . jsj($id) . ');if(!c||typeof Chart==="undefined")return;'
       . 'new Chart(c,{type:' . jsj($type) . ',data:{labels:' . jsj($labels) . ',datasets:[{label:' . jsj($label) . ',data:' . jsj($data)
       . ',backgroundColor:' . jsj($bg) . ',borderColor:' . jsj($bd) . ',borderWidth:' . ($line ? 2 : 1) . ',fill:' . ($line ? 'true' : 'false') . ',tension:.3}]},'
       . 'options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:' . ($pie ? 'true' : 'false') . ',position:"bottom"}}' . $scales . '}});});</script>';
}
function chart_box(string $id, string $title, string $type, array $labels, array $data, string $label = '', string $col = 'col-lg-4'): string
{
    ob_start();
    echo '<div class="' . e($col) . '"><div class="card shadow-sm h-100"><div class="card-header fw-semibold">' . e($title) . '</div><div class="card-body">';
    if (array_sum($data) === 0) echo '<div class="text-center text-muted py-5">' . e(t('common.no_records')) . '</div>';
    else { echo '<div style="height:260px"><canvas id="' . e($id) . '"></canvas></div>'; chart_script($id, $type, $labels, $data, $label); }
    echo '</div></div></div>';
    return (string)ob_get_clean();
}
/** Turns [['k'=>..,'n'=>..]] rows into [labels, values] using a translation prefix. */
function group_to_chart(array $rows, string $prefix): array
{
    return [array_map(fn($r) => t($prefix . $r['k']), $rows), array_map(fn($r) => (int)$r['n'], $rows)];
}

function render_case_table(array $rows, bool $showCourt = false): string
{
    if (!$rows) return '<div class="text-center text-muted py-4">' . e(t('common.no_records')) . '</div>';
    $h = '<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>' . e(t('case.number')) . '</th><th>' . e(t('case.title')) . '</th><th>' . e(t('case.type')) . '</th>'
       . ($showCourt ? '<th>' . e(t('common.court')) . '</th>' : '') . '<th>' . e(t('case.status')) . '</th><th>' . e(t('case.next_hearing')) . '</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr><td><a class="fw-semibold" href="' . e(url('modules/case_view.php?id=' . (int)$r['id'])) . '">' . e($r['case_number']) . '</a></td>'
            . '<td>' . e(mb_strimwidth($r['title'], 0, 60, '…')) . '</td><td>' . e(t('type.' . $r['case_type'])) . '</td>'
            . ($showCourt ? '<td>' . e($r['court_name'] ?? '') . '</td>' : '')
            . '<td>' . badge_status($r['status']) . '</td><td>' . e(fmt_date($r['next_hearing_date'])) . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
}
function render_hearing_table(array $rows): string
{
    if (!$rows) return '<div class="text-center text-muted py-4">' . e(t('common.no_records')) . '</div>';
    $h = '<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>' . e(t('common.date')) . '</th><th>' . e(t('case.title')) . '</th><th>' . e(t('hearing.courtroom')) . '</th><th>' . e(t('nav.judges')) . '</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $h .= '<tr><td class="text-nowrap"><i class="fa-regular fa-calendar me-1 text-gold"></i>' . e(fmt_date($r['hearing_date'])) . ' <span class="text-muted">' . e(fmt_time($r['hearing_time'])) . '</span></td>'
            . '<td><a href="' . e(url('modules/case_view.php?id=' . (int)$r['case_id'])) . '">' . e($r['case_number']) . '</a><div class="small text-muted">' . e(mb_strimwidth($r['title'], 0, 45, '…')) . '</div></td>'
            . '<td>' . e($r['courtroom']) . '</td><td>' . e($r['judge_name'] ?? '—') . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
}
