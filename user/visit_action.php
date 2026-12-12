<?php
include '../db.php';
include '../auth.php';
require_permission('own_visits');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: user_dashboard.php'); exit(); }
verify_csrf();
$user_id = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$id = (int)($_POST['visit_id'] ?? 0);
if ($id < 1 || !in_array($action, ['edit', 'cancel'], true)) { header('Location: user_dashboard.php?msg=invalid'); exit(); }
$check = mysqli_prepare($conn, "SELECT id,status,visit_date FROM visits WHERE id=? AND user_id=? AND deleted_at IS NULL LIMIT 1");
mysqli_stmt_bind_param($check, 'ii', $id, $user_id); mysqli_stmt_execute($check);
$visit = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
if (!$visit || $visit['status'] !== 'pending') { header('Location: user_dashboard.php?msg=locked'); exit(); }
if ($action === 'cancel') {
    $stmt = mysqli_prepare($conn, "UPDATE visits SET status='cancelled' WHERE id=? AND user_id=? AND status='pending' AND deleted_at IS NULL");
    mysqli_stmt_bind_param($stmt, 'ii', $id, $user_id); mysqli_stmt_execute($stmt);
    if (mysqli_stmt_affected_rows($stmt) === 1) { write_audit($conn, 'visit_cancelled', 'visit', $id, 'Visitor cancelled pending visit'); header('Location: user_dashboard.php?msg=cancelled'); } else { header('Location: user_dashboard.php?msg=locked'); }
    exit();
}
$allowed = ['Meeting with Faculty','Enrollment / Registrar','Job Interview','Delivery','Event / Seminar','Other'];
$purpose = trim($_POST['purpose'] ?? '');
$other = trim($_POST['purpose_other'] ?? '');
$date = trim($_POST['visit_date'] ?? '');
$d = DateTime::createFromFormat('Y-m-d', $date);
if (!in_array($purpose, $allowed, true) || !$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d') || ($purpose === 'Other' && $other === '')) {
    header('Location: user_dashboard.php?msg=invalid'); exit();
}
$other = $purpose === 'Other' ? mb_substr($other, 0, 150) : null;
$count = mysqli_prepare($conn, "SELECT COUNT(*) total FROM visits WHERE user_id=? AND visit_date=? AND deleted_at IS NULL AND status<>'cancelled' AND id<>?");
mysqli_stmt_bind_param($count, 'isi', $user_id, $date, $id); mysqli_stmt_execute($count);
if ((int)mysqli_fetch_assoc(mysqli_stmt_get_result($count))['total'] >= 3) { header('Location: user_dashboard.php?msg=limit'); exit(); }
$newQr = bin2hex(random_bytes(32));
$update = mysqli_prepare($conn, "UPDATE visits SET purpose=?,purpose_other=?,visit_date=?,qr_code=? WHERE id=? AND user_id=? AND status='pending' AND deleted_at IS NULL");
mysqli_stmt_bind_param($update, 'ssssii', $purpose, $other, $date, $newQr, $id, $user_id);
if (mysqli_stmt_execute($update) && mysqli_stmt_affected_rows($update) >= 0) write_audit($conn, 'visit_updated', 'visit', $id, 'Visitor edited pending visit');
header('Location: user_dashboard.php?msg=updated'); exit();
?>
