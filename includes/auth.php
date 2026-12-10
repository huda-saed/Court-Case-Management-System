<?php
/* ---------- Session user ---------- */
function current_user(bool $refresh = false): ?array
{
    static $u = false;
    if ($refresh) $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $r = fetch_one('SELECT u.*, c.name AS court_name, c.code AS court_code, c.status AS court_status
                        FROM users u LEFT JOIN courts c ON c.id = u.court_id WHERE u.id = ?', [(int)$_SESSION['uid']]);
        // Accounts of a court that is not "approved" (pending/suspended) cannot use the system.
        if ($r && $r['status'] === 'active' && ($r['role'] === 'super_admin' || $r['court_status'] === 'approved')) $u = $r;
    }
    return $u;
}
function is_super(): bool { $u = current_user(); return $u !== null && $u['role'] === 'super_admin'; }

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        if (!empty($_SESSION['uid'])) { unset($_SESSION['uid']); flash('warning', t('auth.session_invalid')); }
        redirect('login.php');
    }
    $limit = max(5, (int)setting('session_timeout', '30')) * 60;
    if (isset($_SESSION['last']) && time() - (int)$_SESSION['last'] > $limit) {
        unset($_SESSION['uid'], $_SESSION['last']);
        flash('warning', t('auth.session_expired'));
        redirect('login.php');
    }
    $_SESSION['last'] = time();
    return $u;
}

function abort(int $code, string $msg = ''): void
{
    http_response_code($code);
    $u = current_user();
    $pageTitle = (string)$code;
    $active = '';
    if ($u) {
        require __DIR__ . '/header.php';
        echo '<div class="card shadow-sm"><div class="card-body text-center py-5"><div class="display-3 fw-bold text-gold mb-2">' . $code . '</div>'
           . '<p class="lead">' . e($msg) . '</p><a class="btn btn-navy" href="' . e(url('dashboard.php')) . '">' . e(t('nav.dashboard')) . '</a></div></div>';
        require __DIR__ . '/footer.php';
    } else {
        echo '<!DOCTYPE html><meta charset="utf-8"><title>' . $code . '</title><body style="font-family:sans-serif;text-align:center;padding:4rem">'
           . '<h1>' . $code . '</h1><p>' . e($msg) . '</p><a href="' . e(url('login.php')) . '">Login</a></body>';
    }
    exit;
}

/* ---------- Role-Based Access Control ---------- */
function perms_for(string $role): array
{
    $staff = ['clients.manage', 'cases.view', 'cases.create', 'cases.edit', 'cases.assign', 'hearings.manage',
              'documents.upload', 'documents.delete', 'status.update'];
    $map = [
        'super_admin' => ['*'],
        'court_admin' => array_merge($staff, ['users.manage', 'judges.manage', 'lawyers.manage', 'cases.delete',
                                              'hearings.outcome', 'judgments.delete', 'reports.view', 'logs.view']),
        'judge'       => ['cases.view', 'hearings.outcome', 'judgments.manage', 'status.update'],
        'clerk'       => $staff,
        'lawyer'      => ['cases.view'],
        'client'      => ['cases.view'],
    ];
    return $map[$role] ?? [];
}
function can(string $perm): bool
{
    $u = current_user();
    if (!$u) return false;
    $p = perms_for($u['role']);
    return in_array('*', $p, true) || in_array($perm, $p, true);
}
function require_perm(string $perm): void { if (!can($perm)) abort(403, t('err.forbidden')); }
function require_role(string ...$roles): void
{
    $u = current_user();
    if (!$u || !in_array($u['role'], $roles, true)) abort(403, t('err.forbidden'));
}

/* ---------- Court-level data isolation ---------- */
/** Appends " AND col = ?" for non-super users and pushes the court id onto $params. */
function court_clause(string $col, array &$params): string
{
    $u = current_user();
    if ($u['role'] === 'super_admin') return '';
    $params[] = (int)$u['court_id'];
    return " AND $col = ?";
}
function assert_same_court($courtId): void
{
    $u = current_user();
    if ($u['role'] !== 'super_admin' && (int)$courtId !== (int)$u['court_id']) abort(403, t('err.forbidden'));
}
/**
 * SQL condition (+params) restricting a query on cases (alias $a) to what the current user may see.
 *  - super admin: everything; court admin/clerk: own court; judge: own court + assigned;
 *  - lawyer: own court + assigned; client: own court + cases where they are a party.
 */
function case_scope(string $a = 'c'): array
{
    $u = current_user();
    $cid = (int)$u['court_id'];
    $uid = (int)$u['id'];
    switch ($u['role']) {
        case 'super_admin':
            return ['1 = 1', []];
        case 'court_admin':
        case 'clerk':
            return ["$a.court_id = ?", [$cid]];
        case 'judge':
            return ["($a.court_id = ? AND EXISTS (SELECT 1 FROM case_assignments sa JOIN judges sj ON sj.id = sa.judge_id
                     WHERE sa.case_id = $a.id AND sa.is_active = 1 AND sj.user_id = ?))", [$cid, $uid]];
        case 'lawyer':
            return ["($a.court_id = ? AND EXISTS (SELECT 1 FROM case_assignments sa JOIN lawyers sl ON sl.id = sa.lawyer_id
                     WHERE sa.case_id = $a.id AND sa.is_active = 1 AND sl.user_id = ?))", [$cid, $uid]];
        case 'client':
            return ["($a.court_id = ? AND EXISTS (SELECT 1 FROM case_parties sp JOIN clients sc ON sc.id = sp.client_id
                     WHERE sp.case_id = $a.id AND sc.user_id = ?))", [$cid, $uid]];
    }
    return ['1 = 0', []];
}
function find_case(int $id): ?array
{
    [$w, $p] = case_scope('c');
    return fetch_one("SELECT c.*, ct.name AS court_name, ct.code AS court_code FROM cases c JOIN courts ct ON ct.id = c.court_id WHERE c.id = ? AND $w",
                     array_merge([$id], $p));
}
/** Loads a case only if the current user is allowed to see it - otherwise 404 (no information leak). */
function require_case(int $id): array
{
    $c = $id > 0 ? find_case($id) : null;
    if (!$c) abort(404, t('err.not_found'));
    return $c;
}
/** Roles that may only see documents flagged "shared". */
function sees_shared_only(): bool { $u = current_user(); return in_array($u['role'], ['lawyer', 'client'], true); }
