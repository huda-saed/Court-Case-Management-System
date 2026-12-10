<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('cases.view');
$pageTitle = t('nav.cases');
$active = 'cases';

if (is_post()) {
    csrf_check();
    require_perm('cases.delete');
    if (input('action') === 'delete') {
        $c = require_case((int)input('id'));
        $files = fetch_all('SELECT stored_name FROM documents WHERE case_id = ?', [$c['id']]);
        q('DELETE FROM cases WHERE id = ?', [$c['id']]);          // parties, hearings, documents, judgments cascade
        foreach ($files as $f) { $p = UPLOAD_DIR . basename($f['stored_name']); if (is_file($p)) @unlink($p); }
        log_activity('case_delete', 'case', (int)$c['id'], $c['case_number'], (int)$c['court_id']);
        flash('success', t('common.deleted'));
    }
    redirect('modules/cases.php');
}

[$w, $params] = case_scope('c');
$where = 'WHERE ' . $w;
if ($s = qs('s')) {
    $where .= ' AND (c.case_number LIKE ? OR c.title LIKE ? OR EXISTS (SELECT 1 FROM case_parties pp WHERE pp.case_id = c.id AND pp.name LIKE ?))';
    array_push($params, "%$s%", "%$s%", "%$s%");
}
if (in_array(qs('status'), case_statuses(), true)) { $where .= ' AND c.status = ?'; $params[] = qs('status'); }
if (in_array(qs('type'), case_types(), true)) { $where .= ' AND c.case_type = ?'; $params[] = qs('type'); }
if (in_array(qs('priority'), priorities(), true)) { $where .= ' AND c.priority = ?'; $params[] = qs('priority'); }
if (is_super() && ($cf = (int)qs('court'))) { $where .= ' AND c.court_id = ?'; $params[] = $cf; }
if (valid_date(qs('from'))) { $where .= ' AND c.filing_date >= ?'; $params[] = qs('from'); }
if (valid_date(qs('to'))) { $where .= ' AND c.filing_date <= ?'; $params[] = qs('to'); }
$pg = paginate('SELECT c.id, c.case_number, c.title, c.case_type, c.status, c.priority, c.filing_date, c.next_hearing_date, ct.name AS court_name, ' . case_extra_cols(),
               "FROM cases c JOIN courts ct ON ct.id = c.court_id $where", $params, 'c.filing_date DESC, c.id DESC');
$courts = is_super() ? fetch_all('SELECT id, name FROM courts ORDER BY name') : [];
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1>
  <?php if (can('cases.create')): ?><a class="btn btn-navy" href="<?= e(url('modules/case_form.php')) ?>"><i class="fa-solid fa-plus me-1"></i><?= e(t('nav.register_case')) ?></a><?php endif; ?></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get">
  <div class="col-md-3"><input class="form-control" name="s" placeholder="<?= e(t('case.search_ph')) ?>" value="<?= e(qs('s')) ?>"></div>
  <div class="col-md-2"><select class="form-select" name="status"><option value=""><?= e(t('case.status')) ?>: <?= e(t('common.all')) ?></option><?= options(case_statuses(), 'status.', qs('status')) ?></select></div>
  <div class="col-md-2"><select class="form-select" name="type"><option value=""><?= e(t('case.type')) ?>: <?= e(t('common.all')) ?></option><?= options(case_types(), 'type.', qs('type')) ?></select></div>
  <div class="col-md-2"><select class="form-select" name="priority"><option value=""><?= e(t('case.priority')) ?>: <?= e(t('common.all')) ?></option><?= options(priorities(), 'priority.', qs('priority')) ?></select></div>
  <?php if (is_super()): ?><div class="col-md-3"><select class="form-select" name="court"><option value=""><?= e(t('common.court')) ?>: <?= e(t('common.all')) ?></option>
    <?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)qs('court') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
  <div class="col-md-2"><input type="date" class="form-control" name="from" value="<?= e(qs('from')) ?>" title="<?= e(t('common.from')) ?>"></div>
  <div class="col-md-2"><input type="date" class="form-control" name="to" value="<?= e(qs('to')) ?>" title="<?= e(t('common.to')) ?>"></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="cases.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('case.number')) ?></th><th><?= e(t('case.title')) ?></th><th><?= e(t('case.type')) ?></th><?php if (is_super()): ?><th><?= e(t('common.court')) ?></th><?php endif; ?><th><?= e(t('case.judge')) ?></th><th><?= e(t('case.priority')) ?></th><th><?= e(t('case.status')) ?></th><th><?= e(t('case.next_hearing')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?>
<tr><td class="text-nowrap"><a class="fw-semibold" href="<?= e(url('modules/case_view.php?id=' . (int)$r['id'])) ?>"><?= e($r['case_number']) ?></a><div class="small text-muted"><?= e(fmt_date($r['filing_date'])) ?></div></td>
<td><?= e(mb_strimwidth($r['title'], 0, 70, '…')) ?></td><td><?= e(t('type.' . $r['case_type'])) ?></td>
<?php if (is_super()): ?><td><?= e($r['court_name']) ?></td><?php endif; ?>
<td><?= e($r['judge_name'] ?? '—') ?></td><td><?= badge_priority($r['priority']) ?></td><td><?= badge_status($r['status']) ?></td><td class="text-nowrap"><?= e(fmt_date($r['next_hearing_date'])) ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('modules/case_view.php?id=' . (int)$r['id'])) ?>" title="<?= e(t('common.view')) ?>"><i class="fa-solid fa-eye"></i></a>
<?php if (can('cases.edit')): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('modules/case_form.php?id=' . (int)$r['id'])) ?>"><i class="fa-solid fa-pen"></i></a><?php endif; ?>
<?php if (can('cases.delete')): ?><form class="d-inline" method="post" data-confirm="<?= e(t('case.confirm_delete')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="9" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
