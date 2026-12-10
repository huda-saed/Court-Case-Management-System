<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('cases.view');
$pageTitle = t('nav.hearings');
$active = 'hearings';

function get_hearing(int $id): ?array
{
    [$w, $p] = case_scope('c');
    return fetch_one("SELECT h.*, c.case_number, c.status AS case_status FROM hearings h JOIN cases c ON c.id = h.case_id WHERE h.id = ? AND $w", array_merge([$id], $p));
}

if (is_post()) {
    csrf_check();
    $act = input('action'); $id = (int)input('id');
    try {
        if ($act === 'save') {
            require_perm('hearings.manage');
            if ($id) {
                $h = get_hearing($id) ?: abort(404, t('err.not_found'));
                $case = require_case((int)$h['case_id']);
            } else {
                $case = require_case((int)input('case_id'));
            }
            $cid = (int)$case['id']; $courtId = (int)$case['court_id'];
            if (in_array($case['status'], closed_statuses(), true)) throw new RuntimeException(t('hearing.err_closed'));
            $date = input('hearing_date'); $time = input('hearing_time'); $room = input('courtroom') ?: 'Courtroom 1';
            $type = input('hearing_type'); $notes = input('notes'); $judgeId = (int)input('judge_id');
            $status = $id && in_array(input('status'), hearing_statuses(), true) ? input('status') : 'scheduled';
            $err = [];
            if (!valid_date($date)) $err[] = t('err.date');
            elseif (!$id && $date < date('Y-m-d')) $err[] = t('hearing.err_past');
            if (!valid_time($time)) $err[] = t('hearing.err_time');
            if (!in_array($type, hearing_types(), true)) $err[] = t('err.required');
            if ($judgeId && !fetch_val('SELECT COUNT(*) FROM judges WHERE id = ? AND court_id = ?', [$judgeId, $courtId])) $err[] = t('err.judge');
            if (!$judgeId) $judgeId = (int)fetch_val("SELECT judge_id FROM case_assignments WHERE case_id = ? AND assignee_type = 'judge' AND is_active = 1 LIMIT 1", [$cid]);
            if (!$err && $judgeId && $status === 'scheduled'
                && fetch_val("SELECT COUNT(*) FROM hearings WHERE judge_id = ? AND hearing_date = ? AND hearing_time = ? AND status = 'scheduled' AND id <> ?", [$judgeId, $date, $time, $id])) {
                $err[] = t('hearing.err_conflict');
            }
            if ($err) throw new RuntimeException(implode(' • ', $err));
            if ($id) {
                $changed = $h['hearing_date'] !== $date || substr((string)$h['hearing_time'], 0, 5) !== substr($time, 0, 5);
                q('UPDATE hearings SET judge_id = ?, hearing_date = ?, hearing_time = ?, courtroom = ?, hearing_type = ?, status = ?, notes = ? WHERE id = ?',
                  [$judgeId ?: null, $date, $time, $room, $type, $status, $notes, $id]);
                log_activity('hearing_update', 'case', $cid, $date . ' ' . $time, $courtId);
                if ($changed) notify_case_users($cid, 'notif.hearing_updated', ['number' => $case['case_number'], 'date' => fmt_date($date), 'time' => fmt_time($time)], (int)$u['id']);
            } else {
                q('INSERT INTO hearings (court_id, case_id, judge_id, hearing_date, hearing_time, courtroom, hearing_type, status, notes, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)',
                  [$courtId, $cid, $judgeId ?: null, $date, $time, $room, $type, 'scheduled', $notes, $u['id']]);
                if (in_array($case['status'], ['registered', 'under_review', 'pending'], true)) q("UPDATE cases SET status = 'hearing_scheduled' WHERE id = ?", [$cid]);
                log_activity('hearing_schedule', 'case', $cid, $date . ' ' . $time, $courtId);
                notify_case_users($cid, 'notif.hearing_scheduled', ['number' => $case['case_number'], 'date' => fmt_date($date), 'time' => fmt_time($time)], (int)$u['id']);
            }
            refresh_next_hearing($cid);
            flash('success', t('common.saved'));
        } elseif ($act === 'outcome') {
            require_perm('hearings.outcome');
            $h = get_hearing($id) ?: abort(404, t('err.not_found'));
            $st = input('status'); $out = input('outcome');
            if (!in_array($st, ['completed', 'postponed', 'cancelled'], true)) throw new RuntimeException(t('err.required'));
            if (mb_strlen($out) < 3) throw new RuntimeException(t('hearing.err_outcome'));
            q('UPDATE hearings SET status = ?, outcome = ? WHERE id = ?', [$st, $out, $id]);
            if ($st === 'completed' && $h['case_status'] === 'hearing_scheduled') q("UPDATE cases SET status = 'in_progress' WHERE id = ?", [$h['case_id']]);
            refresh_next_hearing((int)$h['case_id']);
            log_activity('hearing_outcome', 'case', (int)$h['case_id'], $st . ': ' . mb_substr($out, 0, 120), (int)$h['court_id']);
            notify_case_users((int)$h['case_id'], 'notif.hearing_outcome', ['number' => $h['case_number'], 'hstatus' => $st], (int)$u['id']);
            flash('success', t('common.saved'));
        } elseif ($act === 'delete') {
            require_perm('hearings.manage');
            $h = get_hearing($id) ?: abort(404, t('err.not_found'));
            q('DELETE FROM hearings WHERE id = ?', [$id]);
            refresh_next_hearing((int)$h['case_id']);
            log_activity('hearing_delete', 'case', (int)$h['case_id'], null, (int)$h['court_id']);
            flash('success', t('common.deleted'));
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('modules/hearings.php' . (input('back_case') ? '?case_id=' . (int)input('back_case') : ''));
}

[$w, $params] = case_scope('c');
$where = 'WHERE ' . $w;
if ($s = qs('s')) { $where .= ' AND (c.case_number LIKE ? OR c.title LIKE ?)'; array_push($params, "%$s%", "%$s%"); }
if (in_array(qs('status'), hearing_statuses(), true)) { $where .= ' AND h.status = ?'; $params[] = qs('status'); }
if (valid_date(qs('from'))) { $where .= ' AND h.hearing_date >= ?'; $params[] = qs('from'); }
if (valid_date(qs('to'))) { $where .= ' AND h.hearing_date <= ?'; $params[] = qs('to'); }
if ($cf = (int)qs('case_id')) { $where .= ' AND h.case_id = ?'; $params[] = $cf; }
$pg = paginate('SELECT h.*, c.case_number, c.title AS case_title, us.full_name AS judge_name',
               "FROM hearings h JOIN cases c ON c.id = h.case_id LEFT JOIN judges j ON j.id = h.judge_id LEFT JOIN users us ON us.id = j.user_id $where", $params, 'h.hearing_date DESC, h.hearing_time DESC');

$openCases = []; $judgesAll = [];
if (can('hearings.manage')) {
    [$w2, $p2] = case_scope('c');
    $openCases = fetch_all("SELECT c.id, c.case_number, c.title FROM cases c WHERE $w2 AND c.status NOT IN ('closed','archived') ORDER BY c.case_number LIMIT 500", $p2);
    $jp = [];
    $judgesAll = fetch_all("SELECT j.id, us.full_name, ct.code FROM judges j JOIN users us ON us.id = j.user_id JOIN courts ct ON ct.id = j.court_id WHERE us.status = 'active'" . court_clause('j.court_id', $jp) . ' ORDER BY us.full_name', $jp);
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><div class="d-flex gap-2">
  <a class="btn btn-outline-secondary" href="<?= e(url('modules/calendar.php')) ?>"><i class="fa-solid fa-calendar-check me-1"></i><?= e(t('nav.calendar')) ?></a>
  <?php if (can('hearings.manage')): ?><button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#formModal"><i class="fa-solid fa-calendar-plus me-1"></i><?= e(t('hearing.schedule')) ?></button><?php endif; ?></div></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get">
  <input type="hidden" name="case_id" value="<?= (int)qs('case_id') ?: '' ?>">
  <div class="col-md-3"><input class="form-control" name="s" placeholder="<?= e(t('case.search_ph')) ?>" value="<?= e(qs('s')) ?>"></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value=""><?= e(t('common.status')) ?>: <?= e(t('common.all')) ?></option><?php foreach (hearing_statuses() as $hs): ?><option value="<?= $hs ?>"<?= qs('status') === $hs ? ' selected' : '' ?>><?= e(t('state.' . $hs)) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input type="date" class="form-control" name="from" value="<?= e(qs('from')) ?>" title="<?= e(t('common.from')) ?>"></div>
  <div class="col-md-2"><input type="date" class="form-control" name="to" value="<?= e(qs('to')) ?>" title="<?= e(t('common.to')) ?>"></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="hearings.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('nav.cases')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('hearing.courtroom')) ?></th><th><?= e(t('case.judge')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $h): ?>
<tr><td class="text-nowrap fw-semibold"><?= e(fmt_date($h['hearing_date'])) ?><div class="small text-muted"><?= e(fmt_time($h['hearing_time'])) ?></div></td>
<td><a href="<?= e(url('modules/case_view.php?id=' . (int)$h['case_id'])) ?>"><?= e($h['case_number']) ?></a><div class="small text-muted"><?= e(mb_strimwidth($h['case_title'], 0, 45, '…')) ?></div></td>
<td><?= e(t('htype.' . $h['hearing_type'])) ?></td><td><?= e($h['courtroom']) ?></td><td><?= e($h['judge_name'] ?? '—') ?></td>
<td><?= badge_status($h['status']) ?><?php if ($h['outcome']): ?><div class="small text-muted"><?= e(mb_strimwidth($h['outcome'], 0, 50, '…')) ?></div><?php endif; ?></td>
<td class="text-end text-nowrap">
<?php if (can('hearings.outcome') && $h['status'] === 'scheduled'): ?><button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#outcomeModal" data-row="<?= e(jsj(['id' => $h['id'], 'outcome' => $h['outcome'], 'status' => 'completed'])) ?>" title="<?= e(t('hearing.record_outcome')) ?>"><i class="fa-solid fa-clipboard-check"></i></button><?php endif; ?>
<?php if (can('hearings.manage')): ?><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formModal" data-row="<?= row_json($h, ['id', 'case_id', 'judge_id', 'hearing_date', 'hearing_time', 'courtroom', 'hearing_type', 'status', 'notes']) ?>"><i class="fa-solid fa-pen"></i></button>
<form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>

<?php if (can('hearings.manage')): ?>
<div class="modal fade" id="formModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="post" class="modal-content" data-fill>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" data-add="<?= e(t('hearing.schedule')) ?>" data-edit="<?= e(t('hearing.edit')) ?>"><?= e(t('hearing.schedule')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label"><?= e(t('nav.cases')) ?> *</label><select class="form-select" name="case_id" data-add-only required><option value="">-</option><?php foreach ($openCases as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)qs('case_id') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['case_number'] . ' — ' . mb_strimwidth($c['title'], 0, 60, '…')) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.date')) ?> *</label><input type="date" class="form-control" name="hearing_date" required></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.time')) ?> *</label><input type="time" class="form-control" name="hearing_time" required value="09:00"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('hearing.courtroom')) ?></label><input class="form-control" name="courtroom" maxlength="50" value="Courtroom 1"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.type')) ?></label><select class="form-select" name="hearing_type"><?= options(hearing_types(), 'htype.') ?></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('case.judge')) ?></label><select class="form-select" name="judge_id"><option value=""><?= e(t('hearing.default_judge')) ?></option><?php foreach ($judgesAll as $j): ?><option value="<?= (int)$j['id'] ?>"><?= e($j['full_name']) ?><?= is_super() ? ' (' . e($j['code']) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.status')) ?></label><select class="form-select" name="status"><?php foreach (hearing_statuses() as $hs): ?><option value="<?= $hs ?>"><?= e(t('state.' . $hs)) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('common.notes')) ?></label><textarea class="form-control" name="notes" rows="2" maxlength="1000"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div>
</form></div></div>
<?php endif; ?>
<?php if (can('hearings.outcome')): ?>
<div class="modal fade" id="outcomeModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content" data-fill><?= csrf_field() ?><input type="hidden" name="action" value="outcome"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title"><?= e(t('hearing.record_outcome')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label"><?= e(t('common.status')) ?></label><select class="form-select" name="status"><?php foreach (['completed', 'postponed', 'cancelled'] as $hs): ?><option value="<?= $hs ?>"><?= e(t('state.' . $hs)) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('hearing.outcome')) ?> *</label><textarea class="form-control" name="outcome" rows="4" required minlength="3" maxlength="2000"></textarea></div>
  </div><div class="modal-footer"><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div></form></div></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
