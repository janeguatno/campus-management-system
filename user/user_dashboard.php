<?php
include '../db.php';
include '../auth.php';

if (!can('own_visits')) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM visits WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$new_qr = isset($_GET['new_qr']) ? $_GET['new_qr'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Visits - SLSU Visitor Log System</title>
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../script.js?v=<?php echo filemtime(__DIR__ . '/../script.js'); ?>" defer></script>
    <script src="../qr_modal.js" defer></script>
</head>
<body>

    <div class="page-wrap">

        <div class="navbar">
            <div class="brand">SLSU Visitor Log</div>
            <div class="nav-links">
                <span style="color:#cfd6e4; font-size:15px;">Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>My Visit Records</h1>
                    <div class="sub">All your campus visits and their QR codes</div>
                </div>
                <button class="fab-add" id="openAddVisit">+ Add Visit</button>
            </div>

            <table>
                <tr>
                    <th>Date</th>
                    <th>Purpose</th>
                    <th>Status</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>QR Code</th>
                </tr>
                <?php if (mysqli_num_rows($result) > 0) : ?>
                    <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['visit_date']); ?></td>
                            <td><?php echo htmlspecialchars(purpose_label($row['purpose'], $row['purpose_other'])); ?></td>
                            <td>
                                <?php
                                    $statusClass = "badge-" . $row['status'];
                                    $statusLabel = ucwords(str_replace('-', ' ', $row['status']));
                                ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
                            </td>
                            <td><?php echo $row['time_in'] ? htmlspecialchars($row['time_in']) : '—'; ?></td>
                            <td><?php echo $row['time_out'] ? htmlspecialchars($row['time_out']) : '—'; ?></td>
                            <td>
                                <img class="qr-thumb view-qr"
                                     src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo urlencode($row['qr_code']); ?>"
                                     alt="QR Code" title="Click to view / print"
                                     data-qr="<?php echo htmlspecialchars($row['qr_code']); ?>"
                                     data-title="<?php echo htmlspecialchars(purpose_label($row['purpose'], $row['purpose_other'])); ?>"
                                     data-sub="Show this to the guard at the gate. — <?php echo htmlspecialchars($row['visit_date']); ?>">
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else : ?>
                    <tr><td colspan="6"><div class="empty-state">You have no visit records yet. Click "+ Add Visit" to create one.</div></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </div>

    <div class="modal-overlay" id="addVisitModal">
        <div class="modal-box">
            <button class="modal-close" id="closeAddVisit">&times;</button>
            <h2>New Campus Visit</h2>
            <p class="modal-sub">Fill in your visit details. A unique QR code will be generated for the guard to scan.</p>

            <form method="POST" action="add_visit.php" class="validate-form">
                <select name="purpose" id="purposeSelect" required>
                    <option value="">-- Select Purpose of Visit --</option>
                    <option value="Meeting with Faculty">Meeting with Faculty</option>
                    <option value="Enrollment / Registrar">Enrollment / Registrar</option>
                    <option value="Job Interview">Job Interview</option>
                    <option value="Delivery">Delivery</option>
                    <option value="Event / Seminar">Event / Seminar</option>
                    <option value="Other">Other</option>
                </select>
                <input type="text" name="purpose_other" id="purposeOther" placeholder="Please specify your purpose" maxlength="150" style="display:none;">
                <button type="submit">Generate QR Code</button>
            </form>
        </div>
    </div>


    <script>
        document.getElementById('openAddVisit').addEventListener('click', function () {
            document.getElementById('addVisitModal').classList.add('active');
        });
        document.getElementById('closeAddVisit').addEventListener('click', function () {
            document.getElementById('addVisitModal').classList.remove('active');
        });

        // "Other" -> show + require the "please specify" box
        const purposeSelect = document.getElementById('purposeSelect');
        const purposeOther  = document.getElementById('purposeOther');
        purposeSelect.addEventListener('change', function () {
            const isOther = this.value === 'Other';
            purposeOther.style.display = isOther ? 'block' : 'none';
            purposeOther.required = isOther;
            if (!isOther) { purposeOther.value = ''; }
            if (isOther) { purposeOther.focus(); }
        });

        <?php if (isset($_GET['err']) && $_GET['err'] === 'other'): ?>
        Swal.fire({ icon: 'warning', title: 'Please specify', text: 'Tell us your purpose when you choose "Other".', confirmButtonColor: '#14203a' });
        <?php endif; ?>

        <?php if ($new_qr): ?>
        const qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=<?php echo urlencode($new_qr); ?>";
        Swal.fire({
            icon: 'success',
            title: 'Visit Created!',
            html: '<p style="font-size:13px;color:#555;margin-bottom:10px;">Show this QR code to the guard at the gate. You can view or print it anytime by clicking the QR in your list.</p><img src="' + qrUrl + '" style="width:220px;height:220px;">',
            confirmButtonText: 'Done',
            confirmButtonColor: '#14203a'
        });
        window.history.replaceState({}, document.title, "user_dashboard.php");
        <?php endif; ?>
    </script>

</body>
</html>