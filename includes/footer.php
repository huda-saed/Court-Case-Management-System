  </main>
  <footer class="app-footer"><?= e(setting('footer_text', '© ' . date('Y') . ' ' . APP_NAME)) ?></footer>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>window.CCMS = {base: <?= jsj(base_url()) ?>, csrf: <?= jsj(csrf_token()) ?>, confirmText: <?= jsj(t('common.confirm_delete')) ?>};</script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
