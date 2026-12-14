
<?php

include '../db.php';
include '../auth.php';
include 'report_data.php';

require_permission('view_dashboard');

$activePage = 'dashboard';

list($from, $to) = report_range();

$live = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT SUM(visit_date = CURDATE()) AS today,
            SUM(status = 'checked-in' AND visit_date = CURDATE()) AS inside_now,
            SUM(status = 'pending') AS pending_now
     FROM visits
     WHERE deleted_at IS NULL"));

$stmt = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total,
            COUNT(DISTINCT user_id) AS unique_visitors,
            SUM(status = 'checked-out') AS completed,
            AVG(CASE WHEN status = 'checked-out' THEN TIMESTAMPDIFF(MINUTE, time_in, time_out) END) AS avg_minutes
     FROM visits
     WHERE deleted_at IS NULL
     AND visit_date BETWEEN ? AND ?");

mysqli_stmt_bind_param($stmt, "ss", $from, $to);
mysqli_stmt_execute($stmt);

$range = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$stmt = mysqli_prepare($conn,
    "SELECT purpose, COUNT(*) AS c
     FROM visits
     WHERE deleted_at IS NULL
     AND visit_date BETWEEN ? AND ?
     GROUP BY purpose
     ORDER BY c DESC");

mysqli_stmt_bind_param($stmt, "ss", $from, $to);
mysqli_stmt_execute($stmt);

$byPurpose = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$days = report_rows($conn, $from, $to);

$maxDay = 1;

foreach ($days as $d) {
    $maxDay = max($maxDay, (int) $d['total']);
}

$maxPurpose = 1;

foreach ($byPurpose as $p) {
    $maxPurpose = max($maxPurpose, (int) $p['c']);
}

$avg = $range['avg_minutes'] !== null
    ? round($range['avg_minutes']) . ' min'
    : '—';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard - SLSU Visitor Log System</title>

    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
</head>

<body>

    <div class="page-wrap">

        <?php include '_nav.php'; ?>

        <div class="panel" id="reportPanel">

            <div class="panel-header">

                <div>
                    <h1>Visitor Dashboard</h1>
                    <div class="sub">Metrics and reports of campus visitors</div>
                </div>

            </div>

            <div class="stat-grid">

                <div class="stat">
                    <div class="stat-num">
                        <?php echo (int) $live['today']; ?>
                    </div>
                    <div class="stat-label">Visits today</div>
                </div>

                <div class="stat stat-green">
                    <div class="stat-num">
                        <?php echo (int) $live['inside_now']; ?>
                    </div>
                    <div class="stat-label">Currently inside</div>
                </div>

                <div class="stat stat-gold">
                    <div class="stat-num">
                        <?php echo (int) $live['pending_now']; ?>
                    </div>
                    <div class="stat-label">Pending (not scanned)</div>
                </div>

            </div>

            <form method="GET" class="report-filter no-print">

                <label>
                    From
                    <input type="date" name="from" value="<?php echo $from; ?>">
                </label>

                <label>
                    To
                    <input type="date" name="to" value="<?php echo $to; ?>">
                </label>

                <button type="submit" class="btn-small">
                    Apply
                </button>

                <button
                    type="button"
                    class="btn-small btn-secondary"
                    onclick="window.print()"
                >
                    Print report
                </button>

            </form>

            <h3 class="section-title">
                Report: <?php echo fmt_date($from); ?> to <?php echo fmt_date($to); ?>
            </h3>

            <div class="stat-grid">

                <div class="stat">
                    <div class="stat-num">
                        <?php echo (int) $range['total']; ?>
                    </div>
                    <div class="stat-label">Total visits</div>
                </div>

                <div class="stat">
                    <div class="stat-num">
                        <?php echo (int) $range['unique_visitors']; ?>
                    </div>
                    <div class="stat-label">Unique visitors</div>
                </div>

                <div class="stat">
                    <div class="stat-num">
                        <?php echo (int) $range['completed']; ?>
                    </div>
                    <div class="stat-label">Completed visits</div>
                </div>

                <div class="stat">
                    <div class="stat-num">
                        <?php echo $avg; ?>
                    </div>
                    <div class="stat-label">Avg. stay</div>
                </div>

            </div>

            <div class="chart-grid">

                <div>

                    <h3 class="section-title">Visits by purpose</h3>

                    <?php if (!$byPurpose): ?>
                        <div class="empty-state">No visits in this range.</div>
                    <?php endif; ?>

                    <?php foreach ($byPurpose as $p): ?>

                        <div class="hbar-row">

                            <span class="hbar-label">
                                <?php echo htmlspecialchars($p['purpose']); ?>
                            </span>

                            <span class="hbar-track">
                                <span
                                    class="hbar-fill"
                                    style="width:<?php echo round($p['c'] / $maxPurpose * 100); ?>%"
                                ></span>
                            </span>

                            <span class="hbar-val">
                                <?php echo (int) $p['c']; ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div>

                    <h3 class="section-title">Visits per day</h3>

                    <?php if (!$days): ?>
                        <div class="empty-state">No visits in this range.</div>
                    <?php endif; ?>

                    <?php foreach (array_slice($days, 0, 10) as $d): ?>

                        <div class="hbar-row">

                            <span class="hbar-label">
                                <?php echo fmt_date($d['visit_date']); ?>
                            </span>

                            <span class="hbar-track">
                                <span
                                    class="hbar-fill hbar-navy"
                                    style="width:<?php echo round($d['total'] / $maxDay * 100); ?>%"
                                ></span>
                            </span>

                            <span class="hbar-val">
                                <?php echo (int) $d['total']; ?>
                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </div>

            <h3 class="section-title">Daily report</h3>

            <table>

                <tr>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Pending</th>
                    <th>Checked in</th>
                    <th>Checked out</th>
                </tr>

                <?php if ($days): ?>

                    <?php foreach ($days as $d): ?>

                        <tr>

                            <td>
                                <?php echo fmt_date($d['visit_date']); ?>
                            </td>

                            <td>
                                <?php echo (int) $d['total']; ?>
                            </td>

                            <td>
                                <?php echo (int) $d['pending']; ?>
                            </td>

                            <td>
                                <?php echo (int) $d['checked_in']; ?>
                            </td>

                            <td>
                                <?php echo (int) $d['checked_out']; ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">
                            <div class="empty-state">No visits in this range.</div>
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>
    </div>

</body>
</html>
