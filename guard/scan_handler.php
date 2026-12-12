<?php

include '../db.php';
include '../auth.php';

require_permission_json('scan');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['qr_code'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request.'
    ]);

    exit();
}

verify_csrf();

$qr = trim($_POST['qr_code']);

$q = mysqli_prepare(
    $conn,
    "SELECT visits.*, users.full_name
    FROM visits
    JOIN users ON users.id = visits.user_id
    WHERE visits.qr_code = ?
    AND visits.deleted_at IS NULL
    AND users.deleted_at IS NULL
    LIMIT 1"
);

mysqli_stmt_bind_param($q, 's', $qr);
mysqli_stmt_execute($q);

$v = mysqli_fetch_assoc(mysqli_stmt_get_result($q));

if (!$v) {
    echo json_encode([
        'success' => false,
        'message' => 'QR code not recognized.'
    ]);

    exit();
}

if ($v['visit_date'] !== date('Y-m-d')) {
    echo json_encode([
        'success' => false,
        'message' => 'This QR code is not valid today. Scheduled date: ' .
            date('M j, Y', strtotime($v['visit_date'])) . '.'
    ]);

    exit();
}

if ($v['status'] === 'pending') {

    $q = mysqli_prepare(
        $conn,
        "UPDATE visits
        SET status = 'checked-in', time_in = NOW()
        WHERE id = ?
        AND status = 'pending'
        AND visit_date = CURDATE()
        AND deleted_at IS NULL"
    );

    mysqli_stmt_bind_param($q, 'i', $v['id']);
    mysqli_stmt_execute($q);

    if (mysqli_stmt_affected_rows($q) !== 1) {
        echo json_encode([
            'success' => false,
            'message' => 'Visit changed by another scanner. Scan again.'
        ]);

        exit();
    }

    write_audit(
        $conn,
        'visitor_checked_in',
        'visit',
        (int) $v['id'],
        'Checked in by guard'
    );

    echo json_encode([
        'success' => true,
        'title' => 'Checked In',
        'message' => $v['full_name'] . ' has checked in for: ' .
            purpose_label($v['purpose'], $v['purpose_other'])
    ]);

} elseif ($v['status'] === 'checked-in') {

    $q = mysqli_prepare(
        $conn,
        "UPDATE visits
        SET status = 'checked-out', time_out = NOW()
        WHERE id = ?
        AND status = 'checked-in'
        AND visit_date = CURDATE()
        AND deleted_at IS NULL"
    );

    mysqli_stmt_bind_param($q, 'i', $v['id']);
    mysqli_stmt_execute($q);

    if (mysqli_stmt_affected_rows($q) !== 1) {
        echo json_encode([
            'success' => false,
            'message' => 'Visit changed by another scanner. Scan again.'
        ]);

        exit();
    }

    write_audit(
        $conn,
        'visitor_checked_out',
        'visit',
        (int) $v['id'],
        'Checked out by guard'
    );

    echo json_encode([
        'success' => true,
        'title' => 'Checked Out',
        'message' => $v['full_name'] . ' has checked out. Thank you for visiting!'
    ]);

} else {

    echo json_encode([
        'success' => false,
        'message' => 'This visit has already been completed.'
    ]);

}

?>