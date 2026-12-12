<?php
include '../db.php';
include '../auth.php';
require_permission_json('manage_users');

function fail($msg) { echo json_encode(["success" => false, "message" => $msg]); exit(); }

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['action'], $_POST['type'])) { fail("Invalid request."); }

verify_csrf();
$action = $_POST['action'];
$type   = $_POST['type'];
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0; 
if (!in_array($type, ['staff', 'visitor'], true)) { fail("Invalid account type."); }

if ($action === 'archive' || $action === 'restore') {
    if ($type === 'staff' && $action === 'archive' && $id === (int)$_SESSION['staff_id']) {
        fail("You cannot archive your own account.");
    }
    $value = $action === 'archive' ? "NOW()" : "NULL";

    if ($type === 'staff') {
        $sql = "UPDATE users JOIN admins ON admins.user_id = users.id
                SET users.deleted_at = $value WHERE admins.id = ?";
    } else {
        $sql = "UPDATE users SET deleted_at = $value
                WHERE id = ? AND id NOT IN (SELECT user_id FROM admins)";
    }
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    if (mysqli_stmt_execute($stmt)) { write_audit($conn, $action === 'archive' ? 'account_archived' : 'account_restored', 'account', $id, 'Account changed by administrator'); print json_encode(['success'=>true]); } else { fail('Could not update the account.'); }
    exit();
}

if ($action !== 'add' && $action !== 'edit') { fail("Invalid action."); }

$full_name = trim($_POST['full_name'] ?? '');
$email     = trim($_POST['email'] ?? '');
$password  = trim($_POST['password'] ?? '');
if ($full_name === '') { fail("Full name is required."); }
if ($password !== '' && strlen($password) < 6) { fail("Password must be at least 6 characters."); }
if ($action === 'add' && $password === '') { fail("Password is required."); }
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { fail("Please enter a valid email address."); }

if ($type === 'staff') {
    $username = trim($_POST['username'] ?? '');
    $role     = $_POST['role'] ?? '';
    if ($username === '') { fail("Username is required."); }
    if (!in_array($role, ['admin', 'guard'], true)) { fail("Please choose a role."); }
    if ($id === (int)$_SESSION['staff_id'] && $action === 'edit' && $role !== $_SESSION['role']) {
        fail("You cannot change your own role.");
    }

    $userId = 0;
    if ($action === 'edit') {
        $stmt = mysqli_prepare($conn, "SELECT user_id FROM admins WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        if (!$row) { fail("Staff account not found."); }
        $userId = (int)$row['user_id'];
    }
    
    $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE (username = ? OR (? <> '' AND email = ?)) AND id <> ?");
    mysqli_stmt_bind_param($stmt, "sssi", $username, $email, $email, $userId);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) { fail("That username or email is already used."); }

    $emailVal = $email === '' ? null : $email;

    try {
        mysqli_begin_transaction($conn);

        if ($action === 'add') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO users (username, full_name, email, password) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssss", $username, $full_name, $emailVal, $hash);
            mysqli_stmt_execute($stmt);
            $newUserId = mysqli_insert_id($conn);

            $stmt = mysqli_prepare($conn, "INSERT INTO admins (user_id, role) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "is", $newUserId, $role);
            mysqli_stmt_execute($stmt);
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, username=?, email=?, password=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, "ssssi", $full_name, $username, $emailVal, $hash, $userId);
            } else {
                $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, username=?, email=? WHERE id=?");
                mysqli_stmt_bind_param($stmt, "sssi", $full_name, $username, $emailVal, $userId);
            }
            mysqli_stmt_execute($stmt);

            $stmt = mysqli_prepare($conn, "UPDATE admins SET role=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "si", $role, $id);
            mysqli_stmt_execute($stmt);
        }

        mysqli_commit($conn);
        write_audit($conn, $action === 'add' ? 'staff_added' : 'staff_edited', 'staff', $action === 'add' ? $newUserId : $userId, 'Staff account changed by administrator');
        echo json_encode(["success" => true]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        echo json_encode(["success" => false, "message" => "Something went wrong. Please try again."]);
    }
    exit();
}

$contact = trim($_POST['contact_number'] ?? '');
if ($email === '') { fail("Email is required."); }
if (!preg_match('/^[0-9]{11}$/', $contact)) { fail("Contact number must be exactly 11 digits."); }

$stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id <> ?");
mysqli_stmt_bind_param($stmt, "si", $email, $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);
if (mysqli_stmt_num_rows($stmt) > 0) { fail("This email is already registered."); }

if ($action === 'add') {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, email, password, contact_number) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "ssss", $full_name, $email, $hash, $contact);
} elseif ($password !== '') {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, contact_number=?, password=?
                                   WHERE id=? AND id NOT IN (SELECT user_id FROM admins)");
    mysqli_stmt_bind_param($stmt, "ssssi", $full_name, $email, $contact, $hash, $id);
} else {
    $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, contact_number=?
                                   WHERE id=? AND id NOT IN (SELECT user_id FROM admins)");
    mysqli_stmt_bind_param($stmt, "sssi", $full_name, $email, $contact, $id);
}

$ok = mysqli_stmt_execute($stmt);
if ($ok) write_audit($conn, $action === 'add' ? 'visitor_added' : 'visitor_edited', 'visitor', $action === 'add' ? mysqli_insert_id($conn) : $id, 'Visitor account changed by administrator');
echo $ok
    ? json_encode(["success" => true])
    : json_encode(["success" => false, "message" => "Something went wrong. Please try again."]);
?>