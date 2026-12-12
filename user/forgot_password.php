
<?php

include '../db.php';
include '../auth.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9]{11}$/', $contact) ||
        strlen($new) < 8 ||
        $new !== $confirm
    ) {

        $message = 'Please check your email, 11-digit contact number, and password (at least 8 characters).';

    } else {

        $q = mysqli_prepare(
            $conn,
            "SELECT id
            FROM users
            WHERE email = ?
            AND contact_number = ?
            AND deleted_at IS NULL
            AND id NOT IN (
                SELECT user_id FROM admins
            )
            LIMIT 1"
        );

        mysqli_stmt_bind_param($q, 'ss', $email, $contact);
        mysqli_stmt_execute($q);

        $account = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

        if ($account) {

            $hash = password_hash($new, PASSWORD_DEFAULT);

            $u = mysqli_prepare(
                $conn,
                'UPDATE users SET password = ? WHERE id = ?'
            );

            mysqli_stmt_bind_param($u, 'si', $hash, $account['id']);
            mysqli_stmt_execute($u);

            if (function_exists('write_audit')) {
                write_audit(
                    $conn,
                    'visitor_password_recovered',
                    'user',
                    (int) $account['id'],
                    'Visitor used email and contact number recovery'
                );
            }
        }

        $message = 'If the account details matched, the password has been reset. You may now log in.';
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Recover Password</title>

    <link rel="stylesheet" href="../style.css">
</head>

<body>

    <div class="card">

        <h1>Recover Password</h1>

        <p class="subtitle">
            Enter your registered email and contact number.
        </p>

        <?php if ($message): ?>

            <div class="<?php echo strpos($message, 'If the account') === 0 ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <?php echo csrf_field(); ?>

            <input
                type="email"
                name="email"
                placeholder="Registered email"
                required
            >

            <input
                type="text"
                name="contact_number"
                maxlength="11"
                pattern="[0-9]{11}"
                placeholder="11-digit contact number"
                required
            >

            <input
                type="password"
                name="new_password"
                minlength="8"
                placeholder="New password (at least 8 characters)"
                required
            >

            <input
                type="password"
                name="confirm_password"
                minlength="8"
                placeholder="Confirm new password"
                required
            >

            <button type="submit">Reset Password</button>

        </form>

        <div class="link-row">
            <a href="../login.php">Back to Login</a>
        </div>

        <p class="subtitle" style="margin-top:18px">
            Note: This recovery method checks your registered email and contact number. It does not send any verification code.
        </p>

    </div>

</body>
</html>
