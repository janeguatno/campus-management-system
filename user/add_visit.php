<?php
include '../db.php';
include '../auth.php';

if (!can('own_visits')) {
    header("Location: ../login.php");
    exit();
}

$allowed = ["Meeting with Faculty", "Enrollment / Registrar", "Job Interview", "Delivery", "Event / Seminar", "Other"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verify_csrf();

    $user_id       = $_SESSION['user_id'];
    $purpose       = trim($_POST['purpose'] ?? '');
    $purpose_other = trim($_POST['purpose_other'] ?? '');
    $visit_date = trim($_POST['visit_date'] ?? date('Y-m-d'));
    $dateObject = DateTime::createFromFormat('Y-m-d', $visit_date);
    if (!$dateObject || $dateObject->format('Y-m-d') !== $visit_date || $visit_date < date('Y-m-d')) { header('Location: user_dashboard.php?err=date'); exit(); }

    if (!in_array($purpose, $allowed, true)) {
        header("Location: user_dashboard.php");
        exit();
    }
    
    if ($purpose === 'Other') {
        if ($purpose_other === '') {
            header("Location: user_dashboard.php?err=other");
            exit();
        }
        $purpose_other = mb_substr($purpose_other, 0, 150);
    } else {
        $purpose_other = null;
    }

    $check = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM visits WHERE user_id=? AND visit_date=? AND deleted_at IS NULL AND status<>'cancelled'");
    mysqli_stmt_bind_param($check, 'is', $user_id, $visit_date); mysqli_stmt_execute($check);
    if ((int)mysqli_fetch_assoc(mysqli_stmt_get_result($check))['total'] >= 3) { header("Location: user_dashboard.php?err=limit"); exit(); }
    $qr_code = bin2hex(random_bytes(32));

    $sql = "INSERT INTO visits (user_id, purpose, purpose_other, visit_date, qr_code, status)
            VALUES (?, ?, ?, ?, ?, 'pending')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "issss", $user_id, $purpose, $purpose_other, $visit_date, $qr_code);
    if (mysqli_stmt_execute($stmt)) write_audit($conn, 'visit_created', 'visit', mysqli_insert_id($conn), 'Visitor created visit');

    header("Location: user_dashboard.php?new_qr=" . urlencode($qr_code));
    exit();

} else {
    header("Location: user_dashboard.php");
    exit();
}
?>
