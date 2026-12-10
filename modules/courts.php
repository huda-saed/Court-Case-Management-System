<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_role('super_admin', 'court_admin');
$pageTitle = is_super() ? t('nav.courts') : t('nav.my_court');
$active = 'courts';
$types = ['supreme', 'appeal', 'regional', 'district'];

if (is_post()) {
    csrf_check();
    $act = input('action');
    $id  = (int)input('id');
    try {
        if ($act === 'save' && !is_super()) {
            // Court administrators may only update the contact details of their OWN court.
            $email = strtolower(input('email'));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException(t('err.email'));
            q('UPDATE courts SET address = ?, phone = ?, email = ? WHERE id = ?', [input('address'), input('phone'), $email ?: null, $u['court_id']]);
            log_activity('court_update', 'court', (int)$u['court_id']);
            flash('success', t('common.saved'));
        } elseif ($act === 'save') {
            $f = ['name' => input('name'), 'code' => strtoupper(input('code')), 'type' => input('court_type'), 'region' => (int)input('region_id'),
                  'city' => (int)input('city_id'), 'address' => input('address'), 'phone' => input('phone'), 'email' => strtolower(input('email'))];
            $err = [];
            if (mb_strlen($f['name']) < 3) $err[] = t('err.name');
            if (!preg_match('/^[A-Z]{2,10}$/', $f['code'])) $err[] = t('court.err_code');
            if (!in_array($f['type'], $types, true)) $err[] = t('err.required');
            if (!fetch_val('SELECT COUNT(*) FROM regions WHERE id = ?', [$f['region']])) $err[] = t('err.region');
            if ($f['city'] && !fetch_val('SELECT COUNT(*) FROM cities WHERE id = ? AND region_id = ?', [$f['city'], $f['region']])) $err[] = t('err.city');
            if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err[] = t('err.email');
            if (fetch_val('SELECT COUNT(*) FROM courts WHERE (name = ? OR code = ?) AND id <> ?', [$f['name'], $f['code'], $id])) $err[] = t('err.duplicate');
            if ($err) throw new RuntimeException(implode(' • ', $err));
            $status = in_array(input('status'), ['pending', 'approved', 'suspended'], true) ? input('status') : 'pending';
            $vals = [$f['name'], $f['code'], $f['type'], $f['region'], $f['city'] ?: null, $f['address'], $f['phone'], $f['email'] ?: null, $status];
            $isNew = !$id;
            if ($id) {
                q('UPDATE courts SET name = ?, code = ?, court_type = ?, region_id = ?, city_id = ?, address = ?, phone = ?, email = ?, status = ? WHERE id = ?', array_merge($vals, [$id]));
            } else {
                q('INSERT INTO courts (name, code, court_type, region_id, city_id, address, phone, email, status) VALUES (?,?,?,?,?,?,?,?,?)', $vals);
                $id = last_id();
            }
            log_activity($isNew ? 'court_create' : 'court_save', 'court', $id, $f['name'], $id);
            flash('success', t('common.saved'));
        } elseif ($act === 'status' && is_super()) {
            $st = input('status');
            if (!in_array($st, ['pending', 'approved', 'suspended'], true)) throw new RuntimeException(t('err.required'));
            q('UPDATE courts SET status = ? WHERE id = ?', [$st, $id]);
            log_activity('court_' . $st, 'court', $id, null, $id);
            flash('success', t('common.saved'));
        } elseif ($act === 'delete' && is_super()) {
            q('DELETE FROM courts WHERE id = ?', [$id]);
            log_activity('court_delete', 'court', $id);
            flash('success', t('common.deleted'));
        } else {
            abort(403, t('err.forbidden'));
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    } catch (PDOException $e) {
        flash('danger', t('err.in_use'));
    }
    redirect('modules/courts.php');
}

$params = [];
$where = 'WHERE 1 = 1' . court_clause('ct.id', $params);
if ($s = qs('s')) { $where .= ' AND (ct.name LIKE ? OR ct.code LIKE ?)'; array_push($params, "%$s%", "%$s%"); }
if (in_array(qs('status'), ['pending', 'approved', 'suspended'], true)) { $where .= ' AND ct.status = ?'; $params[] = qs('status'); }
if ($r = (int)qs('region')) { $where .= ' AND ct.region_id = ?'; $params[] = $r; }
$pg = paginate('SELECT ct.*, r.name AS region_name, ci.name AS city_name,
                (SELECT COUNT(*) FROM users x WHERE x.court_id = ct.id) AS users_n,
                (SELECT COUNT(*) FROM cases y WHERE y.court_id = ct.id) AS cases_n',
               "FROM courts ct LEFT JOIN regions r ON r.id = ct.region_id LEFT JOIN cities ci ON ci.id = ct.city_id $where", $params, 'ct.name');
$regions = fetch_all('SELECT id, name FROM regions ORDER BY name');
$ro = is_super() ? '' : 'disabled';

require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1>
  <?php if (is_super()): ?><button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#formModal"><i class="fa-solid fa-plus me-1"></i><?= e(t('court.add')) ?></button><?php endif; ?></div>
<?php if (is_super()): ?>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get">
  <div class="col-md-4"><input class="form-control" name="s" placeholder="<?= e(t('common.search')) ?>" value="<?= e(qs('s')) ?>"></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value=""><?= e(t('common.all')) ?> (<?= e(t('common.status')) ?>)</option>
    <?php foreach (['pending', 'approved', 'suspended'] as $s2): ?><option value="<?= $s2 ?>"<?= qs('status') === $s2 ? ' selected' : '' ?>><?= e(t('state.' . $s2)) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><select class="form-select" name="region"><option value=""><?= e(t('common.all')) ?> (<?= e(t('common.region')) ?>)</option>
    <?php foreach ($regions as $rg): ?><option value="<?= (int)$rg['id'] ?>"<?= (int)qs('region') === (int)$rg['id'] ? ' selected' : '' ?>><?= e($rg['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="courts.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<?php endif; ?>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('court.code')) ?></th><th><?= e(t('common.name')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('common.region')) ?> / <?= e(t('common.city')) ?></th><th><?= e(t('common.phone')) ?></th><th><?= e(t('nav.users')) ?></th><th><?= e(t('nav.cases')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $c): ?>
<tr><td><span class="badge text-bg-dark"><?= e($c['code']) ?></span></td><td class="fw-semibold"><?= e($c['name']) ?></td><td><?= e(t('court.type_' . $c['court_type'])) ?></td>
<td><?= e($c['region_name']) ?><div class="small text-muted"><?= e($c['city_name'] ?? '') ?></div></td><td><?= e($c['phone']) ?></td><td><?= (int)$c['users_n'] ?></td><td><?= (int)$c['cases_n'] ?></td><td><?= badge_status($c['status']) ?></td>
<td class="text-end text-nowrap">
  <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formModal" data-row="<?= row_json($c, ['id', 'name', 'code', 'court_type', 'region_id', 'city_id', 'address', 'phone', 'email', 'status']) ?>"><i class="fa-solid fa-pen"></i></button>
  <?php if (is_super()): ?>
    <form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
      <?php if ($c['status'] !== 'approved'): ?><button class="btn btn-sm btn-success" name="status" value="approved" title="<?= e(t('court.approve')) ?>"><i class="fa-solid fa-check"></i></button><?php endif; ?>
      <?php if ($c['status'] === 'approved'): ?><button class="btn btn-sm btn-warning" name="status" value="suspended" title="<?= e(t('court.suspend')) ?>"><i class="fa-solid fa-ban"></i></button><?php endif; ?></form>
    <form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form>
  <?php endif; ?></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="9" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>

<div class="modal fade" id="formModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="post" class="modal-content" data-fill>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" data-add="<?= e(t('court.add')) ?>" data-edit="<?= e(t('court.edit')) ?>"><?= e(t('court.add')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-8"><label class="form-label"><?= e(t('common.name')) ?> *</label><input class="form-control" name="name" required maxlength="150" <?= $ro ?>></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('court.code')) ?> *</label><input class="form-control text-uppercase" name="code" required pattern="[A-Za-z]{2,10}" maxlength="10" <?= $ro ?>></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.type')) ?></label><select class="form-select" name="court_type" <?= $ro ?>><?php foreach ($types as $ty): ?><option value="<?= $ty ?>"><?= e(t('court.type_' . $ty)) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.region')) ?> *</label><select class="form-select" name="region_id" id="regionSel" data-cities="#citySel" required <?= $ro ?>><option value="">-</option><?php foreach ($regions as $rg): ?><option value="<?= (int)$rg['id'] ?>"><?= e($rg['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.city')) ?></label><select class="form-select" name="city_id" id="citySel" <?= $ro ?>><option value="">-</option></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('common.address')) ?></label><input class="form-control" name="address" maxlength="255"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.phone')) ?></label><input class="form-control" name="phone" maxlength="20"></div>
    <div class="col-md-5"><label class="form-label"><?= e(t('common.email')) ?></label><input type="email" class="form-control" name="email" maxlength="120"></div>
    <div class="col-md-3"><label class="form-label"><?= e(t('common.status')) ?></label><select class="form-select" name="status" <?= $ro ?>><?php foreach (['approved', 'pending', 'suspended'] as $st): ?><option value="<?= $st ?>"><?= e(t('state.' . $st)) ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div>
</form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
