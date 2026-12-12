
<?php

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_start();
}

$ROLE_PERMISSIONS = [
    'admin' => ['manage_users', 'view_logs', 'scan', 'view_dashboard', 'archive_visits'],
    'guard' => ['view_logs', 'scan', 'view_dashboard'],
    'visitor' => ['own_visits']
];

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' .
        htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf() {
    $v = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (
        !is_string($v) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $v)
    ) {
        http_response_code(403);

        if (in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), [
            'scan_handler.php',
            'archive_visit.php',
            'user_action.php'
        ])) {
            header('Content-Type: application/json');

            echo json_encode([
                'success' => false,
                'message' => 'Security token expired. Refresh and try again.'
            ]);
        } else {
            echo 'Request rejected. Refresh the page and try again.';
        }

        exit();
    }
}

function refresh_session_account($conn) {
    if (empty($_SESSION['role'])) {
        return false;
    }

    if ($_SESSION['role'] === 'visitor') {
        $id = (int) ($_SESSION['user_id'] ?? 0);

        $q = mysqli_prepare(
            $conn,
            'SELECT full_name, deleted_at FROM users WHERE id=?'
        );

        mysqli_stmt_bind_param($q, 'i', $id);
        mysqli_stmt_execute($q);

        $r = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

        if (!$r || $r['deleted_at'] !== null) {
            return false;
        }

        $_SESSION['user_name'] = $r['full_name'];

        return true;
    }

    if (!in_array($_SESSION['role'], ['admin', 'guard'], true)) {
        return false;
    }

    $id = (int) ($_SESSION['staff_id'] ?? 0);

    $q = mysqli_prepare(
        $conn,
        'SELECT admins.role, users.full_name, users.deleted_at
        FROM admins
        JOIN users ON users.id = admins.user_id
        WHERE admins.id=?'
    );

    mysqli_stmt_bind_param($q, 'i', $id);
    mysqli_stmt_execute($q);

    $r = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

    if (
        !$r ||
        $r['deleted_at'] !== null ||
        $r['role'] !== $_SESSION['role']
    ) {
        return false;
    }

    $_SESSION['staff_name'] = $r['full_name'];

    return true;
}

function current_role() {
    return $_SESSION['role'] ?? null;
}

function can($permission) {
    global $ROLE_PERMISSIONS, $conn;

    if (isset($conn) && !refresh_session_account($conn)) {
        $_SESSION = [];
        return false;
    }

    $r = current_role();

    return $r &&
        isset($ROLE_PERMISSIONS[$r]) &&
        in_array($permission, $ROLE_PERMISSIONS[$r], true);
}

function home_for_role($r) {
    return $r === 'admin'
        ? 'admin/users.php'
        : ($r === 'guard'
            ? 'guard/dashboard.php'
            : 'user/user_dashboard.php');
}

function require_permission($p) {
    if (!can($p)) {
        session_unset();
        session_destroy();

        $base = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false ||
                strpos($_SERVER['SCRIPT_NAME'] ?? '', '/guard/') !== false ||
                strpos($_SERVER['SCRIPT_NAME'] ?? '', '/user/') !== false
            ? '../login.php'
            : 'login.php';

        header('Location: ' . $base);
        exit();
    }
}

function require_permission_json($p) {
    header('Content-Type: application/json');

    if (!can($p)) {
        http_response_code(401);

        echo json_encode([
            'success' => false,
            'message' => 'Account inactive or permission denied. Log in again.'
        ]);

        exit();
    }
}

function fmt_date($v) {
    if (!$v) {
        return '—';
    }

    $t = strtotime($v);

    if ($t === false) {
        return htmlspecialchars((string) $v);
    }

    $m = date('M', $t);

    return $m . ($m === 'May' ? '' : '.') . ' ' . date('j, Y', $t);
}

function fmt_time($v) {
    if (!$v) {
        return '—';
    }

    $t = strtotime($v);

    return $t === false
        ? htmlspecialchars((string) $v)
        : date('g:i A', $t);
}

function purpose_label($p, $o) {
    return $p === 'Other' && trim((string) $o) !== ''
        ? 'Other: ' . $o
        : $p;
}

function write_audit($conn, $action, $type, $id, $details = '') {
    $actor = $_SESSION['staff_id'] ?? $_SESSION['user_id'] ?? null;
    $role = $_SESSION['role'] ?? 'system';

    $q = mysqli_prepare(
        $conn,
        'INSERT INTO audit_logs
        (actor_id, actor_role, action, entity_type, entity_id, details, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())'
    );

    if ($q) {
        mysqli_stmt_bind_param($q, 'isssis', $actor, $role, $action, $type, $id, $details);
        mysqli_stmt_execute($q);
    }
}

?>
