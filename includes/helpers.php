<?php
/* ---------- Output / URL helpers ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function jsj($v): string { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); }

function base_url(): string
{
    static $b = null;
    if ($b !== null) return $b;
    $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $root = str_replace('\\', '/', (string)realpath(APP_ROOT));
    if ($doc !== '' && stripos($root, $doc) === 0) {
        $b = substr($root, strlen($doc));
    } else {
        $b = '/court-case-management';
    }
    return $b = rtrim($b, '/');
}
function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function input(string $k, string $d = ''): string { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function qs(string $k, string $d = ''): string { $v = $_GET[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }
function row_json(array $row, array $keys): string { return e(jsj(array_intersect_key($row, array_flip($keys)))); }

/* ---------- Flash messages ---------- */
function flash(string $type, string $msg): void { $_SESSION['flash'][] = ['t' => $type, 'm' => $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $t = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) abort(419, t('err.csrf'));
}

/* ---------- Settings ---------- */
function setting(string $key, string $default = ''): string
{
    static $all = null;
    if ($all === null) {
        try { $all = array_column(fetch_all('SELECT setting_key, setting_value FROM settings'), 'setting_value', 'setting_key'); }
        catch (Throwable $e) { $all = []; }
    }
    return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
}

/* ---------- Dates ---------- */
function valid_date(?string $d): bool
{
    if (!$d) return false;
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function valid_time(?string $t): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', (string)$t); }
function fmt_date($d): string { return $d ? date('d M Y', strtotime((string)$d)) : '—'; }
function fmt_time($t): string { return $t ? substr((string)$t, 0, 5) : ''; }
function fmt_datetime($d): string { return $d ? date('d M Y H:i', strtotime((string)$d)) : '—'; }

/* ---------- Domain lists ---------- */
function case_statuses(): array { return ['registered', 'under_review', 'pending', 'hearing_scheduled', 'in_progress', 'judgment_issued', 'closed', 'archived']; }
function case_types(): array { return ['civil', 'criminal', 'family', 'commercial', 'land', 'employment']; }
function priorities(): array { return ['low', 'medium', 'high', 'urgent']; }
function decisions(): array { return ['in_favor_plaintiff', 'in_favor_defendant', 'dismissed', 'settled', 'convicted', 'acquitted', 'granted', 'other']; }
function hearing_statuses(): array { return ['scheduled', 'completed', 'postponed', 'cancelled']; }
function hearing_types(): array { return ['first_hearing', 'mention', 'evidence', 'mediation', 'site_visit', 'judgment_reading', 'other']; }
function doc_types(): array { return ['statement_of_claim', 'evidence', 'witness_statement', 'court_order', 'contract', 'id_copy', 'other']; }
function closed_statuses(): array { return ['closed', 'archived']; }
function open_status_sql(): string { return "'registered','under_review','pending','hearing_scheduled','in_progress'"; }
function pending_status_sql(): string { return "'registered','under_review','pending'"; }

function options(array $keys, string $prefix, ?string $selected = null, bool $blank = false): string
{
    $h = $blank ? '<option value="">' . e(t('common.all')) . '</option>' : '';
    foreach ($keys as $k) {
        $h .= '<option value="' . e($k) . '"' . ((string)$selected === (string)$k ? ' selected' : '') . '>' . e(t($prefix . $k)) . '</option>';
    }
    return $h;
}

function badge_status(string $s): string
{
    $c = ['registered' => 'secondary', 'under_review' => 'info', 'pending' => 'warning', 'hearing_scheduled' => 'primary',
          'in_progress' => 'primary', 'judgment_issued' => 'success', 'closed' => 'dark', 'archived' => 'secondary',
          'scheduled' => 'primary', 'completed' => 'success', 'postponed' => 'warning', 'cancelled' => 'danger',
          'approved' => 'success', 'suspended' => 'danger', 'active' => 'success', 'inactive' => 'secondary'];
    $stateKeys = ['approved', 'suspended', 'active', 'inactive', 'scheduled', 'completed', 'postponed', 'cancelled'];
    $key = in_array($s, $stateKeys, true) ? 'state.' . $s : 'status.' . $s;
    return '<span class="badge text-bg-' . ($c[$s] ?? 'secondary') . '">' . e(t($key)) . '</span>';
}
function badge_priority(string $p): string
{
    $c = ['low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger'];
    return '<span class="badge text-bg-' . ($c[$p] ?? 'secondary') . '">' . e(t('priority.' . $p)) . '</span>';
}

/* ---------- Pagination ---------- */
function paginate(string $select, string $from, array $params, string $order, int $perPage = 0): array
{
    if ($perPage <= 0) $perPage = max(5, min(100, (int)setting('records_per_page', '10')));
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $total = (int)fetch_val('SELECT COUNT(*) ' . $from, $params);
    $pages = max(1, (int)ceil($total / $perPage));
    $page  = min($page, $pages);
    $rows  = fetch_all($select . ' ' . $from . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
    return ['rows' => $rows, 'page' => $page, 'pages' => $pages, 'total' => $total];
}
function render_pager(array $pg): string
{
    $info = '<div class="small text-muted">' . e(t('common.total')) . ': ' . (int)$pg['total'] . '</div>';
    if ($pg['pages'] <= 1) return '<div class="mt-3">' . $info . '</div>';
    $q = $_GET;
    $link = function (int $p, string $label, bool $disabled = false, bool $active = false) use ($q) {
        $q['page'] = $p;
        return '<li class="page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '') . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $label . '</a></li>';
    };
    $h = '<nav class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">' . $info . '<ul class="pagination pagination-sm mb-0">';
    $h .= $link(max(1, $pg['page'] - 1), '&laquo;', $pg['page'] <= 1);
    for ($i = max(1, $pg['page'] - 2); $i <= min($pg['pages'], $pg['page'] + 2); $i++) $h .= $link($i, (string)$i, false, $i === $pg['page']);
    $h .= $link(min($pg['pages'], $pg['page'] + 1), '&raquo;', $pg['page'] >= $pg['pages']);
    return $h . '</ul></nav>';
}

/* ---------- Users / passwords ---------- */
function password_error(string $p): ?string
{
    if (strlen($p) < 8 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return t('err.password');
    return null;
}
function user_input_from_post(): array
{
    return [
        'full_name' => input('full_name'),
        'username'  => input('username'),
        'email'     => strtolower(input('email')),
        'phone'     => input('phone'),
        'password'  => is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
    ];
}
function validate_user_input(array $d, int $uid = 0): array
{
    $err = [];
    if (mb_strlen($d['full_name']) < 3 || mb_strlen($d['full_name']) > 120) $err[] = t('err.name');
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $d['username'])) $err[] = t('err.username');
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = t('err.email');
    if ($d['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $d['phone'])) $err[] = t('err.phone');
    if (fetch_val('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$d['username'], $uid])) $err[] = t('err.username_taken');
    if (fetch_val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$d['email'], $uid])) $err[] = t('err.email_taken');
    if ($uid === 0 || $d['password'] !== '') {
        $pe = password_error($d['password']);
        if ($pe) $err[] = $pe;
    }
    return $err;
}
function create_user(array $d): int
{
    q('INSERT INTO users (court_id, full_name, username, email, phone, password_hash, role, status, language) VALUES (?,?,?,?,?,?,?,?,?)',
      [$d['court_id'] ?: null, $d['full_name'], $d['username'], $d['email'], $d['phone'] ?: null,
       password_hash($d['password'], PASSWORD_DEFAULT), $d['role'], $d['status'] ?? 'active', lang()]);
    return last_id();
}
function update_user(int $uid, array $d, string $status): void
{
    q('UPDATE users SET full_name = ?, username = ?, email = ?, phone = ?, status = ? WHERE id = ?',
      [$d['full_name'], $d['username'], $d['email'], $d['phone'] ?: null, $status, $uid]);
    if (($d['password'] ?? '') !== '') {
        q('UPDATE users SET password_hash = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?', [password_hash($d['password'], PASSWORD_DEFAULT), $uid]);
    }
}

/* ---------- Activity log & notifications ---------- */
function log_activity(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null, ?int $courtId = null): void
{
    try {
        $u = current_user();
        q('INSERT INTO activity_logs (user_id, court_id, action, entity, entity_id, details, ip_address) VALUES (?,?,?,?,?,?,?)',
          [$u['id'] ?? null, $courtId ?? ($u['court_id'] ?? null), $action, $entity, $entityId,
           $details !== null ? mb_substr($details, 0, 500) : null, client_ip()]);
    } catch (Throwable $e) { /* logging must never break the request */ }
}

/** $key is a translation prefix: <key>.title and <key>.msg are rendered in the reader's language. */
function notify(int $userId, string $key, array $params = [], ?string $link = null): void
{
    q('INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)', [$userId, $key, jsj($params), $link]);
}
function notify_case_users(int $caseId, string $key, array $params, ?int $excludeUserId = null): void
{
    $rows = fetch_all(
        'SELECT DISTINCT uid FROM (
            SELECT j.user_id AS uid FROM case_assignments a JOIN judges j ON j.id = a.judge_id WHERE a.case_id = ? AND a.is_active = 1
            UNION SELECT l.user_id FROM case_assignments a2 JOIN lawyers l ON l.id = a2.lawyer_id WHERE a2.case_id = ? AND a2.is_active = 1
            UNION SELECT cl.user_id FROM case_parties p JOIN clients cl ON cl.id = p.client_id WHERE p.case_id = ? AND cl.user_id IS NOT NULL
        ) x', [$caseId, $caseId, $caseId]);
    foreach ($rows as $r) {
        if ($excludeUserId !== null && (int)$r['uid'] === $excludeUserId) continue;
        notify((int)$r['uid'], $key, $params, 'modules/case_view.php?id=' . $caseId);
    }
}

/* ---------- Case helpers ---------- */
function generate_case_number(int $courtId, string $type): string
{
    $code = (string)fetch_val('SELECT code FROM courts WHERE id = ?', [$courtId]);
    $map  = ['civil' => 'CIV', 'criminal' => 'CRM', 'family' => 'FAM', 'commercial' => 'COM', 'land' => 'LND', 'employment' => 'EMP'];
    $prefix = $code . '/' . ($map[$type] ?? 'GEN') . '/' . date('Y') . '/';
    $max = fetch_val("SELECT MAX(CAST(SUBSTRING_INDEX(case_number, '/', -1) AS UNSIGNED)) FROM cases WHERE case_number LIKE ?", [$prefix . '%']);
    return $prefix . str_pad((string)((int)$max + 1), 4, '0', STR_PAD_LEFT);
}
function refresh_next_hearing(int $caseId): void
{
    q("UPDATE cases SET next_hearing_date = (SELECT MIN(hearing_date) FROM hearings WHERE case_id = ? AND status = 'scheduled' AND hearing_date >= CURDATE()) WHERE id = ?", [$caseId, $caseId]);
}
function case_extra_cols(): string
{
    return "(SELECT uu.full_name FROM case_assignments xa JOIN judges xj ON xj.id = xa.judge_id JOIN users uu ON uu.id = xj.user_id
              WHERE xa.case_id = c.id AND xa.is_active = 1 AND xa.assignee_type = 'judge' LIMIT 1) AS judge_name,
            (SELECT GROUP_CONCAT(ul.full_name SEPARATOR ', ') FROM case_assignments ya JOIN lawyers yl ON yl.id = ya.lawyer_id JOIN users ul ON ul.id = yl.user_id
              WHERE ya.case_id = c.id AND ya.is_active = 1 AND ya.assignee_type = 'lawyer') AS lawyer_names";
}

/* ---------- File upload (validated: size, extension, real MIME type, random stored name) ---------- */
function handle_upload(array $f): array
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(t('err.upload'));
    if ($f['size'] > MAX_UPLOAD_BYTES) throw new RuntimeException(t('err.upload_size'));
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT, true)) throw new RuntimeException(t('err.upload_type'));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $office = ['application/octet-stream', 'application/vnd.ms-office', 'application/zip', 'application/x-ole-storage', 'application/CDFV2'];
    $ok = [
        'pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'txt' => ['text/plain'],
        'doc' => array_merge(['application/msword'], $office), 'xls' => array_merge(['application/vnd.ms-excel'], $office),
        'docx' => array_merge(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'], $office),
        'xlsx' => array_merge(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], $office),
    ];
    if (!in_array($mime, $ok[$ext], true)) throw new RuntimeException(t('err.upload_type'));
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) throw new RuntimeException(t('err.upload'));
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $stored)) throw new RuntimeException(t('err.upload'));
    $orig = mb_substr(preg_replace('/[^\w.\- ]+/u', '_', basename($f['name'])), 0, 150);
    return ['stored' => $stored, 'original' => $orig, 'size' => (int)$f['size'], 'mime' => $mime];
}

/** Translates a stored notification (key + JSON params) into the reader's language. */
function render_notification(array $n): array
{
    $p = json_decode((string)$n['message'], true) ?: [];
    if (isset($p['status'])) $p['status'] = t('status.' . $p['status']);
    if (isset($p['decision'])) $p['decision'] = t('decision.' . $p['decision']);
    if (isset($p['hstatus'])) $p['hstatus'] = t('state.' . $p['hstatus']);
    return [t($n['title'] . '.title', $p), t($n['title'] . '.msg', $p)];
}

/** Human-readable (translated) label for an activity-log action code. */
function act_label(string $a): string
{
    $k = 'act.' . $a;
    $s = t($k);
    return $s === $k ? ucfirst(str_replace('_', ' ', $a)) : $s;
}
