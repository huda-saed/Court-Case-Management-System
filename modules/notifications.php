<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
$pageTitle = t('nav.notifications');
$active = 'notifications';

// open a notification: mark as read, then continue to its (internal) link
if ($go = (int)qs('go')) {
    $n = fetch_one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$go, $u['id']]);
    if ($n) {
        q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$go]);
        if ($n['link'] && preg_match('#^modules/[a-z_]+\.php(\?[A-Za-z0-9_=&]*)?$#', $n['link'])) redirect($n['link']);
    }
    redirect('modules/notifications.php');
}
if (is_post()) {
    csrf_check();
    $act = input('action');
    if ($act === 'read_all') q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$u['id']]);
    elseif ($act === 'delete') q('DELETE FROM notifications WHERE id = ? AND user_id = ?', [(int)input('id'), $u['id']]);
    elseif ($act === 'clear') q('DELETE FROM notifications WHERE user_id = ?', [$u['id']]);
    redirect('modules/notifications.php');
}
$pg = paginate('SELECT n.*', 'FROM notifications n WHERE n.user_id = ?', [$u['id']], 'n.id DESC', 15);
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1><div class="d-flex gap-2">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="btn btn-outline-secondary"><i class="fa-solid fa-check-double me-1"></i><?= e(t('notif.read_all')) ?></button></form>
  <form method="post" data-confirm=""><?= csrf_field() ?><input type="hidden" name="action" value="clear"><button class="btn btn-outline-danger"><i class="fa-solid fa-trash me-1"></i><?= e(t('notif.clear')) ?></button></form></div></div>
<div class="card shadow-sm"><ul class="list-group list-group-flush">
<?php foreach ($pg['rows'] as $n): [$nt, $nm] = render_notification($n); ?>
  <li class="list-group-item d-flex justify-content-between align-items-start gap-3<?= $n['is_read'] ? '' : ' bg-body-tertiary' ?>">
    <a class="text-decoration-none text-reset flex-grow-1" href="<?= e(url('modules/notifications.php?go=' . (int)$n['id'])) ?>">
      <div class="<?= $n['is_read'] ? '' : 'fw-bold' ?>"><?= $n['is_read'] ? '' : '<i class="fa-solid fa-circle text-gold me-1" style="font-size:.5rem;vertical-align:middle"></i>' ?><?= e($nt) ?></div>
      <div class="small"><?= e($nm) ?></div><div class="small text-muted"><?= e(fmt_datetime($n['created_at'])) ?></div></a>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$n['id'] ?>"><button class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-xmark"></i></button></form>
  </li>
<?php endforeach; if (!$pg['rows']): ?><li class="list-group-item text-center text-muted py-4"><?= e(t('common.no_records')) ?></li><?php endif; ?>
</ul></div>
<?= render_pager($pg) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
