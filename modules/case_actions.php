<?php
/* POST handler for actions performed from the case detail page (parties, assignments, status). */
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
if (!is_post()) redirect('modules/cases.php');
csrf_check();
$case = require_case((int)input('case_id'));          // court isolation + role scope
$cid = (int)$case['id'];
$courtId = (int)$case['court_id'];
$act = input('action');
$tab = 'overview';
try {
    if ($act === 'add_party') {
        require_perm('cases.edit'); $tab = 'parties';
        $type = input('party_type');
        if (!in_array($type, ['plaintiff', 'defendant'], true)) throw new RuntimeException(t('err.required'));
        $clientId = (int)input('client_id'); $name = input('name'); $phone = input('phone') ?: null; $email = null; $addr = input('address') ?: null;
        if ($clientId) {
            $cl = fetch_one('SELECT * FROM clients WHERE id = ? AND court_id = ?', [$clientId, $courtId]);
            if (!$cl) throw new RuntimeException(t('err.client'));
            $name = $cl['full_name']; $phone = $cl['phone']; $email = $cl['email']; $addr = $cl['address'];
        } elseif (mb_strlen($name) < 3) {
            throw new RuntimeException(t('err.name'));
        }
        q('INSERT INTO case_parties (case_id, party_type, client_id, name, phone, email, address) VALUES (?,?,?,?,?,?,?)', [$cid, $type, $clientId ?: null, $name, $phone, $email, $addr]);
        log_activity('party_add', 'case', $cid, $type . ': ' . $name, $courtId);
        flash('success', t('common.saved'));
    } elseif ($act === 'delete_party') {
        require_perm('cases.edit'); $tab = 'parties';
        q('DELETE FROM case_parties WHERE id = ? AND case_id = ?', [(int)input('party_id'), $cid]);
        log_activity('party_remove', 'case', $cid, null, $courtId);
        flash('success', t('common.deleted'));
    } elseif ($act === 'assign_judge') {
        require_perm('cases.assign'); $tab = 'assignment';
        $jid = (int)input('judge_id');
        $j = fetch_one("SELECT j.id, j.user_id, us.full_name FROM judges j JOIN users us ON us.id = j.user_id WHERE j.id = ? AND j.court_id = ? AND us.status = 'active'", [$jid, $courtId]);
        if (!$j) throw new RuntimeException(t('err.judge'));
        db()->beginTransaction();
        q("UPDATE case_assignments SET is_active = 0 WHERE case_id = ? AND assignee_type = 'judge'", [$cid]);
        q("INSERT INTO case_assignments (case_id, assignee_type, judge_id, assigned_by, notes) VALUES (?, 'judge', ?, ?, ?)", [$cid, $jid, $u['id'], input('notes') ?: null]);
        db()->commit();
        notify((int)$j['user_id'], 'notif.case_assigned', ['number' => $case['case_number'], 'title' => $case['title']], 'modules/case_view.php?id=' . $cid);
        log_activity('judge_assign', 'case', $cid, $j['full_name'], $courtId);
        flash('success', t('common.saved'));
    } elseif ($act === 'add_lawyer') {
        require_perm('cases.assign'); $tab = 'assignment';
        $lid = (int)input('lawyer_id');
        $l = fetch_one("SELECT l.id, l.user_id, us.full_name FROM lawyers l JOIN users us ON us.id = l.user_id WHERE l.id = ? AND l.court_id = ? AND us.status = 'active'", [$lid, $courtId]);
        if (!$l) throw new RuntimeException(t('err.lawyer'));
        if (!fetch_val("SELECT COUNT(*) FROM case_assignments WHERE case_id = ? AND lawyer_id = ? AND is_active = 1", [$cid, $lid])) {
            q("INSERT INTO case_assignments (case_id, assignee_type, lawyer_id, assigned_by, notes) VALUES (?, 'lawyer', ?, ?, ?)", [$cid, $lid, $u['id'], input('notes') ?: null]);
            notify((int)$l['user_id'], 'notif.case_assigned', ['number' => $case['case_number'], 'title' => $case['title']], 'modules/case_view.php?id=' . $cid);
            log_activity('lawyer_assign', 'case', $cid, $l['full_name'], $courtId);
        }
        flash('success', t('common.saved'));
    } elseif ($act === 'remove_lawyer') {
        require_perm('cases.assign'); $tab = 'assignment';
        q("UPDATE case_assignments SET is_active = 0 WHERE id = ? AND case_id = ? AND assignee_type = 'lawyer'", [(int)input('assignment_id'), $cid]);
        log_activity('lawyer_unassign', 'case', $cid, null, $courtId);
        flash('success', t('common.saved'));
    } elseif ($act === 'change_status') {
        require_perm('status.update');
        $st = input('status');
        if (!in_array($st, case_statuses(), true)) throw new RuntimeException(t('err.required'));
        if ($st !== $case['status']) {
            q('UPDATE cases SET status = ? WHERE id = ?', [$st, $cid]);
            log_activity('status_change', 'case', $cid, $case['status'] . ' -> ' . $st, $courtId);
            notify_case_users($cid, 'notif.status_changed', ['number' => $case['case_number'], 'status' => $st], (int)$u['id']);
        }
        flash('success', t('common.saved'));
    } else {
        abort(400, t('err.generic'));
    }
} catch (RuntimeException $e) {
    if (db()->inTransaction()) db()->rollBack();
    flash('danger', $e->getMessage());
}
redirect('modules/case_view.php?id=' . $cid . '&tab=' . $tab);
