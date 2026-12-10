<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('cases.view');
$pageTitle = t('nav.judgments');
$active = 'judgments';

function get_judgment(int $id): ?array
{
    [$w, $p] = case_scope('c');
    return fetch_one("SELECT g.*, c.case_number, c.status AS case_status FROM judgments g JOIN cases c ON c.id = g.case_id WHERE g.id = ? AND $w", array_merge([$id], $p));
}

if (is_post()) {
    csrf_check();
    $act = input('action'); $id = (int)input('id');
    try {
        if ($act === 'save') {
            require_perm('judgments.manage');
            if ($id) { $g = get_judgment($id) ?: abort(404, t('err.not_found')); $case = require_case((int)$g['case_id']); }
            else { $case = require_case((int)input('case_id')); }
            $cid = (int)$case['id']; $courtId = (int)$case['court_id'];
            $date = input('judgment_date'); $dec = input('decision'); $sum = input('summary'); $det = input('details');
            $err = [];
            if (!valid_date($date) || $date > date('Y-m-d')) $err[] = t('err.date');
            if (!in_array($dec, decisions(), true)) $err[] = t('err.required');
            if (mb_strlen($sum) < 10) $err[] = t('judgment.err_summary');
            $jid = (int)fetch_val("SELECT judge_id FROM case_assignments WHERE case_id = ? AND assignee_type = 'judge' AND is_active = 1 LIMIT 1", [$cid]);
            if (!$jid) $err[] = t('judgment.err_no_judge');
            if ($err) throw new RuntimeException(implode(' • ', $err));
            if ($id) {
                q('UPDATE judgments SET judgment_date = ?, decision = ?, summary = ?, details = ? WHERE id = ?', [$date, $dec, $sum, $det, $id]);
            } else {
                q('INSERT INTO judgments (court_id, case_id, judge_id, judgment_date, decision, summary, details) VALUES (?,?,?,?,?,?,?)', [$courtId, $cid, $jid, $date, $dec, $sum, $det]);
                if (in_array($case['status'], ['registered', 'under_review', 'pending', 'hearing_scheduled', 'in_progress'], true)) q("UPDATE cases SET status = 'judgment_issued' WHERE id = ?", [$cid]);
                notify_case_users($cid, 'notif.judgment_issued', ['number' => $case['case_number'], 'decision' => $dec], (int)$u['id']);
            }
            log_activity('judgment_save', 'case', $cid, $dec, $courtId);
            flash('success', t('common.saved'));
        } elseif ($act === 'delete') {
            require_perm('judgments.delete');
            $g = get_judgment($id) ?: abort(404, t('err.not_found'));
            q('DELETE FROM judgments WHERE id = ?', [$id]);
            log_activity('judgment_delete', 'case', (int)$g['case_id'], null, (int)$g['court_id']);
            flash('success', t('common.deleted'));
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('modules/judgments.php');
}

[$w, $params] = case_scope('c');
$where = 'WHERE ' . $w;
if ($s = qs('s')) { $where .= ' AND (c.case_number LIKE ? OR c.title LIKE ? OR g.summary LIKE ?)'; array_push($params, "%$s%", "%$s%", "%$s%"); }
if (in_array(qs('decision'), decisions(), true)) { $where .= ' AND g.decision = ?'; $params[] = qs('decision'); }
if ($cf = (int)qs('case_id')) { $where .= ' AND g.case_id = ?'; $params[] = $cf; }
$pg = paginate('SELECT g.*, c.case_number, c.title AS case_title, us.full_name AS judge_name',
               "FROM judgments g JOIN cases c ON c.id = g.case_id LEFT JOIN judges j ON j.id = g.judge_id LEFT JOIN users us ON us.id = j.user_id $where", $params, 'g.judgment_date DESC, g.id DESC');
$cases = [];
if (can('judgments.manage')) {
    [$w2, $p2] = case_scope('c');
    $cases = fetch_all("SELECT c.id, c.case_number, c.title FROM cases c WHERE $w2 AND c.status <> 'archived' ORDER BY c.case_number LIMIT 500", $p2);
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><?php if (can('judgments.manage')): ?><button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#formModal"><i class="fa-solid fa-plus me-1"></i><?= e(t('judgment.add')) ?></button><?php endif; ?></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get"><input type="hidden" name="case_id" value="<?= (int)qs('case_id') ?: '' ?>">
  <div class="col-md-5"><input class="form-control" name="s" placeholder="<?= e(t('common.search')) ?>" value="<?= e(qs('s')) ?>"></div>
  <div class="col-md-4"><select class="form-select" name="decision"><option value=""><?= e(t('judgment.decision')) ?>: <?= e(t('common.all')) ?></option><?= options(decisions(), 'decision.', qs('decision')) ?></select></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="judgments.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('nav.cases')) ?></th><th><?= e(t('judgment.decision')) ?></th><th><?= e(t('judgment.summary')) ?></th><th><?= e(t('case.judge')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $g): ?>
<tr><td class="text-nowrap"><?= e(fmt_date($g['judgment_date'])) ?></td><td><a href="<?= e(url('modules/case_view.php?id=' . (int)$g['case_id'] . '&tab=judgment')) ?>"><?= e($g['case_number']) ?></a><div class="small text-muted"><?= e(mb_strimwidth($g['case_title'], 0, 45, '…')) ?></div></td>
<td><span class="badge text-bg-success"><?= e(t('decision.' . $g['decision'])) ?></span></td>
<td><?= e($g['summary']) ?><?php if ($g['details']): ?><details class="small mt-1"><summary class="text-primary"><?= e(t('common.details')) ?></summary><div style="white-space:pre-line"><?= e($g['details']) ?></div></details><?php endif; ?></td><td><?= e($g['judge_name'] ?? '—') ?></td>
<td class="text-end text-nowrap"><?php if (can('judgments.manage')): ?><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formModal" data-row="<?= row_json($g, ['id', 'case_id', 'judgment_date', 'decision', 'summary', 'details']) ?>"><i class="fa-solid fa-pen"></i></button><?php endif; ?>
<?php if (can('judgments.delete')): ?><form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>
<?php if (can('judgments.manage')): ?>
<div class="modal fade" id="formModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="post" class="modal-content" data-fill>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" data-add="<?= e(t('judgment.add')) ?>" data-edit="<?= e(t('judgment.edit')) ?>"><?= e(t('judgment.add')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label"><?= e(t('nav.cases')) ?> *</label><select class="form-select" name="case_id" data-add-only required><option value="">-</option><?php foreach ($cases as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)qs('case_id') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['case_number'] . ' — ' . mb_strimwidth($c['title'], 0, 60, '…')) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.date')) ?> *</label><input type="date" class="form-control" name="judgment_date" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('judgment.decision')) ?> *</label><select class="form-select" name="decision" required><?= options(decisions(), 'decision.') ?></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('judgment.summary')) ?> *</label><textarea class="form-control" name="summary" rows="2" required minlength="10" maxlength="500"></textarea></div>
    <div class="col-12"><label class="form-label"><?= e(t('judgment.details')) ?></label><textarea class="form-control" name="details" rows="6" maxlength="10000"></textarea></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div>
</form></div></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
