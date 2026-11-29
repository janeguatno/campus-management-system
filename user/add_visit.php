<?php
include '../db.php';
include '../auth.php';

if (!can('own_visits')) {
    header("Location: ../login.php");
    exit();
}

$allowed = ["Meeting with Faculty", "Enrollment / Registrar", "Job Interview", "Delivery", "Event / Seminar", "Other"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id       = $_SESSION['user_id'];
    $purpose       = trim($_POST['purpose'] ?? '');
    $purpose_other = trim($_POST['purpose_other'] ?? '');

    if (!in_array($purpose, $allowed, true)) {
        header("Location: user_dashboard.php");
        exit();
    }

    // "Other" -> the visitor must say what the purpose is
    if ($purpose === 'Other') {
        if ($purpose_other === '') {
            header("Location: user_dashboard.php?err=other");
            exit();
        }
        $purpose_other = mb_substr($purpose_other, 0, 150);
    } else {
        $purpose_other = null;
    }

    $qr_code = bin2hex(random_bytes(16));

    $sql = "INSERT INTO visits (user_id, purpose, purpose_other, visit_date, qr_code, status)
            VALUES (?, ?, ?, CURDATE(), ?, 'pending')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "isss", $user_id, $purpose, $purpose_other, $qr_code);
    mysqli_stmt_execute($stmt);

    header("Location: user_dashboard.php?new_qr=" . urlencode($qr_code));
    exit();

} else {
    header("Location: user_dashboard.php");
    exit();
}
?>
