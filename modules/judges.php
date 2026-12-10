<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('judges.manage');
$pageTitle = t('nav.judges');
$active = 'judges';

if (is_post()) {
    csrf_check();
    $act = input('action'); $id = (int)input('id');
    try {
        if ($act === 'save') {
            $d = user_input_from_post();
            $status = input('status') === 'inactive' ? 'inactive' : 'active';
            $spec = input('specialization'); $rank = input('rank_title'); $years = max(0, min(60, (int)input('years_experience')));
            $ex = null;
            if ($id) {
                $ex = fetch_one('SELECT * FROM judges WHERE id = ?', [$id]);
                if (!$ex) abort(404, t('err.not_found'));
                assert_same_court($ex['court_id']);
                $courtId = (int)$ex['court_id'];
            } else {
                $courtId = is_super() ? (int)input('court_id') : (int)$u['court_id'];
            }
            $err = validate_user_input($d, $ex ? (int)$ex['user_id'] : 0);
            if (!fetch_val("SELECT COUNT(*) FROM courts WHERE id = ? AND status = 'approved'", [$courtId])) $err[] = t('err.court');
            if ($err) throw new RuntimeException(implode(' • ', $err));
            db()->beginTransaction();
            if ($ex) {
                update_user((int)$ex['user_id'], $d, $status);
                q('UPDATE judges SET specialization = ?, rank_title = ?, years_experience = ? WHERE id = ?', [$spec, $rank, $years, $id]);
            } else {
                $uid = create_user($d + ['court_id' => $courtId, 'role' => 'judge', 'status' => $status]);
                q('INSERT INTO judges (user_id, court_id, specialization, rank_title, years_experience) VALUES (?,?,?,?,?)', [$uid, $courtId, $spec, $rank, $years]);
            }
            db()->commit();
            log_activity($ex ? 'judge_update' : 'judge_create', 'judge', $id ?: last_id(), $d['full_name'], $courtId);
            flash('success', t('common.saved'));
        } elseif ($act === 'delete') {
            $ex = fetch_one('SELECT * FROM judges WHERE id = ?', [$id]);
            if (!$ex) abort(404, t('err.not_found'));
            assert_same_court($ex['court_id']);
            q('DELETE FROM users WHERE id = ?', [$ex['user_id']]);   // judge row is removed by ON DELETE CASCADE
            log_activity('judge_delete', 'judge', $id, null, (int)$ex['court_id']);
            flash('success', t('common.deleted'));
        }
    } catch (RuntimeException $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash('danger', $e->getMessage());
    } catch (PDOException $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash('danger', t('err.in_use'));
    }
    redirect('modules/judges.php');
}

$params = [];
$where = 'WHERE 1 = 1' . court_clause('j.court_id', $params);
if ($s = qs('s')) { $where .= ' AND (us.full_name LIKE ? OR us.email LIKE ? OR us.username LIKE ?)'; array_push($params, "%$s%", "%$s%", "%$s%"); }
if (is_super() && ($cf = (int)qs('court'))) { $where .= ' AND j.court_id = ?'; $params[] = $cf; }
if (in_array(qs('status'), ['active', 'inactive'], true)) { $where .= ' AND us.status = ?'; $params[] = qs('status'); }
$pg = paginate('SELECT j.id, j.court_id, j.specialization, j.rank_title, j.years_experience, us.full_name, us.username, us.email, us.phone, us.status, ct.name AS court_name,
                (SELECT COUNT(*) FROM case_assignments a WHERE a.judge_id = j.id AND a.is_active = 1) AS workload',
               "FROM judges j JOIN users us ON us.id = j.user_id JOIN courts ct ON ct.id = j.court_id $where", $params, 'us.full_name');
$courts = fetch_all("SELECT id, name FROM courts WHERE status = 'approved' ORDER BY name");
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#formModal"><i class="fa-solid fa-plus me-1"></i><?= e(t('judge.add')) ?></button></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get">
  <div class="col-md-4"><input class="form-control" name="s" placeholder="<?= e(t('common.search')) ?>" value="<?= e(qs('s')) ?>"></div>
  <?php if (is_super()): ?><div class="col-md-4"><select class="form-select" name="court"><option value=""><?= e(t('common.court')) ?>: <?= e(t('common.all')) ?></option>
    <?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)qs('court') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
  <div class="col-md-2"><select class="form-select" name="status"><option value=""><?= e(t('common.status')) ?>: <?= e(t('common.all')) ?></option><option value="active"<?= qs('status') === 'active' ? ' selected' : '' ?>><?= e(t('state.active')) ?></option><option value="inactive"<?= qs('status') === 'inactive' ? ' selected' : '' ?>><?= e(t('state.inactive')) ?></option></select></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="judges.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('judge.rank')) ?></th><th><?= e(t('judge.specialization')) ?></th><th><?= e(t('common.court')) ?></th><th><?= e(t('judge.workload')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?>
<tr><td class="fw-semibold"><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['email']) ?> &middot; <?= e($r['phone']) ?></div></td><td><?= e($r['rank_title']) ?></td><td><?= e($r['specialization']) ?></td><td><?= e($r['court_name']) ?></td>
<td><span class="badge text-bg-warning"><?= (int)$r['workload'] ?></span></td><td><?= badge_status($r['status']) ?></td>
<td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formModal" data-row="<?= row_json($r, ['id', 'full_name', 'username', 'email', 'phone', 'status', 'specialization', 'rank_title', 'years_experience']) ?>"><i class="fa-solid fa-pen"></i></button>
<form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>
<div class="modal fade" id="formModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="post" class="modal-content" data-fill autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" data-add="<?= e(t('judge.add')) ?>" data-edit="<?= e(t('judge.edit')) ?>"><?= e(t('judge.add')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-6"><label class="form-label"><?= e(t('common.name')) ?> *</label><input class="form-control" name="full_name" required maxlength="120"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.username')) ?> *</label><input class="form-control" name="username" required pattern="[A-Za-z0-9._\-]{3,50}"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.email')) ?> *</label><input type="email" class="form-control" name="email" required></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.phone')) ?></label><input class="form-control" name="phone" maxlength="20"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('judge.rank')) ?></label><input class="form-control" name="rank_title" maxlength="80"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('judge.specialization')) ?></label><input class="form-control" name="specialization" maxlength="100"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('judge.years')) ?></label><input type="number" min="0" max="60" class="form-control" name="years_experience" value="0"></div>
    <?php if (is_super()): ?><div class="col-md-4"><label class="form-label"><?= e(t('common.court')) ?> *</label><select class="form-select" name="court_id" data-add-only><option value="">-</option><?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.status')) ?></label><select class="form-select" name="status"><option value="active"><?= e(t('state.active')) ?></option><option value="inactive"><?= e(t('state.inactive')) ?></option></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.password')) ?></label><input type="password" class="form-control" name="password" autocomplete="new-password"><div class="form-text"><?= e(t('user.password_hint')) ?></div></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div>
</form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
