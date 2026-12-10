<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('logs.view');
$pageTitle = t('nav.logs');
$active = 'logs';
$params = [];
$where = 'WHERE 1 = 1' . court_clause('l.court_id', $params);     // court admins only see their own court's activity
if ($s = qs('s')) { $where .= ' AND (l.details LIKE ? OR us.full_name LIKE ? OR l.action LIKE ?)'; array_push($params, "%$s%", "%$s%", "%$s%"); }
if ($a = qs('action')) { $where .= ' AND l.action = ?'; $params[] = $a; }
if (valid_date(qs('from'))) { $where .= ' AND l.created_at >= ?'; $params[] = qs('from') . ' 00:00:00'; }
if (valid_date(qs('to'))) { $where .= ' AND l.created_at <= ?'; $params[] = qs('to') . ' 23:59:59'; }
$pg = paginate('SELECT l.*, us.full_name, us.role, ct.code AS court_code',
               "FROM activity_logs l LEFT JOIN users us ON us.id = l.user_id LEFT JOIN courts ct ON ct.id = l.court_id $where", $params, 'l.id DESC', 20);
$ap = [];
$actions = fetch_all('SELECT DISTINCT l.action FROM activity_logs l WHERE 1 = 1' . court_clause('l.court_id', $ap) . ' ORDER BY l.action', $ap);
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get">
  <div class="col-md-3"><input class="form-control" name="s" placeholder="<?= e(t('common.search')) ?>" value="<?= e(qs('s')) ?>"></div>
  <div class="col-md-3"><select class="form-select" name="action"><option value=""><?= e(t('log.action')) ?>: <?= e(t('common.all')) ?></option><?php foreach ($actions as $ac): ?><option value="<?= e($ac['action']) ?>"<?= qs('action') === $ac['action'] ? ' selected' : '' ?>><?= e(act_label($ac['action'])) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><input type="date" class="form-control" name="from" value="<?= e(qs('from')) ?>"></div>
  <div class="col-md-2"><input type="date" class="form-control" name="to" value="<?= e(qs('to')) ?>"></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="logs.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0">
<thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('common.user')) ?></th><th><?= e(t('common.court')) ?></th><th><?= e(t('log.action')) ?></th><th><?= e(t('log.details')) ?></th><th>IP</th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $l): ?>
<tr><td class="text-nowrap small"><?= e(fmt_datetime($l['created_at'])) ?></td><td><?= e($l['full_name'] ?? '—') ?><div class="small text-muted"><?= $l['role'] ? e(t('role.' . $l['role'])) : '' ?></div></td><td><?= e($l['court_code'] ?? '—') ?></td>
<td><span class="badge text-bg-secondary"><?= e(act_label($l['action'])) ?></span> <span class="small text-muted"><?= e($l['entity'] ?? '') ?><?= $l['entity_id'] ? ' #' . (int)$l['entity_id'] : '' ?></span></td><td class="small"><?= e($l['details'] ?? '') ?></td><td class="small text-muted"><?= e($l['ip_address']) ?></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
