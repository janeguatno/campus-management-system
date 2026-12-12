<?php
include '../db.php';
include '../auth.php';

require_permission_json('archive_visits');

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['visit_id'])) {
    echo json_encode(["success" => false, "message" => "Invalid request."]);
    exit();
}

verify_csrf();
$visit_id = (int) $_POST['visit_id'];
$action   = isset($_POST['action']) && $_POST['action'] === 'restore' ? 'restore' : 'archive';

$sql = $action === 'restore'
    ? "UPDATE visits SET deleted_at = NULL WHERE id = ?"
    : "UPDATE visits SET deleted_at = NOW() WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $visit_id);

if (mysqli_stmt_execute($stmt)) {
    write_audit($conn, $action === 'restore' ? 'visit_restored' : 'visit_archived', 'visit', $visit_id, 'Visit changed by staff');
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Could not update this record."]);
}
?>
