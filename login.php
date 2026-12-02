<?php

session_start();
include 'db.php';
include 'auth.php';

$errIdentifier = "";   
$errPassword   = "";   
$identifier    = "";
$password      = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = trim($_POST['password'] ?? '');

    if ($identifier === "") { $errIdentifier = "Please enter your username or email."; }
    if ($password === "")   { $errPassword   = "Please enter your password."; }

    if ($errIdentifier === "" && $errPassword === "") {

        $stmt = mysqli_prepare($conn, "SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
        mysqli_stmt_execute($stmt);
        $account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $isStaff = (bool)$account;

        if (!$account) {
            $stmt2 = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt2, "s", $identifier);
            mysqli_stmt_execute($stmt2);
            $account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
        }

        if (!$account) {
            $errIdentifier = "No account found with that username or email.";
        } elseif ($account['deleted_at'] !== null) {
            $errIdentifier = "This account has been archived. Please contact the administrator.";
        } elseif (!password_verify($password, $account['password'])) {
            $errPassword = "Incorrect password. Please try again.";
            $password = "";
        } else {
            session_regenerate_id(true);
            if ($isStaff) {
                $_SESSION['role']       = $account['role'];
                $_SESSION['staff_id']   = $account['id'];
                $_SESSION['staff_name'] = $account['full_name'];
                header("Location: " . home_for_role($account['role']));
            } else {
                $_SESSION['role']      = 'visitor';
                $_SESSION['user_id']   = $account['id'];
                $_SESSION['user_name'] = $account['full_name'];
                header("Location: " . home_for_role('visitor'));
            }
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - SLSU Visitor Log System</title>
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime(__DIR__ . '/style.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="script.js?v=<?php echo filemtime(__DIR__ . '/script.js'); ?>" defer></script>
    <script src="login_event.js" defer></script>
</head>
<body>

    <div class="card">
        <h1>Login</h1>
        <p class="subtitle">SLSU Campus Visitors Log Management System</p>
        <div class="divider"></div>

        <form method="POST" action="login.php" class="validate-form" id="loginForm">
            <input type="text" name="identifier" placeholder="Username or Email" required
                   class="<?php echo $errIdentifier ? 'input-error' : ''; ?>"
                   value="<?php echo htmlspecialchars($identifier); ?>">
            <?php if ($errIdentifier): ?><div class="field-error"><?php echo htmlspecialchars($errIdentifier); ?></div><?php endif; ?>

            <input type="password" name="password" placeholder="Password" class="toggle-password <?php echo $errPassword ? 'input-error' : ''; ?>" required
                   value="<?php echo htmlspecialchars($password); ?>">
            <?php if ($errPassword): ?><div class="field-error"><?php echo htmlspecialchars($errPassword); ?></div><?php endif; ?>

            <button type="submit">Login</button>
        </form>

        <div class="link-row">
            <div>Don't have a visitor account? <a href="user/user_register.php">Register here</a></div>
            <div class="back-row"><a href="index.php">&larr; Back to main page</a></div>
        </div>
    </div>
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>


</body>
</html>