<?php
?>
        <div class="navbar">
            <div class="brand">SLSU Visitor Log — <?php echo ucfirst($_SESSION['role']); ?></div>
            <div class="nav-links">
                <?php if (can('view_dashboard')): ?>
                    <a href="dashboard.php" class="<?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
                <?php endif; ?>
                <?php if (can('view_logs')): ?>
                    <a href="logs.php" class="<?php echo $activePage === 'logs' ? 'active' : ''; ?>">Logs</a>
                <?php endif; ?>
                <?php if (can('scan')): ?>
                    <a href="scan.php" class="<?php echo $activePage === 'scan' ? 'active' : ''; ?>">Scan QR</a>
                <?php endif; ?>
                <?php if (can('manage_users')): ?>
                    <a href="../admin/users.php">Manage Users</a>
                <?php endif; ?>
                <span style="color:#cfd6e4; font-size:12px;"><?php echo htmlspecialchars($_SESSION['staff_name']); ?></span>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        </div>