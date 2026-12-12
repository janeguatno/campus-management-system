
<?php

include '../db.php';
include '../auth.php';

require_permission('own_visits');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: user_dashboard.php');
    exit();
}

verify_csrf();

$userId = (int) $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'profile') {

    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');

    if (
        $name === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9]{11}$/', $contact)
    ) {
        header('Location: user_dashboard.php?msg=profile_invalid');
        exit();
    }

    $q = mysqli_prepare(
        $conn,
        'SELECT id FROM users WHERE email=? AND id<>? LIMIT 1'
    );

    mysqli_stmt_bind_param($q, 'si', $email, $userId);
    mysqli_stmt_execute($q);

    if (mysqli_fetch_assoc(mysqli_stmt_get_result($q))) {
        header('Location: user_dashboard.php?msg=email_used');
        exit();
    }

    $q = mysqli_prepare(
        $conn,
        'UPDATE users
        SET full_name=?, email=?, contact_number=?
        WHERE id=? AND deleted_at IS NULL'
    );

    mysqli_stmt_bind_param($q, 'sssi', $name, $email, $contact, $userId);

    if (mysqli_stmt_execute($q)) {
        $_SESSION['user_name'] = $name;

        write_audit(
            $conn,
            'visitor_profile_updated',
            'user',
            $userId,
            'Visitor updated profile'
        );

        header('Location: user_dashboard.php?msg=profile_saved');
        exit();
    }
}

if ($action === 'password') {

    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $q = mysqli_prepare(
        $conn,
        'SELECT password FROM users WHERE id=? AND deleted_at IS NULL'
    );

    mysqli_stmt_bind_param($q, 'i', $userId);
    mysqli_stmt_execute($q);

    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

    if (
        !$row ||
        !password_verify($current, $row['password']) ||
        strlen($new) < 8 ||
        $new !== $confirm
    ) {
        header('Location: user_dashboard.php?msg=password_invalid');
        exit();
    }

    $hash = password_hash($new, PASSWORD_DEFAULT);

    $q = mysqli_prepare(
        $conn,
        'UPDATE users SET password=? WHERE id=?'
    );

    mysqli_stmt_bind_param($q, 'si', $hash, $userId);
    mysqli_stmt_execute($q);

    write_audit(
        $conn,
        'visitor_password_changed',
        'user',
        $userId,
        'Visitor changed password'
    );

    header('Location: user_dashboard.php?msg=password_saved');
    exit();
}

header('Location: user_dashboard.php?msg=invalid');
exit();

?>
