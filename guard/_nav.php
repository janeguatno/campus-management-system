<?php
?>
        <div class="navbar">
            <div class="brand">SLSU Visitor Log — Guard</div>
            <div class="nav-links">
                <a href="dashboard.php" class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <a href="logs.php" class="<?php echo $activePage === 'logs' ? 'active' : ''; ?>">Logs</a>
                <a href="scan.php" class="<?php echo $activePage === 'scan' ? 'active' : ''; ?>">Scan QR</a>
                <span style="color:#cfd6e4; font-size:12px;"><?php echo htmlspecialchars($_SESSION['staff_name']); ?></span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
