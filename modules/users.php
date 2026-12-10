<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('users.manage');
$pageTitle = t('nav.users');
$active = 'users';
$createRoles = is_super() ? ['court_admin', 'clerk', 'super_admin'] : ['clerk'];

function manageable_user(array $t): bool
{
    $me = current_user();
    if ($me['role'] === 'super_admin') return true;
    return (int)$t['court_id'] === (int)$me['court_id'] && in_array($t['role'], ['clerk', 'judge', 'lawyer', 'client'], true);
}

if (is_post()) {
    csrf_check();
    $act = input('action'); $id = (int)input('id');
    try {
        if ($act === 'save') {
            $d = user_input_from_post();
            $status = input('status') === 'inactive' ? 'inactive' : 'active';
            if ($id) {
                $t = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
                if (!$t || !manageable_user($t)) abort(403, t('err.forbidden'));
                if ($id === (int)$u['id']) $status = 'active';
                $err = validate_user_input($d, $id);
                if ($err) throw new RuntimeException(implode(' • ', $err));
                update_user($id, $d, $status);
                log_activity('user_update', 'user', $id, $d['username'], $t['court_id'] ? (int)$t['court_id'] : null);
            } else {
                $role = input('role');
                if (!in_array($role, $createRoles, true)) abort(403, t('err.forbidden'));
                $courtId = $role === 'super_admin' ? 0 : (is_super() ? (int)input('court_id') : (int)$u['court_id']);
                $err = validate_user_input($d, 0);
                if ($role !== 'super_admin' && !fetch_val('SELECT COUNT(*) FROM courts WHERE id = ?', [$courtId])) $err[] = t('err.court');
                if ($err) throw new RuntimeException(implode(' • ', $err));
                $nid = create_user($d + ['court_id' => $courtId, 'role' => $role, 'status' => $status]);
                log_activity('user_create', 'user', $nid, $d['username'] . ' (' . $role . ')', $courtId ?: null);
            }
            flash('success', t('common.saved'));
        } elseif ($act === 'toggle') {
            $t = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
            if (!$t || !manageable_user($t) || $id === (int)$u['id']) abort(403, t('err.forbidden'));
            q('UPDATE users SET status = ? WHERE id = ?', [$t['status'] === 'active' ? 'inactive' : 'active', $id]);
            log_activity('user_toggle', 'user', $id);
            flash('success', t('common.saved'));
        } elseif ($act === 'unlock') {
            $t = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
            if (!$t || !manageable_user($t)) abort(403, t('err.forbidden'));
            q('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$id]);
            flash('success', t('common.saved'));
        } elseif ($act === 'delete') {
            $t = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
            if (!$t || !manageable_user($t) || $id === (int)$u['id']) abort(403, t('err.forbidden'));
            q('DELETE FROM users WHERE id = ?', [$id]);
            log_activity('user_delete', 'user', $id, $t['username']);
            flash('success', t('common.deleted'));
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    } catch (PDOException $e) {
        flash('danger', t('err.in_use'));
    }
    redirect('modules/users.php');
}

$params = [];
$where = 'WHERE 1 = 1' . court_clause('u.court_id', $params);
if ($s = qs('s')) { $where .= ' AND (u.full_name LIKE ? OR u.username LIKE ? OR u.email LIKE ?)'; array_push($params, "%$s%", "%$s%", "%$s%"); }
if (in_array(qs('role'), ['super_admin', 'court_admin', 'judge', 'clerk', 'lawyer', 'client'], true)) { $where .= ' AND u.role = ?'; $params[] = qs('role'); }
if (in_array(qs('status'), ['active', 'inactive'], true)) { $where .= ' AND u.status = ?'; $params[] = qs('status'); }
if (is_super() && ($cf = (int)qs('court'))) { $where .= ' AND u.court_id = ?'; $params[] = $cf; }
$pg = paginate('SELECT u.id, u.full_name, u.username, u.email, u.phone, u.role, u.status, u.court_id, u.last_login, ct.name AS court_name, (u.locked_until IS NOT NULL AND u.locked_until > NOW()) AS is_locked',
               "FROM users u LEFT JOIN courts ct ON ct.id = u.court_id $where", $params, 'u.role, u.full_name');
$courts = fetch_all("SELECT id, name FROM courts WHERE status = 'approved' ORDER BY name");
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#formModal"><i class="fa-solid fa-user-plus me-1"></i><?= e(t('user.add')) ?></button></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get">
  <div class="col-md-3"><input class="form-control" name="s" placeholder="<?= e(t('common.search')) ?>" value="<?= e(qs('s')) ?>"></div>
  <div class="col-md-2"><select class="form-select" name="role"><option value=""><?= e(t('common.role')) ?>: <?= e(t('common.all')) ?></option>
    <?php foreach (['super_admin', 'court_admin', 'judge', 'clerk', 'lawyer', 'client'] as $r): ?><option value="<?= $r ?>"<?= qs('role') === $r ? ' selected' : '' ?>><?= e(t('role.' . $r)) ?></option><?php endforeach; ?></select></div>
  <?php if (is_super()): ?><div class="col-md-3"><select class="form-select" name="court"><option value=""><?= e(t('common.court')) ?>: <?= e(t('common.all')) ?></option>
    <?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)qs('court') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
  <div class="col-md-2"><select class="form-select" name="status"><option value=""><?= e(t('common.status')) ?>: <?= e(t('common.all')) ?></option><option value="active"<?= qs('status') === 'active' ? ' selected' : '' ?>><?= e(t('state.active')) ?></option><option value="inactive"<?= qs('status') === 'inactive' ? ' selected' : '' ?>><?= e(t('state.inactive')) ?></option></select></div>
  <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="users.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('common.name')) ?></th><th><?= e(t('common.username')) ?></th><th><?= e(t('common.role')) ?></th><th><?= e(t('common.court')) ?></th><th><?= e(t('user.last_login')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $r): $mine = manageable_user($r); $self = (int)$r['id'] === (int)$u['id']; ?>
<tr><td class="fw-semibold"><?= e($r['full_name']) ?><div class="small text-muted"><?= e($r['email']) ?></div></td><td><?= e($r['username']) ?></td><td><span class="badge text-bg-secondary"><?= e(t('role.' . $r['role'])) ?></span></td>
<td><?= e($r['court_name'] ?? '—') ?></td><td class="small"><?= e(fmt_datetime($r['last_login'])) ?></td>
<td><?= badge_status($r['status']) ?><?= $r['is_locked'] ? ' <span class="badge text-bg-danger">' . e(t('user.locked')) . '</span>' : '' ?></td>
<td class="text-end text-nowrap"><?php if ($mine): ?>
  <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formModal" data-row="<?= row_json($r, ['id', 'full_name', 'username', 'email', 'phone', 'status']) ?>"><i class="fa-solid fa-pen"></i></button>
  <?php if ($r['is_locked']): ?><form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="unlock"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-warning" title="<?= e(t('user.unlock')) ?>"><i class="fa-solid fa-unlock"></i></button></form><?php endif; ?>
  <?php if (!$self): ?>
  <form class="d-inline" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-secondary" title="<?= e(t('user.toggle')) ?>"><i class="fa-solid fa-power-off"></i></button></form>
  <form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form>
  <?php endif; endif; ?></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>

<div class="modal fade" id="formModal" tabindex="-1"><div class="modal-dialog modal-lg"><form method="post" class="modal-content" data-fill autocomplete="off">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" data-add="<?= e(t('user.add')) ?>" data-edit="<?= e(t('user.edit')) ?>"><?= e(t('user.add')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-6"><label class="form-label"><?= e(t('common.name')) ?> *</label><input class="form-control" name="full_name" required maxlength="120"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.username')) ?> *</label><input class="form-control" name="username" required pattern="[A-Za-z0-9._\-]{3,50}"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.email')) ?> *</label><input type="email" class="form-control" name="email" required></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.phone')) ?></label><input class="form-control" name="phone" maxlength="20"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.role')) ?></label><select class="form-select" name="role" data-add-only><?php foreach ($createRoles as $r): ?><option value="<?= $r ?>"><?= e(t('role.' . $r)) ?></option><?php endforeach; ?></select></div>
    <?php if (is_super()): ?><div class="col-md-4"><label class="form-label"><?= e(t('common.court')) ?></label><select class="form-select" name="court_id" data-add-only><option value="">-</option><?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="col-md-4"><label class="form-label"><?= e(t('common.status')) ?></label><select class="form-select" name="status"><option value="active"><?= e(t('state.active')) ?></option><option value="inactive"><?= e(t('state.inactive')) ?></option></select></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.password')) ?></label><input type="password" class="form-control" name="password" autocomplete="new-password"><div class="form-text"><?= e(t('user.password_hint')) ?></div></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div>
</form></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
