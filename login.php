<?php

session_start();
include 'db.php';
include 'auth.php';

$errIdentifier = "";
$errPassword = "";
$identifier = "";
$password = "";
$remainingSeconds = 0;

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

function check_login_lockout($conn, $identifier, $ip) {
    $query = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS attempts, MAX(attempted_at) AS last_attempt
        FROM login_attempts
        WHERE (identifier = ? OR ip_address = ?)
        AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
    );

    mysqli_stmt_bind_param($query, 'ss', $identifier, $ip);
    mysqli_stmt_execute($query);

    $result = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    $attempts = (int) ($result['attempts'] ?? 0);

    if ($attempts >= 5 && !empty($result['last_attempt'])) {
        $lastAttempt = strtotime($result['last_attempt']);
        $remaining = 300 - (time() - $lastAttempt);

        if ($remaining > 0) {
            return $remaining;
        }

        $clear = mysqli_prepare(
            $conn,
            "DELETE FROM login_attempts WHERE identifier = ? OR ip_address = ?"
        );

        mysqli_stmt_bind_param($clear, 'ss', $identifier, $ip);
        mysqli_stmt_execute($clear);
    }

    return 0;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verify_csrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
}

$remainingSeconds = check_login_lockout($conn, $identifier, $ip);

if ($_SERVER["REQUEST_METHOD"] == "POST" && $remainingSeconds <= 0) {

    if ($identifier === "") {
        $errIdentifier = "Please enter your username or email.";
    }

    if ($password === "") {
        $errPassword = "Please enter your password.";
    }

    if ($errIdentifier === "" && $errPassword === "") {

        // Everyone (visitor, guard, admin) is stored in the users table.
        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
        mysqli_stmt_execute($stmt);

        $account = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        // Staff have a matching row in admins (admin ID + role). Visitors have none.
        $staff = null;

        if ($account) {
            $stmt2 = mysqli_prepare(
                $conn,
                "SELECT id, role FROM admins WHERE user_id = ? LIMIT 1"
            );

            mysqli_stmt_bind_param($stmt2, "i", $account['id']);
            mysqli_stmt_execute($stmt2);

            $staff = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
        }

        $isStaff = (bool) $staff;

        if (!$account) {
            $errIdentifier = "No account found with that username or email.";
        } elseif ($account['deleted_at'] !== null) {
            $errIdentifier = "This account has been archived. Please contact the administrator.";
        } elseif (!password_verify($password, $account['password'])) {
            $errPassword = "Incorrect password. Please try again.";
            $password = "";
        } else {
            $clear = mysqli_prepare(
                $conn,
                "DELETE FROM login_attempts WHERE identifier = ? OR ip_address = ?"
            );

            mysqli_stmt_bind_param($clear, 'ss', $identifier, $ip);
            mysqli_stmt_execute($clear);

            session_regenerate_id(true);

            if ($isStaff) {
                $_SESSION['role'] = $staff['role'];
                $_SESSION['staff_id'] = $staff['id'];
                $_SESSION['staff_name'] = $account['full_name'];

                header("Location: " . home_for_role($staff['role']));
            } else {
                $_SESSION['role'] = 'visitor';
                $_SESSION['user_id'] = $account['id'];
                $_SESSION['user_name'] = $account['full_name'];

                header("Location: " . home_for_role('visitor'));
            }

            exit();
        }

        if ($errIdentifier !== "" || $errPassword !== "") {
            $bad = mysqli_prepare(
                $conn,
                "INSERT INTO login_attempts (identifier, ip_address, attempted_at)
                VALUES (?, ?, NOW())"
            );

            mysqli_stmt_bind_param($bad, 'ss', $identifier, $ip);
            mysqli_stmt_execute($bad);

            $remainingSeconds = check_login_lockout($conn, $identifier, $ip);

            if ($remainingSeconds > 0) {
                $errPassword = "You have reached 5 attempts. Please wait 5 minutes.";
                $password = "";
            }
        }
    }
} elseif ($_SERVER["REQUEST_METHOD"] == "POST" && $remainingSeconds > 0) {
    $errPassword = "You have reached 5 attempts. Please wait 5 minutes.";
    $password = "";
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
            <?php echo csrf_field(); ?>

            <input type="text" name="identifier" placeholder="Username or Email" required
                   class="<?php echo $errIdentifier ? 'input-error' : ''; ?>"
                   value="<?php echo htmlspecialchars($identifier); ?>">

            <?php if ($errIdentifier): ?>
                <div class="field-error"><?php echo htmlspecialchars($errIdentifier); ?></div>
            <?php endif; ?>

            <input type="password" name="password" id="password"
                   placeholder="Password"
                   class="toggle-password <?php echo $errPassword ? 'input-error' : ''; ?>"
                   required
                   <?php echo $remainingSeconds > 0 ? 'disabled' : ''; ?>
                   value="<?php echo htmlspecialchars($password); ?>">

            <?php if ($errPassword): ?>
                <div class="field-error"><?php echo htmlspecialchars($errPassword); ?></div>
            <?php endif; ?>

            <button type="submit" id="loginButton"
                    <?php echo $remainingSeconds > 0 ? 'disabled' : ''; ?>>
                Login
            </button>
        </form>

        <div class="link-row">
            <div>Don't have a visitor account? <a href="user/user_register.php">Register here</a></div>
            <div><a href="user/forgot_password.php">Forgot your password?</a></div>
            <div class="back-row"><a href="index.php">&larr; Back to main page</a></div>
        </div>
    </div>

    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        let remainingSeconds = <?php echo (int) $remainingSeconds; ?>;

        if (remainingSeconds > 0) {
            const password = document.getElementById('password');
            const loginButton = document.getElementById('loginButton');

            password.disabled = true;
            loginButton.disabled = true;

            Swal.fire({
                icon: 'warning',
                title: 'Too Many Login Attempts!',
                html: 'You have reached 5 attempts.<br>Please wait <b id="countdown"></b> before trying again.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                confirmButtonText: 'Okay',
                didOpen: function () {
                    const countdown = document.getElementById('countdown');

                    function updateCountdown() {
                        const minutes = Math.floor(remainingSeconds / 60);
                        const seconds = remainingSeconds % 60;

                        countdown.textContent =
                            minutes + ':' + String(seconds).padStart(2, '0');

                        if (remainingSeconds <= 0) {
                            clearInterval(timer);

                            password.disabled = false;
                            loginButton.disabled = false;

                            Swal.close();

                            Swal.fire({
                                icon: 'success',
                                title: 'You Can Login Again!',
                                text: 'The 5-minute waiting period has ended.',
                                confirmButtonText: 'Okay'
                            });

                            return;
                        }

                        remainingSeconds--;
                    }

                    updateCountdown();

                    const timer = setInterval(updateCountdown, 1000);
                }
            });
        }
    });
    </script>

</body>
</html>
