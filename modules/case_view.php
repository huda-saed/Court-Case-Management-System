<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('cases.view');
$case = require_case((int)qs('id'));
$cid = (int)$case['id'];
$pageTitle = $case['case_number'];
$active = 'cases';
$tab = in_array(qs('tab'), ['overview', 'parties', 'assignment', 'hearings', 'documents', 'judgment', 'timeline'], true) ? qs('tab') : 'overview';
$staff = !in_array($u['role'], ['lawyer', 'client'], true);

$parties = fetch_all('SELECT * FROM case_parties WHERE case_id = ? ORDER BY party_type DESC, id', [$cid]);
$judgeA = fetch_one("SELECT a.*, j.id AS jid, us.full_name, us.phone, j.rank_title FROM case_assignments a JOIN judges j ON j.id = a.judge_id JOIN users us ON us.id = j.user_id
                     WHERE a.case_id = ? AND a.is_active = 1 AND a.assignee_type = 'judge' LIMIT 1", [$cid]);
$lawyerA = fetch_all("SELECT a.*, us.full_name, us.phone, l.firm_name FROM case_assignments a JOIN lawyers l ON l.id = a.lawyer_id JOIN users us ON us.id = l.user_id
                      WHERE a.case_id = ? AND a.is_active = 1 AND a.assignee_type = 'lawyer'", [$cid]);
$hearings = fetch_all('SELECT h.*, us.full_name AS judge_name FROM hearings h LEFT JOIN judges j ON j.id = h.judge_id LEFT JOIN users us ON us.id = j.user_id WHERE h.case_id = ? ORDER BY h.hearing_date DESC, h.hearing_time DESC', [$cid]);
$docs = fetch_all('SELECT d.*, us.full_name AS by_name FROM documents d LEFT JOIN users us ON us.id = d.uploaded_by WHERE d.case_id = ?' . (sees_shared_only() ? " AND d.visibility = 'shared'" : '') . ' ORDER BY d.created_at DESC', [$cid]);
$judgments = fetch_all('SELECT g.*, us.full_name AS judge_name FROM judgments g LEFT JOIN judges j ON j.id = g.judge_id LEFT JOIN users us ON us.id = j.user_id WHERE g.case_id = ? ORDER BY g.judgment_date DESC', [$cid]);
$timeline = $staff ? fetch_all("SELECT l.*, us.full_name FROM activity_logs l LEFT JOIN users us ON us.id = l.user_id WHERE l.entity = 'case' AND l.entity_id = ? ORDER BY l.id DESC LIMIT 50", [$cid]) : [];
$registrar = $case['registered_by'] ? fetch_val('SELECT full_name FROM users WHERE id = ?', [$case['registered_by']]) : null;
$judgesAll = can('cases.assign') ? fetch_all("SELECT j.id, us.full_name FROM judges j JOIN users us ON us.id = j.user_id WHERE j.court_id = ? AND us.status = 'active' ORDER BY us.full_name", [$case['court_id']]) : [];
$lawyersAll = can('cases.assign') ? fetch_all("SELECT l.id, us.full_name FROM lawyers l JOIN users us ON us.id = l.user_id WHERE l.court_id = ? AND us.status = 'active' ORDER BY us.full_name", [$case['court_id']]) : [];
$clientsAll = can('cases.edit') ? fetch_all('SELECT id, full_name FROM clients WHERE court_id = ? ORDER BY full_name', [$case['court_id']]) : [];

$steps = ['registered', 'under_review', 'pending', 'hearing_scheduled', 'in_progress', 'judgment_issued', 'closed'];
$cur = array_search($case['status'] === 'archived' ? 'closed' : $case['status'], $steps, true);

function tab_link(string $key, string $label, string $icon, int $cid, string $tab, ?int $count = null): string
{
    return '<li class="nav-item"><a class="nav-link' . ($tab === $key ? ' active' : '') . '" href="?id=' . $cid . '&tab=' . $key . '"><i class="fa-solid ' . $icon . ' me-1"></i>' . e($label)
         . ($count !== null ? ' <span class="badge text-bg-secondary">' . $count . '</span>' : '') . '</a></li>';
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
  <div><h1><?= e($case['case_number']) ?> <?= badge_status($case['status']) ?> <?= badge_priority($case['priority']) ?></h1>
    <div class="text-muted"><?= e($case['title']) ?></div></div>
  <div class="d-flex flex-wrap gap-2 no-print">
    <?php if (can('status.update')): ?>
    <form method="post" action="<?= e(url('modules/case_actions.php')) ?>" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="change_status"><input type="hidden" name="case_id" value="<?= $cid ?>">
      <select class="form-select form-select-sm" name="status"><?= options(case_statuses(), 'status.', $case['status']) ?></select><button class="btn btn-sm btn-navy"><?= e(t('case.update_status')) ?></button></form>
    <?php endif; ?>
    <?php if (can('cases.edit')): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('modules/case_form.php?id=' . $cid)) ?>"><i class="fa-solid fa-pen me-1"></i><?= e(t('common.edit')) ?></a><?php endif; ?>
    <button class="btn btn-sm btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print me-1"></i><?= e(t('common.print')) ?></button>
    <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('modules/cases.php')) ?>"><?= e(t('common.back')) ?></a>
  </div>
</div>

<div class="card shadow-sm mb-3"><div class="card-body"><div class="stepper">
  <?php foreach ($steps as $i => $s): ?><div class="step<?= $i < $cur ? ' done' : '' ?><?= $i === $cur ? ' current done' : '' ?>"><?= e(t('status.' . $s)) ?></div><?php endforeach; ?>
</div></div></div>

<ul class="nav nav-tabs mb-3 flex-nowrap overflow-auto no-print">
  <?= tab_link('overview', t('case.overview'), 'fa-circle-info', $cid, $tab) ?>
  <?= tab_link('parties', t('case.parties'), 'fa-people-arrows', $cid, $tab, count($parties)) ?>
  <?= tab_link('assignment', t('case.assignment'), 'fa-user-gear', $cid, $tab) ?>
  <?= tab_link('hearings', t('nav.hearings'), 'fa-calendar-days', $cid, $tab, count($hearings)) ?>
  <?= tab_link('documents', t('nav.documents'), 'fa-file-lines', $cid, $tab, count($docs)) ?>
  <?= tab_link('judgment', t('nav.judgments'), 'fa-file-signature', $cid, $tab, count($judgments)) ?>
  <?php if ($staff): ?><?= tab_link('timeline', t('case.timeline'), 'fa-timeline', $cid, $tab) ?><?php endif; ?>
</ul>

<?php if ($tab === 'overview'): ?>
<div class="card shadow-sm"><div class="card-body"><div class="row g-3">
  <div class="col-md-4"><div class="text-muted small"><?= e(t('common.court')) ?></div><strong><?= e($case['court_name']) ?></strong></div>
  <div class="col-md-4"><div class="text-muted small"><?= e(t('case.type')) ?></div><strong><?= e(t('type.' . $case['case_type'])) ?></strong></div>
  <div class="col-md-4"><div class="text-muted small"><?= e(t('case.filing_date')) ?></div><strong><?= e(fmt_date($case['filing_date'])) ?></strong></div>
  <div class="col-md-4"><div class="text-muted small"><?= e(t('case.next_hearing')) ?></div><strong><?= e(fmt_date($case['next_hearing_date'])) ?></strong></div>
  <div class="col-md-4"><div class="text-muted small"><?= e(t('case.judge')) ?></div><strong><?= e($judgeA['full_name'] ?? t('case.unassigned')) ?></strong></div>
  <div class="col-md-4"><div class="text-muted small"><?= e(t('case.lawyer')) ?></div><strong><?= e($lawyerA ? implode(', ', array_column($lawyerA, 'full_name')) : t('case.unassigned')) ?></strong></div>
  <?php foreach (['plaintiff', 'defendant'] as $pt): ?><div class="col-md-6"><div class="text-muted small"><?= e(t('case.' . $pt)) ?></div><strong><?= e(implode(', ', array_column(array_filter($parties, fn($p) => $p['party_type'] === $pt), 'name')) ?: '—') ?></strong></div><?php endforeach; ?>
  <?php if ($staff && $registrar): ?><div class="col-md-4"><div class="text-muted small"><?= e(t('case.registered_by')) ?></div><strong><?= e($registrar) ?></strong></div><?php endif; ?>
  <div class="col-12"><div class="text-muted small"><?= e(t('case.description')) ?></div><div style="white-space:pre-line"><?= e($case['description'] ?: '—') ?></div></div>
</div></div></div>

<?php elseif ($tab === 'parties'): ?>
<div class="card shadow-sm"><div class="card-header d-flex justify-content-between align-items-center"><span class="fw-semibold"><?= e(t('case.parties')) ?></span>
  <?php if (can('cases.edit')): ?><button class="btn btn-sm btn-navy no-print" data-bs-toggle="modal" data-bs-target="#partyModal"><i class="fa-solid fa-plus"></i> <?= e(t('case.add_party')) ?></button><?php endif; ?></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><?= e(t('common.type')) ?></th><th><?= e(t('common.name')) ?></th><th><?= e(t('common.phone')) ?></th><th><?= e(t('common.address')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($parties as $p): ?><tr><td><span class="badge text-bg-<?= $p['party_type'] === 'plaintiff' ? 'primary' : 'danger' ?>"><?= e(t('case.' . $p['party_type'])) ?></span></td><td class="fw-semibold"><?= e($p['name']) ?></td><td><?= e($p['phone']) ?></td><td><?= e($p['address']) ?></td>
<td class="text-end"><?php if (can('cases.edit')): ?><form method="post" action="<?= e(url('modules/case_actions.php')) ?>" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete_party"><input type="hidden" name="case_id" value="<?= $cid ?>"><input type="hidden" name="party_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$parties): ?><tr><td colspan="5" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?></tbody></table></div></div>
<?php if (can('cases.edit')): ?>
<div class="modal fade" id="partyModal" tabindex="-1"><div class="modal-dialog"><form method="post" action="<?= e(url('modules/case_actions.php')) ?>" class="modal-content"><?= csrf_field() ?><input type="hidden" name="action" value="add_party"><input type="hidden" name="case_id" value="<?= $cid ?>">
  <div class="modal-header"><h5 class="modal-title"><?= e(t('case.add_party')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label"><?= e(t('common.type')) ?></label><select class="form-select" name="party_type"><option value="plaintiff"><?= e(t('case.plaintiff')) ?></option><option value="defendant"><?= e(t('case.defendant')) ?></option></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('case.existing_client')) ?></label><select class="form-select" name="client_id"><option value="">— <?= e(t('case.enter_manually')) ?> —</option><?php foreach ($clientsAll as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('common.name')) ?></label><input class="form-control" name="name" maxlength="150"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.phone')) ?></label><input class="form-control" name="phone" maxlength="20"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.address')) ?></label><input class="form-control" name="address" maxlength="255"></div>
  </div><div class="modal-footer"><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div></form></div></div>
<?php endif; ?>

<?php elseif ($tab === 'assignment'): ?>
<div class="row g-3">
  <div class="col-md-6"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><i class="fa-solid fa-gavel text-gold me-1"></i><?= e(t('case.judge')) ?></div><div class="card-body">
    <?php if ($judgeA): ?><div class="fs-5 fw-semibold"><?= e($judgeA['full_name']) ?></div><div class="text-muted"><?= e($judgeA['rank_title']) ?> &middot; <?= e($judgeA['phone']) ?></div><div class="small text-muted mt-1"><?= e(t('case.assigned_on')) ?>: <?= e(fmt_date($judgeA['assigned_at'])) ?></div>
    <?php else: ?><div class="text-muted"><?= e(t('case.unassigned')) ?></div><?php endif; ?>
    <?php if (can('cases.assign')): ?><form class="mt-3 no-print" method="post" action="<?= e(url('modules/case_actions.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="assign_judge"><input type="hidden" name="case_id" value="<?= $cid ?>">
      <div class="input-group"><select class="form-select" name="judge_id" required><option value="">-</option><?php foreach ($judgesAll as $j): ?><option value="<?= (int)$j['id'] ?>"<?= $judgeA && (int)$judgeA['jid'] === (int)$j['id'] ? ' selected' : '' ?>><?= e($j['full_name']) ?></option><?php endforeach; ?></select><button class="btn btn-navy"><?= e(t('case.assign')) ?></button></div></form><?php endif; ?>
  </div></div></div>
  <div class="col-md-6"><div class="card shadow-sm h-100"><div class="card-header fw-semibold"><i class="fa-solid fa-scale-balanced text-gold me-1"></i><?= e(t('case.lawyer')) ?></div><div class="card-body">
    <?php foreach ($lawyerA as $l): ?><div class="d-flex justify-content-between align-items-center border-bottom py-2"><div><strong><?= e($l['full_name']) ?></strong><div class="small text-muted"><?= e($l['firm_name']) ?> &middot; <?= e($l['phone']) ?></div></div>
      <?php if (can('cases.assign')): ?><form method="post" action="<?= e(url('modules/case_actions.php')) ?>" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="remove_lawyer"><input type="hidden" name="case_id" value="<?= $cid ?>"><input type="hidden" name="assignment_id" value="<?= (int)$l['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-xmark"></i></button></form><?php endif; ?></div><?php endforeach; ?>
    <?php if (!$lawyerA): ?><div class="text-muted"><?= e(t('case.unassigned')) ?></div><?php endif; ?>
    <?php if (can('cases.assign')): ?><form class="mt-3 no-print" method="post" action="<?= e(url('modules/case_actions.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="add_lawyer"><input type="hidden" name="case_id" value="<?= $cid ?>">
      <div class="input-group"><select class="form-select" name="lawyer_id" required><option value="">-</option><?php foreach ($lawyersAll as $l): ?><option value="<?= (int)$l['id'] ?>"><?= e($l['full_name']) ?></option><?php endforeach; ?></select><button class="btn btn-navy"><?= e(t('case.assign')) ?></button></div></form><?php endif; ?>
  </div></div></div>
</div>

<?php elseif ($tab === 'hearings'): ?>
<div class="card shadow-sm"><div class="card-header d-flex justify-content-between align-items-center"><span class="fw-semibold"><?= e(t('nav.hearings')) ?></span>
  <?php if (can('hearings.manage')): ?><a class="btn btn-sm btn-navy no-print" href="<?= e(url('modules/hearings.php?case_id=' . $cid . '&open=1')) ?>"><i class="fa-solid fa-calendar-plus"></i> <?= e(t('hearing.schedule')) ?></a><?php endif; ?></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><?= e(t('common.date')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('hearing.courtroom')) ?></th><th><?= e(t('case.judge')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('hearing.outcome')) ?></th></tr></thead><tbody>
<?php foreach ($hearings as $h): ?><tr><td class="text-nowrap"><?= e(fmt_date($h['hearing_date'])) ?> <span class="text-muted"><?= e(fmt_time($h['hearing_time'])) ?></span></td><td><?= e(t('htype.' . $h['hearing_type'])) ?></td><td><?= e($h['courtroom']) ?></td><td><?= e($h['judge_name'] ?? '—') ?></td><td><?= badge_status($h['status']) ?></td><td class="small"><?= e($h['outcome'] ?? '') ?></td></tr>
<?php endforeach; if (!$hearings): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'documents'): ?>
<div class="card shadow-sm"><div class="card-header d-flex justify-content-between align-items-center"><span class="fw-semibold"><?= e(t('nav.documents')) ?></span>
  <?php if (can('documents.upload')): ?><a class="btn btn-sm btn-navy no-print" href="<?= e(url('modules/documents.php?case_id=' . $cid . '&open=1')) ?>"><i class="fa-solid fa-upload"></i> <?= e(t('doc.upload')) ?></a><?php endif; ?></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th><?= e(t('case.title')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('doc.visibility')) ?></th><th><?= e(t('doc.uploaded_by')) ?></th><th><?= e(t('common.date')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($docs as $d): ?><tr><td class="fw-semibold"><i class="fa-regular fa-file me-1 text-gold"></i><?= e($d['title']) ?></td><td><?= e(t('dtype.' . $d['doc_type'])) ?></td><td><span class="badge text-bg-<?= $d['visibility'] === 'shared' ? 'success' : 'secondary' ?>"><?= e(t('vis.' . $d['visibility'])) ?></span></td><td><?= e($d['by_name'] ?? '—') ?></td><td><?= e(fmt_date($d['created_at'])) ?></td>
<td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('download.php?id=' . (int)$d['id'])) ?>"><i class="fa-solid fa-download"></i></a></td></tr>
<?php endforeach; if (!$docs): ?><tr><td colspan="6" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?></tbody></table></div></div>

<?php elseif ($tab === 'judgment'): ?>
<?php foreach ($judgments as $g): ?>
<div class="card shadow-sm mb-3"><div class="card-header d-flex justify-content-between"><span class="fw-semibold"><i class="fa-solid fa-file-signature text-gold me-1"></i><?= e(t('decision.' . $g['decision'])) ?></span><span class="text-muted small"><?= e(fmt_date($g['judgment_date'])) ?> &middot; <?= e($g['judge_name'] ?? '') ?></span></div>
  <div class="card-body"><p class="fw-semibold"><?= e($g['summary']) ?></p><div style="white-space:pre-line"><?= e($g['details']) ?></div></div></div>
<?php endforeach; ?>
<?php if (!$judgments): ?><div class="card shadow-sm"><div class="card-body text-center text-muted py-4"><?= e(t('common.no_records')) ?></div></div><?php endif; ?>
<?php if (can('judgments.manage')): ?><a class="btn btn-navy no-print" href="<?= e(url('modules/judgments.php?case_id=' . $cid . '&open=1')) ?>"><i class="fa-solid fa-plus me-1"></i><?= e(t('judgment.add')) ?></a><?php endif; ?>

<?php elseif ($tab === 'timeline' && $staff): ?>
<div class="card shadow-sm"><div class="card-body"><ul class="timeline">
<?php foreach ($timeline as $l): ?><li><strong><?= e(act_label($l['action'])) ?></strong> <span class="text-muted small">— <?= e($l['full_name'] ?? '—') ?>, <?= e(fmt_datetime($l['created_at'])) ?></span><?php if ($l['details']): ?><div class="small"><?= e($l['details']) ?></div><?php endif; ?></li>
<?php endforeach; if (!$timeline): ?><li class="text-muted"><?= e(t('common.no_records')) ?></li><?php endif; ?></ul></div></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
