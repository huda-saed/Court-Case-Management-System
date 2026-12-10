<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_perm('cases.view');
$pageTitle = t('nav.documents');
$active = 'documents';

function get_document(int $id): ?array
{
    [$w, $p] = case_scope('c');
    return fetch_one("SELECT d.*, c.case_number FROM documents d JOIN cases c ON c.id = d.case_id WHERE d.id = ? AND $w", array_merge([$id], $p));
}

if (is_post()) {
    csrf_check();
    $act = input('action'); $id = (int)input('id');
    try {
        if ($act === 'save') {
            require_perm('documents.upload');
            $title = input('title'); $type = input('doc_type'); $vis = input('visibility') === 'shared' ? 'shared' : 'internal';
            if (mb_strlen($title) < 3) throw new RuntimeException(t('doc.err_title'));
            if (!in_array($type, doc_types(), true)) throw new RuntimeException(t('err.required'));
            if ($id) {
                $d = get_document($id) ?: abort(404, t('err.not_found'));
                q('UPDATE documents SET title = ?, doc_type = ?, visibility = ? WHERE id = ?', [$title, $type, $vis, $id]);
                log_activity('document_update', 'case', (int)$d['case_id'], $title, (int)$d['court_id']);
            } else {
                $case = require_case((int)input('case_id'));
                $up = handle_upload($_FILES['document'] ?? []);
                try {
                    q('INSERT INTO documents (court_id, case_id, title, doc_type, file_name, stored_name, file_size, mime_type, visibility, uploaded_by) VALUES (?,?,?,?,?,?,?,?,?,?)',
                      [$case['court_id'], $case['id'], $title, $type, $up['original'], $up['stored'], $up['size'], $up['mime'], $vis, $u['id']]);
                } catch (PDOException $e) {
                    @unlink(UPLOAD_DIR . $up['stored']);
                    throw $e;
                }
                log_activity('document_upload', 'case', (int)$case['id'], $title, (int)$case['court_id']);
                if ($vis === 'shared') notify_case_users((int)$case['id'], 'notif.document_shared', ['number' => $case['case_number'], 'title' => $title], (int)$u['id']);
            }
            flash('success', t('common.saved'));
        } elseif ($act === 'delete') {
            require_perm('documents.delete');
            $d = get_document($id) ?: abort(404, t('err.not_found'));
            q('DELETE FROM documents WHERE id = ?', [$id]);
            $path = UPLOAD_DIR . basename($d['stored_name']);
            if (is_file($path)) @unlink($path);
            log_activity('document_delete', 'case', (int)$d['case_id'], $d['title'], (int)$d['court_id']);
            flash('success', t('common.deleted'));
        }
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('modules/documents.php');
}

[$w, $params] = case_scope('c');
$where = 'WHERE ' . $w . (sees_shared_only() ? " AND d.visibility = 'shared'" : '');
if ($s = qs('s')) { $where .= ' AND (d.title LIKE ? OR c.case_number LIKE ?)'; array_push($params, "%$s%", "%$s%"); }
if (in_array(qs('type'), doc_types(), true)) { $where .= ' AND d.doc_type = ?'; $params[] = qs('type'); }
if ($cf = (int)qs('case_id')) { $where .= ' AND d.case_id = ?'; $params[] = $cf; }
$pg = paginate('SELECT d.*, c.case_number, us.full_name AS by_name', "FROM documents d JOIN cases c ON c.id = d.case_id LEFT JOIN users us ON us.id = d.uploaded_by $where", $params, 'd.created_at DESC');
$cases = [];
if (can('documents.upload')) {
    [$w2, $p2] = case_scope('c');
    $cases = fetch_all("SELECT c.id, c.case_number, c.title FROM cases c WHERE $w2 ORDER BY c.case_number LIMIT 500", $p2);
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><?php if (can('documents.upload')): ?><button class="btn btn-navy" data-bs-toggle="modal" data-bs-target="#formModal"><i class="fa-solid fa-upload me-1"></i><?= e(t('doc.upload')) ?></button><?php endif; ?></div>
<form class="card card-body shadow-sm mb-3 row g-2 flex-row" method="get"><input type="hidden" name="case_id" value="<?= (int)qs('case_id') ?: '' ?>">
  <div class="col-md-5"><input class="form-control" name="s" placeholder="<?= e(t('common.search')) ?>" value="<?= e(qs('s')) ?>"></div>
  <div class="col-md-4"><select class="form-select" name="type"><option value=""><?= e(t('common.type')) ?>: <?= e(t('common.all')) ?></option><?= options(doc_types(), 'dtype.', qs('type')) ?></select></div>
  <div class="col-md-3 d-flex gap-2"><button class="btn btn-navy flex-fill"><i class="fa-solid fa-filter"></i></button><a class="btn btn-outline-secondary" href="documents.php"><i class="fa-solid fa-rotate-left"></i></a></div>
</form>
<div class="card shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
<thead><tr><th><?= e(t('case.title')) ?></th><th><?= e(t('nav.cases')) ?></th><th><?= e(t('common.type')) ?></th><th><?= e(t('doc.visibility')) ?></th><th><?= e(t('doc.uploaded_by')) ?></th><th><?= e(t('common.date')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead><tbody>
<?php foreach ($pg['rows'] as $d): ?>
<tr><td class="fw-semibold"><i class="fa-regular fa-file me-1 text-gold"></i><?= e($d['title']) ?><div class="small text-muted"><?= e($d['file_name']) ?> &middot; <?= e(number_format($d['file_size'] / 1024, 1)) ?> KB</div></td>
<td><a href="<?= e(url('modules/case_view.php?id=' . (int)$d['case_id'] . '&tab=documents')) ?>"><?= e($d['case_number']) ?></a></td><td><?= e(t('dtype.' . $d['doc_type'])) ?></td>
<td><span class="badge text-bg-<?= $d['visibility'] === 'shared' ? 'success' : 'secondary' ?>"><?= e(t('vis.' . $d['visibility'])) ?></span></td><td><?= e($d['by_name'] ?? '—') ?></td><td><?= e(fmt_date($d['created_at'])) ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('download.php?id=' . (int)$d['id'])) ?>" title="<?= e(t('common.download')) ?>"><i class="fa-solid fa-download"></i></a>
<?php if (can('documents.upload')): ?><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#formModal" data-row="<?= row_json($d, ['id', 'title', 'doc_type', 'visibility']) ?>"><i class="fa-solid fa-pen"></i></button><?php endif; ?>
<?php if (can('documents.delete')): ?><form class="d-inline" method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$pg['rows']): ?><tr><td colspan="7" class="text-center text-muted py-4"><?= e(t('common.no_records')) ?></td></tr><?php endif; ?>
</tbody></table></div></div>
<?= render_pager($pg) ?>
<?php if (can('documents.upload')): ?>
<div class="modal fade" id="formModal" tabindex="-1"><div class="modal-dialog"><form method="post" enctype="multipart/form-data" class="modal-content" data-fill>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="">
  <div class="modal-header"><h5 class="modal-title" data-add="<?= e(t('doc.upload')) ?>" data-edit="<?= e(t('doc.edit')) ?>"><?= e(t('doc.upload')) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label"><?= e(t('nav.cases')) ?> *</label><select class="form-select" name="case_id" data-add-only required><option value="">-</option><?php foreach ($cases as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)qs('case_id') === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['case_number'] . ' — ' . mb_strimwidth($c['title'], 0, 55, '…')) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('case.title')) ?> *</label><input class="form-control" name="title" required minlength="3" maxlength="150"></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('common.type')) ?></label><select class="form-select" name="doc_type"><?= options(doc_types(), 'dtype.') ?></select></div>
    <div class="col-md-6"><label class="form-label"><?= e(t('doc.visibility')) ?></label><select class="form-select" name="visibility"><option value="internal"><?= e(t('vis.internal')) ?></option><option value="shared"><?= e(t('vis.shared')) ?></option></select></div>
    <div class="col-12"><label class="form-label"><?= e(t('doc.file')) ?> *</label><input type="file" class="form-control" name="document" data-add-only required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.txt"><div class="form-text"><?= e(t('doc.file_hint')) ?></div></div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button><button class="btn btn-navy"><?= e(t('common.save')) ?></button></div>
</form></div></div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
