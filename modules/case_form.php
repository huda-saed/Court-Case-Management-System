<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$id = (int)qs('id');
$case = null;
if ($id) { require_perm('cases.edit'); $case = require_case($id); } else { require_perm('cases.create'); }
$pageTitle = $case ? t('case.edit') : t('case.register');
$active = $case ? 'cases' : 'case_new';

$courtId = $case ? (int)$case['court_id'] : (is_super() ? (int)($_POST['court_id'] ?? $_GET['court_id'] ?? 0) : (int)$u['court_id']);
if (!$case && !$courtId) {                      // super admin must first choose the court the case belongs to
    $courts = fetch_all("SELECT id, name FROM courts WHERE status = 'approved' ORDER BY name");
    require __DIR__ . '/../includes/header.php';
    ?>
    <div class="card shadow-sm mx-auto" style="max-width:520px"><div class="card-body">
      <h5><?= e(t('case.choose_court')) ?></h5>
      <form method="get"><select class="form-select mb-3" name="court_id" required><option value="">-</option><?php foreach ($courts as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
      <button class="btn btn-navy"><?= e(t('common.next')) ?></button></form></div></div>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}
if (!fetch_val('SELECT COUNT(*) FROM courts WHERE id = ?', [$courtId])) abort(404, t('err.not_found'));
assert_same_court($courtId);

$judges  = fetch_all("SELECT j.id, us.full_name FROM judges j JOIN users us ON us.id = j.user_id WHERE j.court_id = ? AND us.status = 'active' ORDER BY us.full_name", [$courtId]);
$lawyers = fetch_all("SELECT l.id, us.full_name FROM lawyers l JOIN users us ON us.id = l.user_id WHERE l.court_id = ? AND us.status = 'active' ORDER BY us.full_name", [$courtId]);
$clients = fetch_all('SELECT id, full_name FROM clients WHERE court_id = ? ORDER BY full_name', [$courtId]);

function resolve_party(string $prefix, int $courtId, array &$err): ?array
{
    $cid = (int)input($prefix . '_client_id');
    $name = input($prefix . '_name');
    if ($cid) {
        $c = fetch_one('SELECT * FROM clients WHERE id = ? AND court_id = ?', [$cid, $courtId]);
        if (!$c) { $err[] = t('err.client'); return null; }
        return ['client_id' => $cid, 'name' => $c['full_name'], 'phone' => $c['phone'], 'email' => $c['email'], 'address' => $c['address']];
    }
    if (mb_strlen($name) < 3) { $err[] = t('case.err_party', ['party' => t('case.' . $prefix)]); return null; }
    return ['client_id' => null, 'name' => $name, 'phone' => input($prefix . '_phone') ?: null, 'email' => null, 'address' => input($prefix . '_address') ?: null];
}

if (is_post()) {
    csrf_check();
    try {
        $f = ['title' => input('title'), 'type' => input('case_type'), 'desc' => input('description'), 'prio' => input('priority'),
              'status' => $case ? input('status') : 'registered', 'date' => input('filing_date')];
        $err = [];
        if (mb_strlen($f['title']) < 5 || mb_strlen($f['title']) > 200) $err[] = t('case.err_title');
        if (!in_array($f['type'], case_types(), true)) $err[] = t('err.required');
        if (!in_array($f['prio'], priorities(), true)) $err[] = t('err.required');
        if (!in_array($f['status'], case_statuses(), true)) $err[] = t('err.required');
        if (!valid_date($f['date']) || $f['date'] > date('Y-m-d')) $err[] = t('err.date');
        $judgeId = (int)input('judge_id'); $lawyerId = (int)input('lawyer_id');
        if (!$case) {
            $plaintiff = resolve_party('plaintiff', $courtId, $err);
            $defendant = resolve_party('defendant', $courtId, $err);
            if ($judgeId && !fetch_val('SELECT COUNT(*) FROM judges WHERE id = ? AND court_id = ?', [$judgeId, $courtId])) $err[] = t('err.judge');
            if ($lawyerId && !fetch_val('SELECT COUNT(*) FROM lawyers WHERE id = ? AND court_id = ?', [$lawyerId, $courtId])) $err[] = t('err.lawyer');
        }
        if ($err) throw new RuntimeException(implode(' • ', $err));

        if ($case) {
            q('UPDATE cases SET title = ?, case_type = ?, description = ?, priority = ?, status = ?, filing_date = ? WHERE id = ?',
              [$f['title'], $f['type'], $f['desc'], $f['prio'], $f['status'], $f['date'], $case['id']]);
            log_activity('case_update', 'case', (int)$case['id'], $case['case_number'], $courtId);
            if ($f['status'] !== $case['status']) {
                log_activity('status_change', 'case', (int)$case['id'], $case['status'] . ' -> ' . $f['status'], $courtId);
                notify_case_users((int)$case['id'], 'notif.status_changed', ['number' => $case['case_number'], 'status' => $f['status']], (int)$u['id']);
            }
            flash('success', t('common.saved'));
            redirect('modules/case_view.php?id=' . (int)$case['id']);
        }

        $caseId = 0; $number = '';
        for ($try = 0; $try < 5 && !$caseId; $try++) {
            $number = generate_case_number($courtId, $f['type']);
            try {
                db()->beginTransaction();
                q('INSERT INTO cases (court_id, case_number, title, case_type, description, priority, status, filing_date, registered_by) VALUES (?,?,?,?,?,?,?,?,?)',
                  [$courtId, $number, $f['title'], $f['type'], $f['desc'], $f['prio'], 'registered', $f['date'], $u['id']]);
                $newId = last_id();
                foreach (['plaintiff' => $plaintiff, 'defendant' => $defendant] as $type => $p) {
                    q('INSERT INTO case_parties (case_id, party_type, client_id, name, phone, email, address) VALUES (?,?,?,?,?,?,?)',
                      [$newId, $type, $p['client_id'], $p['name'], $p['phone'], $p['email'], $p['address']]);
                }
                if ($judgeId)  q("INSERT INTO case_assignments (case_id, assignee_type, judge_id, assigned_by) VALUES (?, 'judge', ?, ?)", [$newId, $judgeId, $u['id']]);
                if ($lawyerId) q("INSERT INTO case_assignments (case_id, assignee_type, lawyer_id, assigned_by) VALUES (?, 'lawyer', ?, ?)", [$newId, $lawyerId, $u['id']]);
                db()->commit();
                $caseId = $newId;
            } catch (PDOException $ex) {
                if (db()->inTransaction()) db()->rollBack();
                if (($ex->errorInfo[1] ?? 0) != 1062) throw $ex;     // 1062 = duplicate case number -> try the next number
            }
        }
        if (!$caseId) throw new RuntimeException(t('err.generic'));
        log_activity('case_create', 'case', $caseId, $number . ' - ' . $f['title'], $courtId);
        notify_case_users($caseId, 'notif.case_registered', ['number' => $number, 'title' => $f['title']], (int)$u['id']);
        flash('success', t('case.created', ['number' => $number]));
        redirect('modules/case_view.php?id=' . $caseId);
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
}
$v = fn(string $k, $d = '') => e($_POST[$k] ?? ($case[$k] ?? $d));
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?><?= $case ? ' &middot; ' . e($case['case_number']) : '' ?></h1><a class="btn btn-outline-secondary" href="<?= e(url('modules/cases.php')) ?>"><?= e(t('common.back')) ?></a></div>
<form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="court_id" value="<?= (int)$courtId ?>">
  <div class="col-lg-8"><div class="card shadow-sm"><div class="card-header fw-semibold"><?= e(t('case.details')) ?></div><div class="card-body row g-3">
    <div class="col-12"><label class="form-label"><?= e(t('case.title')) ?> *</label><input class="form-control" name="title" required minlength="5" maxlength="200" value="<?= $v('title') ?>"></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('case.type')) ?> *</label><select class="form-select" name="case_type" required><?= options(case_types(), 'type.', $_POST['case_type'] ?? ($case['case_type'] ?? '')) ?></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('case.priority')) ?></label><select class="form-select" name="priority"><?= options(priorities(), 'priority.', $_POST['priority'] ?? ($case['priority'] ?? 'medium')) ?></select></div>
    <div class="col-md-4"><label class="form-label"><?= e(t('case.filing_date')) ?> *</label><input type="date" class="form-control" name="filing_date" required max="<?= date('Y-m-d') ?>" value="<?= $v('filing_date', date('Y-m-d')) ?>"></div>
    <?php if ($case): ?><div class="col-md-4"><label class="form-label"><?= e(t('case.status')) ?></label><select class="form-select" name="status"><?= options(case_statuses(), 'status.', $case['status']) ?></select></div><?php endif; ?>
    <div class="col-12"><label class="form-label"><?= e(t('case.description')) ?></label><textarea class="form-control" rows="5" name="description" maxlength="5000"><?= $v('description') ?></textarea></div>
  </div></div></div>
  <div class="col-lg-4">
    <?php if (!$case): ?>
    <div class="card shadow-sm mb-3"><div class="card-header fw-semibold"><?= e(t('case.assignment')) ?></div><div class="card-body">
      <label class="form-label"><?= e(t('case.judge')) ?></label><select class="form-select mb-3" name="judge_id"><option value=""><?= e(t('case.unassigned')) ?></option><?php foreach ($judges as $j): ?><option value="<?= (int)$j['id'] ?>"<?= (int)($_POST['judge_id'] ?? 0) === (int)$j['id'] ? ' selected' : '' ?>><?= e($j['full_name']) ?></option><?php endforeach; ?></select>
      <label class="form-label"><?= e(t('case.lawyer')) ?></label><select class="form-select" name="lawyer_id"><option value=""><?= e(t('case.unassigned')) ?></option><?php foreach ($lawyers as $l): ?><option value="<?= (int)$l['id'] ?>"<?= (int)($_POST['lawyer_id'] ?? 0) === (int)$l['id'] ? ' selected' : '' ?>><?= e($l['full_name']) ?></option><?php endforeach; ?></select>
    </div></div>
    <?php else: ?><div class="alert alert-info small"><i class="fa-solid fa-circle-info me-1"></i><?= e(t('case.edit_hint')) ?></div><?php endif; ?>
  </div>
  <?php if (!$case): foreach (['plaintiff', 'defendant'] as $pt): ?>
  <div class="col-md-6"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><i class="fa-solid <?= $pt === 'plaintiff' ? 'fa-user-check' : 'fa-user-xmark' ?> text-gold me-1"></i><?= e(t('case.' . $pt)) ?></div><div class="card-body row g-2">
    <div class="col-12"><label class="form-label"><?= e(t('case.existing_client')) ?></label><select class="form-select" name="<?= $pt ?>_client_id"><option value="">— <?= e(t('case.enter_manually')) ?> —</option><?php foreach ($clients as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)($_POST[$pt . '_client_id'] ?? 0) === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('common.name')) ?></label><input class="form-control" name="<?= $pt ?>_name" maxlength="150" value="<?= e($_POST[$pt . '_name'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.phone')) ?></label><input class="form-control" name="<?= $pt ?>_phone" maxlength="20" value="<?= e($_POST[$pt . '_phone'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.address')) ?></label><input class="form-control" name="<?= $pt ?>_address" maxlength="255" value="<?= e($_POST[$pt . '_address'] ?? '') ?>"></div>
  </div></div></div>
  <?php endforeach; endif; ?>
  <div class="col-12 text-end"><button class="btn btn-gold px-4"><i class="fa-solid fa-floppy-disk me-1"></i><?= e(t('common.save')) ?></button></div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
