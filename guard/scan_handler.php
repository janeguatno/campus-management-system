<?php
include '../db.php';
include '../auth.php';

require_permission_json('scan');

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['qr_code'])) {
    echo json_encode(["success" => false, "message" => "Invalid request."]);
    exit();
}

$qr_code = trim($_POST['qr_code']);

$sql = "SELECT visits.*, users.full_name
        FROM visits
        JOIN users ON users.id = visits.user_id
        WHERE visits.qr_code = ? AND visits.deleted_at IS NULL";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $qr_code);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$visit = mysqli_fetch_assoc($result);

if (!$visit) {
    echo json_encode(["success" => false, "message" => "This QR code was not recognized."]);
    exit();
}

if ($visit['status'] === 'pending') {

    $update = "UPDATE visits SET status = 'checked-in', time_in = NOW() WHERE id = ?";
    $stmt2 = mysqli_prepare($conn, $update);
    mysqli_stmt_bind_param($stmt2, "i", $visit['id']);
    mysqli_stmt_execute($stmt2);

    echo json_encode([
        "success" => true,
        "title"   => "Checked In",
        "message" => $visit['full_name'] . " has checked in for: " . purpose_label($visit['purpose'], $visit['purpose_other'])
    ]);

} elseif ($visit['status'] === 'checked-in') {

    $update = "UPDATE visits SET status = 'checked-out', time_out = NOW() WHERE id = ?";
    $stmt2 = mysqli_prepare($conn, $update);
    mysqli_stmt_bind_param($stmt2, "i", $visit['id']);
    mysqli_stmt_execute($stmt2);

    echo json_encode([
        "success" => true,
        "title"   => "Checked Out",
        "message" => $visit['full_name'] . " has checked out. Thank you for visiting!"
    ]);

} else {
    echo json_encode([
        "success" => false,
        "message" => "This visit has already been completed."
    ]);
}
?>