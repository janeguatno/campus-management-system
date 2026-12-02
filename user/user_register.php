<?php
include '../db.php';

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $contact_number = trim($_POST['contact_number']);
    $password = trim($_POST['password']);

    if ($full_name === "" || $email === "" || $contact_number === "" || $password === "") {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strpos($email, '@') === false) {
        $error = "Invalid email. It must contain \"@\" and a domain, e.g. name@gmail.com.";
    } elseif (!preg_match('/^[0-9]{11}$/', $contact_number)) {
        $error = "Contact number must be exactly 11 digits (numbers only, no letters or symbols).";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {

        $check_sql = "SELECT id FROM users WHERE email = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "s", $email);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);

        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error = "This email is already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (full_name, email, password, contact_number) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssss", $full_name, $email, $hashed_password, $contact_number);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Account created successfully! You may now log in.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Visitor Registration - SLSU Visitor Log System</title>
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../script.js?v=<?php echo filemtime(__DIR__ . '/../script.js'); ?>" defer></script>
</head>
<body>

    <div class="card">
        <h1>Visitor Registration</h1>
        <p class="subtitle">Create an account to get your QR code</p>
        <div class="divider"></div>

        <?php if ($error): ?><div class="error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if ($success): ?><div class="success"><?php echo htmlspecialchars($success); ?> Redirecting to login...</div><?php endif; ?>

        <form method="POST" action="user_register.php" class="validate-form" id="registerForm" novalidate>
            <input type="text" name="full_name" placeholder="Full Name" required
                   value="<?php echo (!$success && isset($_POST['full_name'])) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
            <input type="email" name="email" placeholder="Email Address" required
                   value="<?php echo (!$success && isset($_POST['email'])) ? htmlspecialchars($_POST['email']) : ''; ?>">
            <input type="text" name="contact_number" id="contact_number" placeholder="Contact Number"
                   maxlength="11" inputmode="numeric" required
                   value="<?php echo (!$success && isset($_POST['contact_number'])) ? htmlspecialchars($_POST['contact_number']) : ''; ?>">
            <input type="password" name="password" placeholder="Password" class="toggle-password" required
                   value="<?php echo ($error && isset($_POST['password'])) ? htmlspecialchars($_POST['password']) : ''; ?>">
            <button type="submit">Register</button>
        </form>

        <div class="link-row">
            <div>Already have an account? <a href="../login.php"> Login here</a></div>
            <div class="back-row"><a href="../index.php">Back to main page</a></div>
        </div>
    </div>

    <script>
        document.getElementById('contact_number').addEventListener('input', function (e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        var hasSwal = (typeof Swal !== 'undefined');

        <?php if ($error): ?>
        if (hasSwal) {
            Swal.fire({
                icon: 'error',
                title: 'Registration Failed',
                text: <?php echo json_encode($error); ?>,
                confirmButtonColor: '#14203a'
            });
        }
        <?php endif; ?>

        <?php if ($success): ?>
        if (hasSwal) {
            Swal.fire({
                icon: 'success',
                title: 'Welcome!',
                text: <?php echo json_encode($success); ?>,
                confirmButtonColor: '#14203a'
            }).then(function () {
                window.location.href = '../login.php';
            });
        } else {
            setTimeout(function () { window.location.href = '../login.php'; }, 1500);
        }
        <?php endif; ?>
    </script>

</body>
</html>