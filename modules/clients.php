<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('clients.manage');
$pageTitle = t('nav.clients');
$active = 'clients';

if (is_post()) {
    csrf_check();
    $act = input('action'); $id = (int)input('id');
    try {
        if ($act === 'save') {
            $name = input('full_name'); $nid = input('national_id'); $gender = in_array(input('gender'), ['male', 'female'], true) ? input('gender') : null;
            $phone = input('phone'); $email = strtolower(input('email')); $addr = input('address');
            $ex = null;
            if ($id) {
                $ex = fetch_one('SELECT * FROM clients WHERE id = ?', [$id]);
                if (!$ex) abort(404, t('err.not_found'));
                assert_same_court($ex['court_id']);
                $courtId = (int)$ex['court_id'];
            } else {
                $courtId = is_super() ? (int)input('court_id') : (int)$u['court_id'];
            }
            $err = [];
            if (mb_strlen($name) < 3) $err[] = t('err.name');
            if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) $err[] = t('err.phone');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = t('err.email');
            if (!fetch_val("SELECT COUNT(*) FROM courts WHERE id = ? AND status = 'approved'", [$courtId])) $err[] = t('err.court');
            // optional client-portal account
            $uname = input('username'); $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $portal = $uname !== '' || $pw !== '';
            $ud = ['full_name' => $name, 'username' => $uname, 'email' => $email, 'phone' => $phone, 'password' => $pw];
            if ($portal) {
                $uid0 = $ex && $ex['user_id'] ? (int)$ex['user_id'] : 0;
                $err = array_merge($err, validate_user_input($ud, $uid0));
            }
            if ($err) throw new RuntimeException(implode(' • ', array_unique($err)));
            db()->beginTransaction();
            if ($ex) {
                q('UPDATE clients SET full_name = ?, national_id = ?, gender = ?, phone = ?, email = ?, address = ? WHERE id = ?', [$name, $nid ?: null, $gender, $phone ?: null, $email ?: null, $addr, $id]);
                if ($ex['user_id']) {
                    q('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$name, $phone ?: null, $ex['user_id']]);
                    if ($portal) update_user((int)$ex['user_id'], $ud, 'active');
                } elseif ($portal) {
                    $newUid = create_user($ud + ['court_id' => $courtId, 'role' => 'client', 'status' => 'active']);
                    q('UPDATE clients SET user_id = ? WHERE id = ?', [$newUid, $id]);
                }
                $cid = $id;
            } else {
                $newUid = $portal ? create_user($ud + ['court_id' => $courtId, 'role' => 'client', 'status' => 'active']) : null;
                q('INSERT INTO clients (user_id, court_id, full_name, national_id, gender, phone, email, address) VALUES (?,?,?,?,?,?,?,?)', [$newUid, $courtId, $name, $nid ?: null, $gender, $phone ?: null, $email ?: null, $addr]);
                $cid = last_id();
            }
            db()->commit();
            log_activity($ex ? 'client_update' : 'client_create', 'client', $cid, $name, $courtId);
            flash('success', t('common.saved'));
        } elseif ($act === 'delete') {
            $ex = fetch_one('SELECT * FROM clients WHERE id = ?', [$id]);
            if (!$ex) abort(404, t('err.not_found'));
            assert_same_court($ex['court_id']);
            q('DELETE FROM clients WHERE id = ?', [$id]);      // parties keep their name (client_id -> NULL)
            if ($ex['user_id']) q('DELETE FROM users WHERE id = ?', [$ex['user_id']]);
            log_activity('client_delete', 'client', $id, $ex['full_name'], (int)$ex['court_id']);
            flash('success', t('common.deleted'));
        }
    } catch (RuntimeException $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash('danger', $e->getMessage());
    } catch (PDOException $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash('danger', t('err.in_use'));
    }
    redirect('modules/clients.php');
}

$params = [];
$where = 'WHERE 1 = 1' . court_clause('cl.court_id', $params);
if ($s = qs('s')) { $where .= ' AND (cl.full_name LIKE ? OR cl.phone LIKE ? OR cl.national_id LIKE ? OR cl.email LIKE ?)'; array_push($params, "%$s%", "%$s%", "%$s%", "%$s%"); }
if (is_super() && ($cf = (int)qs('court'))) { $where .= ' AND cl.court_id = ?'; $params[] = $cf; }
$pg = paginate('SELECT cl.*, ct.name AS court_name, us.username, (SELECT COUNT(*) FROM case_parties p WHERE p.client_id = cl.id) AS cases_n',
               "FROM clients cl JOIN courts ct ON ct.id = cl.court_id LEFT JOIN users us ON us.id = cl.user_id $where", $params, 'cl.full_name');
$courts = fetch_all("SELECT id, name FROM courts WHERE status = 'approved' ORDER BY name");
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#formModal"><i class="fa-solid fa-user-plus me-1"></i><?= e(t('client.add')) ?></button></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get">
  <div class="col-md-5"><input class="form-control" name="s" placeholder="<?= e(t('common.search')) ?>" value="<?= e(qs('s')) ?>"></div>
  <?php if (is_super()): ?><div class="col-md-4"><select class="form-select" name="court"><option value=""><?= e(t('common.court')) ?>: <?= e(t('common.all')) ?></option>
    <?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)qs('court') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="clients.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('client.national_id')) ?></th><th><?= e(t('common.phone')) ?></th><th><?= e(t('common.court')) ?></th><th><?= e(t('nav.cases')) ?></th><th><?= e(t('client.portal')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): ?>
<tr><td class="fw-semibold"><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['email']) ?></div></td><td><?= e($r['national_id']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['court_name']) ?></td><td><?= (int)$r['cases_n'] ?></td>
<td><?= $r['username'] ? '<span class="badge text-bg-success">' . e($r['username']) . '</span>' : '<span class="text-muted">—</span>' ?></td>
<td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formModal" data-row="<?= row_json($r, ['id', 'full_name', 'national_id', 'gender', 'phone', 'email', 'address', 'username']) ?>"><i class="fa-solid fa-pen"></i></button>
<form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>
<div class="modal fade" id="formModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="post" class="modal-content" data-fill autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" data-add="<?= e(t('client.add')) ?>" data-edit="<?= e(t('client.edit')) ?>"><?= e(t('client.add')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-6"><label class="form-label"><?= e(t('common.name')) ?> *</label><input class="form-control" name="full_name" required maxlength="120"></div>
    <div class="col-md-3"><label class="form-label"><?= e(t('client.national_id')) ?></label><input class="form-control" name="national_id" maxlength="40"></div>
    <div class="col-md-3"><label class="form-label"><?= e(t('client.gender')) ?></label><select class="form-select" name="gender"><option value="">-</option><option value="male"><?= e(t('gender.male')) ?></option><option value="female"><?= e(t('gender.female')) ?></option></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.phone')) ?></label><input class="form-control" name="phone" maxlength="20"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.email')) ?></label><input type="email" class="form-control" name="email" maxlength="120"></div>
    <?php if (is_super()): ?><div class="col-md-4"><label class="form-label"><?= e(t('common.court')) ?> *</label><select class="form-select" name="court_id" data-add-only><option value="">-</option><?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="col-12"><label class="form-label"><?= e(t('common.address')) ?></label><input class="form-control" name="address" maxlength="255"></div>
    <div class="col-12"><hr class="my-1"><div class="fw-semibold"><i class="fa-solid fa-key text-gold me-1"></i><?= e(t('client.portal')) ?> <span class="text-muted small">(<?= e(t('common.optional')) ?>)</span></div><div class="form-text"><?= e(t('client.portal_hint')) ?></div></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.username')) ?></label><input class="form-control" name="username" pattern="[A-Za-z0-9._\-]{3,50}"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.password')) ?></label><input type="password" class="form-control" name="password" autocomplete="new-password"></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div>
</form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
