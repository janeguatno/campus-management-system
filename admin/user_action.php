<?php
include '../db.php';
include '../auth.php';
require_permission_json('manage_users');

function fail($msg) { echo json_encode(["success" => false, "message" => $msg]); exit(); }

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['action'], $_POST['type'])) { fail("Invalid request."); }

$action = $_POST['action'];          
$type   = $_POST['type'];            
$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if (!in_array($type, ['staff', 'visitor'], true)) { fail("Invalid account type."); }

$table = $type === 'staff' ? 'admins' : 'users';

if ($action === 'archive' || $action === 'restore') {
    if ($type === 'staff' && $action === 'archive' && $id === (int)$_SESSION['staff_id']) {
        fail("You cannot archive your own account.");
    }
    $sql = $action === 'archive'
        ? "UPDATE $table SET deleted_at = NOW() WHERE id = ?"
        : "UPDATE $table SET deleted_at = NULL WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt) ? print json_encode(["success" => true]) : fail("Could not update the account.");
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
    if (!in_array($role, ['admin', 'guard'], true)) 
    { 
        fail("Please choose a role."); 
    }
    if ($id === (int)$_SESSION['staff_id'] && $action === 'edit' && $role !== $_SESSION['role']) {
        fail("You cannot change your own role.");
    }

    $stmt = mysqli_prepare($conn, "SELECT id FROM admins WHERE (username = ? OR (? <> '' AND email = ?)) AND id <> ?");
    mysqli_stmt_bind_param($stmt, "sssi", $username, $email, $email, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) { fail("That username or email is already used."); }

    $emailVal = $email === '' ? null : $email;
    if ($action === 'add') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO admins (full_name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $full_name, $username, $emailVal, $hash, $role);
    } elseif ($password !== '') {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "UPDATE admins SET full_name=?, username=?, email=?, role=?, password=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "sssssi", $full_name, $username, $emailVal, $role, $hash, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE admins SET full_name=?, username=?, email=?, role=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssssi", $full_name, $username, $emailVal, $role, $id);
    }
} else {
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
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, contact_number=?, password=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssssi", $full_name, $email, $contact, $hash, $id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE users SET full_name=?, email=?, contact_number=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "sssi", $full_name, $email, $contact, $id);
    }
}

echo mysqli_stmt_execute($stmt)
    ? json_encode(["success" => true])
    : json_encode(["success" => false, "message" => "Something went wrong. Please try again."]);
?>
