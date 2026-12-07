<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$ROLE_PERMISSIONS = [
    'admin'   => ['manage_users', 'view_logs', 'scan', 'view_dashboard', 'archive_visits'],
    'guard'   => ['view_logs', 'scan', 'view_dashboard'],
    'visitor' => ['own_visits'],
];

function current_role() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

function can($permission) {
    global $ROLE_PERMISSIONS;
    $role = current_role();
    return $role && in_array($permission, $ROLE_PERMISSIONS[$role], true);
}

function home_for_role($role) {
    switch ($role) {
        case 'admin':   return 'admin/users.php';
        case 'guard':   return 'guard/dashboard.php';
        default:        return 'user/user_dashboard.php';
    }
}

function require_permission($permission) {
    if (!can($permission)) {
        header("Location: ../login.php");
        exit();
    }
}

function require_permission_json($permission) {
    header('Content-Type: application/json');
    if (!can($permission)) {
        echo json_encode(["success" => false, "message" => "Not authorized."]);
        exit();
    }
}
function purpose_label($purpose, $purposeOther) {
    if ($purpose === 'Other' && trim((string)$purposeOther) !== '') {
        return 'Other: ' . $purposeOther;
    }
    return $purpose;
}
?>
