<?php
include '../db.php';
include '../auth.php';
require_permission('scan');
$activePage = 'scan';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scan Visitor QR - SLSU Visitor Log System</title>
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
</head>
<body>

    <div class="page-wrap">

        <?php include '_nav.php'; ?>

        <div class="panel">
            <div class="panel-header">
                <div>
                    <h1>Scan Visitor QR Code</h1>
                    <div class="sub">Point the camera at the visitor's QR code</div>
                </div>
            </div>

            <div class="scanner-box">
                <div id="qr-reader"></div>
                <div class="scan-result" id="scanResult">Waiting for camera...</div>
            </div>
        </div>
    </div>

    <script>const CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;</script>
<script src="scan.js" defer></script>

</body>
</html>
