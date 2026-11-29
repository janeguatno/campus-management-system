<?php
include '../db.php';
include '../auth.php';
include 'report_data.php';
require_permission('view_dashboard');

list($from, $to) = report_range();

$sql = "SELECT visits.visit_date, users.full_name, users.contact_number, visits.purpose,
               visits.purpose_other, visits.status, visits.time_in, visits.time_out
        FROM visits JOIN users ON users.id = visits.user_id
        WHERE visits.deleted_at IS NULL AND visits.visit_date BETWEEN ? AND ?
        ORDER BY visits.visit_date DESC, visits.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $from, $to);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="visitor_report_' . $from . '_to_' . $to . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Date', 'Visitor', 'Contact', 'Purpose', 'Status', 'Time In', 'Time Out']);
while ($r = mysqli_fetch_assoc($res)) {
    fputcsv($out, [$r['visit_date'], $r['full_name'], "\t" . $r['contact_number'],
        purpose_label($r['purpose'], $r['purpose_other']), $r['status'], $r['time_in'], $r['time_out']]);
}
fclose($out);
?>
