<?php
function report_range() {
    $to   = isset($_GET['to'])   && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to'])   ? $_GET['to']   : date('Y-m-d');
    $from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : date('Y-m-d', strtotime('-29 days'));
    if ($from > $to) { $tmp = $from; $from = $to; $to = $tmp; }
    return [$from, $to];
}

function report_rows($conn, $from, $to) {
    $sql = "SELECT visit_date,
                   COUNT(*) AS total,
                   SUM(status = 'pending')     AS pending,
                   SUM(status = 'checked-in')  AS checked_in,
                   SUM(status = 'checked-out') AS checked_out
            FROM visits
            WHERE deleted_at IS NULL AND visit_date BETWEEN ? AND ?
            GROUP BY visit_date
            ORDER BY visit_date DESC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $from, $to);
    mysqli_stmt_execute($stmt);
    return mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
}
?>
