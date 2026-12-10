<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_role('super_admin');
$pageTitle = t('nav.regions');
$active = 'regions';

if (is_post()) {
    csrf_check();
    $act = input('action'); $id = (int)input('id');
    try {
        if ($act === 'region_save') {
            $name = input('name');
            if (mb_strlen($name) < 2) throw new RuntimeException(t('err.name'));
            if (fetch_val('SELECT COUNT(*) FROM regions WHERE name = ? AND id <> ?', [$name, $id])) throw new RuntimeException(t('err.duplicate'));
            if ($id) q('UPDATE regions SET name = ? WHERE id = ?', [$name, $id]); else q('INSERT INTO regions (name) VALUES (?)', [$name]);
            log_activity('region_save', 'region', $id ?: last_id(), $name);
        } elseif ($act === 'region_delete') {
            q('DELETE FROM regions WHERE id = ?', [$id]); log_activity('region_delete', 'region', $id);
        } elseif ($act === 'city_save') {
            $name = input('name'); $rid = (int)input('region_id');
            if (mb_strlen($name) < 2 || !fetch_val('SELECT COUNT(*) FROM regions WHERE id = ?', [$rid])) throw new RuntimeException(t('err.required'));
            if (fetch_val('SELECT COUNT(*) FROM cities WHERE name = ? AND region_id = ? AND id <> ?', [$name, $rid, $id])) throw new RuntimeException(t('err.duplicate'));
            if ($id) q('UPDATE cities SET name = ?, region_id = ? WHERE id = ?', [$name, $rid, $id]); else q('INSERT INTO cities (region_id, name) VALUES (?, ?)', [$rid, $name]);
            log_activity('city_save', 'city', $id ?: last_id(), $name);
        } elseif ($act === 'city_delete') {
            q('DELETE FROM cities WHERE id = ?', [$id]); log_activity('city_delete', 'city', $id);
        }
        flash('success', t('common.saved'));
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    } catch (PDOException $e) {
        flash('danger', t('err.in_use'));
    }
    redirect('modules/regions.php');
}
$regions = fetch_all('SELECT r.*, (SELECT COUNT(*) FROM cities c WHERE c.region_id = r.id) AS cities_n FROM regions r ORDER BY r.name');
$cities = fetch_all('SELECT c.*, r.name AS region_name FROM cities c JOIN regions r ON r.id = c.region_id ORDER BY r.name, c.name');
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>
<div class="row g-3">
  <div class="col-lg-5"><div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center fw-semibold"><?= e(t('common.region')) ?>
      <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#regionModal"><i class="fa-solid fa-plus"></i> <?= e(t('common.add')) ?></button></div>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('common.city')) ?></th><th></th></tr></thead><tbody>
    <?php foreach ($regions as $r): ?><tr><td><?= e($r['name']) ?></td><td><?= (int)$r['cities_n'] ?></td><td class="text-end text-nowrap">
      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#regionModal" data-row="<?= row_json($r, ['id', 'name']) ?>"><i class="fa-solid fa-pen"></i></button>
      <form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="region_delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
  <div class="col-lg-7"><div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center fw-semibold"><?= e(t('common.city')) ?>
      <button class="btn btn-sm btn-navy" data-bs-toggle="modal" data-bs-target="#cityModal"><i class="fa-solid fa-plus"></i> <?= e(t('common.add')) ?></button></div>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><?= e(t('common.city')) ?></th><th><?= e(t('common.region')) ?></th><th></th></tr></thead><tbody>
    <?php foreach ($cities as $c): ?><tr><td><?= e($c['name']) ?></td><td><?= e($c['region_name']) ?></td><td class="text-end text-nowrap">
      <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#cityModal" data-row="<?= row_json($c, ['id', 'name', 'region_id']) ?>"><i class="fa-solid fa-pen"></i></button>
      <form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="city_delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
</div>
<div class="modal fade" id="regionModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content" data-fill><?= csrf_field() ?><input type="hidden" name="action" value="region_save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title"><?= e(t('common.region')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><label class="form-label"><?= e(t('common.name')) ?> *</label><input class="form-control" name="name" required maxlength="100"></div>
  <div class="modal-footer"><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div></form></div></div>
<div class="modal fade" id="cityModal" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content" data-fill><?= csrf_field() ?><input type="hidden" name="action" value="city_save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title"><?= e(t('common.city')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3"><div class="col-12"><label class="form-label"><?= e(t('common.region')) ?> *</label><select class="form-select" name="region_id" required><?php foreach ($regions as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-12"><label class="form-label"><?= e(t('common.name')) ?> *</label><input class="form-control" name="name" required maxlength="100"></div></div>
  <div class="modal-footer"><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div></form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
