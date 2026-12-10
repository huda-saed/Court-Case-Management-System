<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$id = (int)qs('id');
[$w, $p] = case_scope('c');
// Access is decided through the case scope => court isolation + role rules apply to downloads too.
$d = fetch_one("SELECT d.* FROM documents d JOIN cases c ON c.id = d.case_id WHERE d.id = ? AND $w", array_merge([$id], $p));
if (!$d || (sees_shared_only() && $d['visibility'] !== 'shared')) abort(404, t('err.not_found'));
$path = UPLOAD_DIR . basename($d['stored_name']);
if (!is_file($path)) abort(404, t('err.not_found'));
log_activity('document_download', 'document', $id, $d['title']);
header('Content-Type: ' . $d['mime_type']);
header('Content-Disposition: attachment; filename="' . str_replace(['"', '\\', "\r", "\n"], '', $d['file_name']) . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit;
