<?php
/**
 * Central configuration. Edit the DB_* values if your MySQL setup differs from the XAMPP defaults.
 */
define('APP_NAME', 'Somaliland Court Case Management System');
define('APP_VERSION', '1.0.0');

// ---- Database (XAMPP defaults: user "root", empty password) ----
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'court_case_management');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Paths / uploads ----
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads/documents/');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);          // 5 MB
define('ALLOWED_EXT', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'txt']);

// ---- Login protection ----
define('MAX_LOGIN_ATTEMPTS', 5);     // per account before temporary lock
define('LOCK_MINUTES', 15);
define('MAX_IP_ATTEMPTS', 20);       // failed attempts per IP in 15 minutes

// ---- Misc ----
define('DEMO_MODE', true);           // true: password-reset link is shown on screen (no mail server on XAMPP)
define('DEBUG', false);              // true: show PHP errors while developing
