
<?php
include '../db.php';
include '../auth.php';

require_permission('view_logs');

$activePage = 'logs';

$showArchived = isset($_GET['archived']) && $_GET['archived'] === '1';

if ($showArchived && !can('archive_visits')) {
    header("Location: logs.php");
    exit();
}

$where = $showArchived
    ? "visits.deleted_at IS NOT NULL"
    : "visits.deleted_at IS NULL";

$sql = "SELECT visits.id, visits.purpose, visits.purpose_other, visits.visit_date, visits.qr_code,
               visits.status, visits.time_in, visits.time_out,
               users.full_name, users.contact_number,
               CASE
                   WHEN visits.status = 'checked-in'
                   AND visits.time_in IS NOT NULL
                   THEN TIMESTAMPDIFF(MINUTE, visits.time_in, NOW())
                   ELSE 0
               END AS stay_minutes
        FROM visits
        JOIN users ON users.id = visits.user_id
        WHERE $where
        ORDER BY visits.created_at DESC";

$result = mysqli_query($conn, $sql);
$totalVisits = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Visitor Logs - SLSU Visitor Log System</title>

    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="../script.js?v=<?php echo filemtime(__DIR__ . '/../script.js'); ?>" defer></script>

    <script>
        const CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;
    </script>

    <script src="../qr_modal.js" defer></script>

    <style>
        .long-stay-badge {
            display: inline-block;
            background: #fff0f0;
            color: #b42318;
            border: 1px solid #f5b7b1;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            margin-top: 6px;
        }

        .stay-duration {
            display: block;
            color: #b42318;
            font-size: 11px;
            margin-top: 4px;
            font-weight: 600;
        }
    </style>
</head>

<body>

    <div class="page-wrap">

        <?php include '_nav.php'; ?>

        <div class="panel">

            <div class="panel-header">

                <div>
                    <h1>
                        <?php echo $showArchived ? 'Archived Logs' : 'Visitor Logs'; ?>
                    </h1>

                    <div class="sub">
                        <?php echo $showArchived ? 'Archived records' : 'All recorded campus visits'; ?> —
                        <span id="totalVisitsCount"><?php echo $totalVisits; ?></span> total
                    </div>
                </div>

                <div class="header-actions">

                    <?php if ($showArchived): ?>

                        <a href="logs.php" class="fab-add">
                            Back to logs
                        </a>

                    <?php else: ?>

                        <?php if (can('archive_visits')): ?>
                            <a href="logs.php?archived=1" class="fab-add fab-light">
                                View archived
                            </a>
                        <?php endif; ?>

                        <a href="scan.php" class="fab-add">
                            Scan Visitor QR
                        </a>

                    <?php endif; ?>

                </div>

            </div>

            <input
                type="text"
                id="searchBox"
                class="search-box"
                placeholder="Search by visitor name..."
            >

            <table id="logsTable">

                <tr>
                    <th>Visitor</th>
                    <th>Contact #</th>
                    <th>Purpose</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>QR</th>
                </tr>

                <?php if ($totalVisits > 0): ?>

                    <?php while ($row = mysqli_fetch_assoc($result)): ?>

                        <?php
                        $purposeText = purpose_label(
                            $row['purpose'],
                            $row['purpose_other']
                        );

                        $isLongStay = (
                            $row['status'] === 'checked-in' &&
                            (int) $row['stay_minutes'] >= 120
                        );

                        $stayHours = floor((int) $row['stay_minutes'] / 60);
                        $stayRemainder = (int) $row['stay_minutes'] % 60;
                        ?>

                        <tr data-id="<?php echo $row['id']; ?>">

                            <td>
                                <?php echo htmlspecialchars($row['full_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['contact_number']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($purposeText); ?>
                            </td>

                            <td>
                                <?php echo fmt_date($row['visit_date']); ?>
                            </td>

                            <td>

                                <?php
                                $statusClass = "badge-" . $row['status'];
                                $statusLabel = ucwords(str_replace('-', ' ', $row['status']));
                                ?>

                                <span class="badge <?php echo htmlspecialchars($statusClass); ?>">
                                    <?php echo htmlspecialchars($statusLabel); ?>
                                </span>

                                <?php if ($isLongStay): ?>

                                    <br>

                                    <span class="long-stay-badge">
                                        LONG STAY
                                    </span>

                                    <span class="stay-duration">
                                        <?php echo $stayHours; ?>h <?php echo $stayRemainder; ?>m
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>
                                <?php echo fmt_time($row['time_in']); ?>
                            </td>

                            <td>
                                <?php echo fmt_time($row['time_out']); ?>
                            </td>

                            <td>

                                <img
                                    class="qr-thumb view-qr"
                                    src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?php echo urlencode($row['qr_code']); ?>"
                                    alt="QR Code"
                                    title="Click to view / print"
                                    data-qr="<?php echo htmlspecialchars($row['qr_code']); ?>"
                                    data-title="<?php echo htmlspecialchars($row['full_name']); ?>"
                                    data-sub="<?php echo htmlspecialchars($purposeText . ' — ' . fmt_date($row['visit_date'])); ?>"
                                >

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">

                            <div class="empty-state">
                                <?php
                                echo $showArchived
                                    ? 'No archived logs.'
                                    : 'No visitor logs yet.';
                                ?>
                            </div>

                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>
    </div>

    <script src="logs.js" defer></script>

</body>
</html>
