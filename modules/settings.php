<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_login();
require_role('super_admin');
$pageTitle = t('nav.settings');
$active = 'settings';
$fields = ['system_name' => 'text', 'default_language' => 'lang', 'records_per_page' => 'int', 'session_timeout' => 'int', 'contact_email' => 'email', 'footer_text' => 'text'];
if (is_post()) {
    csrf_check();
    try {
        $vals = [];
        foreach ($fields as $k => $type) {
            $v = input($k);
            if ($type === 'int') { $v = (string)max(5, min(240, (int)$v)); }
            elseif ($type === 'lang') { $v = in_array($v, ['en', 'so'], true) ? $v : 'en'; }
            elseif ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) throw new RuntimeException(t('err.email'));
            elseif ($type === 'text' && mb_strlen($v) > 200) throw new RuntimeException(t('err.required'));
            $vals[$k] = $v;
        }
        foreach ($vals as $k => $v) q('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
        log_activity('settings_update', 'settings');
        flash('success', t('common.saved'));
    } catch (RuntimeException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('modules/settings.php');
}
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head"><h1><?= e($pageTitle) ?></h1></div>
<div class="card shadow-sm" style="max-width:760px"><form method="post" class="card-body row g-3"><?= csrf_field() ?>
  <div class="col-12"><label class="form-label"><?= e(t('set.system_name')) ?></label><input class="form-control" name="system_name" maxlength="200" value="<?= e(setting('system_name', APP_NAME)) ?>"></div>
  <div class="col-md-6"><label class="form-label"><?= e(t('set.default_language')) ?></label><select class="form-select" name="default_language"><option value="en"<?= setting('default_language', 'en') === 'en' ? ' selected' : '' ?>>English</option><option value="so"<?= setting('default_language', 'en') === 'so' ? ' selected' : '' ?>>Soomaali</option></select></div>
  <div class="col-md-6"><label class="form-label"><?= e(t('set.records_per_page')) ?></label><input type="number" class="form-control" name="records_per_page" min="5" max="100" value="<?= e(setting('records_per_page', '10')) ?>"></div>
  <div class="col-md-6"><label class="form-label"><?= e(t('set.session_timeout')) ?></label><input type="number" class="form-control" name="session_timeout" min="5" max="240" value="<?= e(setting('session_timeout', '30')) ?>"></div>
  <div class="col-md-6"><label class="form-label"><?= e(t('set.contact_email')) ?></label><input type="email" class="form-control" name="contact_email" value="<?= e(setting('contact_email')) ?>"></div>
  <div class="col-12"><label class="form-label"><?= e(t('set.footer_text')) ?></label><input class="form-control" name="footer_text" maxlength="200" value="<?= e(setting('footer_text')) ?>"></div>
  <div class="col-12"><button class="btn btn-navy"><i class="fa-solid fa-floppy-disk me-1"></i><?= e(t('common.save')) ?></button></div>
</form></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
