<?php
include '../db.php';
include '../auth.php';
require_permission('own_visits');

$user_id = (int) $_SESSION['user_id'];

$profileStmt = mysqli_prepare(
    $conn,
    'SELECT full_name, email, contact_number
    FROM users
    WHERE id = ? AND deleted_at IS NULL'
);

mysqli_stmt_bind_param($profileStmt, 'i', $user_id);
mysqli_stmt_execute($profileStmt);

$profile = mysqli_fetch_assoc(mysqli_stmt_get_result($profileStmt));

$sql = "SELECT *
        FROM visits
        WHERE user_id = ?
        AND deleted_at IS NULL
        ORDER BY visit_date DESC, created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$new_qr = $_GET['new_qr'] ?? null;

$allowed = [
    'Meeting with Faculty',
    'Enrollment / Registrar',
    'Job Interview',
    'Delivery',
    'Event / Seminar',
    'Other'
];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>My Visits - SLSU Visitor Log System</title>

    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../script.js" defer></script>
    <script src="../qr_modal.js" defer></script>

    <style>
        .navbar .nav-links {
            position: relative
        }

        .user-menu-trigger {
            width: auto;
            background: rgba(255, 255, 255, .10);
            color: #fff;
            padding: 9px 14px;
            border: 1px solid rgba(255, 255, 255, .18);
            border-radius: 999px;
            font-size: 13px
        }

        .user-menu-trigger:hover {
            background: rgba(255, 255, 255, .18);
            transform: none;
            box-shadow: none
        }

        .user-menu {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            min-width: 190px;
            background: #fff;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
            padding: 7px;
            box-shadow: 0 14px 35px rgba(10, 20, 40, .2);
            z-index: 1000
        }

        .user-menu.open {
            display: block
        }

        .user-menu a {
            display: block;
            color: #1a2238 !important;
            padding: 10px 12px !important;
            border-radius: 8px !important;
            text-decoration: none;
            font-size: 13px
        }

        .user-menu a:hover {
            background: #f3f5fa !important;
            color: #12213f !important
        }

        .user-menu a.logout-btn {
            background: #fff5f5 !important;
            color: #b3342f !important;
            margin: 3px 0 0 !important
        }

        .user-menu a.logout-btn:hover {
            background: #b3342f !important;
            color: #fff !important
        }

        .account-grid {
            scroll-margin-top: 20px
        }

        .edit-visit-modal {
            z-index: 1050
        }

        .edit-visit-modal-box {
            max-width: 430px;
            text-align: left;
            padding: 28px
        }

        .edit-visit-form {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 16px
        }

        .edit-visit-form label {
            font-size: 12px;
            font-weight: 700;
            color: #59657a
        }

        .edit-visit-form input,
        .edit-visit-form select {
            margin: 0 0 8px
        }

        .edit-modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 8px
        }

        .edit-modal-actions button {
            flex: 1
        }

        .account-modal {
            z-index: 1100
        }

        .account-modal-box {
            max-width: 410px;
            text-align: left;
            padding: 28px
        }

        .account-modal-box form {
            margin-top: 14px
        }

        .account-modal-box .modal-close {
            width: 32px
        }

        .account-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            margin: 18px 0
        }

        .account-card {
            background: #fff;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
            padding: 18px
        }

        .account-card h2 {
            font-size: 17px;
            color: #14203a;
            margin: 0 0 12px
        }

        .account-card input,
        .account-card select {
            margin-bottom: 10px
        }

        .visit-actions {
            display: flex;
            gap: 7px;
            flex-wrap: wrap
        }

        .visit-actions button {
            padding: 7px 10px;
            font-size: 12px;
            margin: 2px
        }

        .edit-visit-row td {
            background: #f7f9fc;
            padding: 14px
        }

        .edit-visit-row form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 8px;
            align-items: center
        }

        .edit-visit-row input,
        .edit-visit-row select {
            margin: 0
        }

        .muted-note {
            font-size: 12px;
            color: #697386;
            margin-top: 7px
        }
    </style>
</head>

<body>

    <div class="page-wrap">

        <div class="navbar">
            <div class="brand">SLSU Visitor Log</div>

            <div class="nav-links">
                <button
                    type="button"
                    class="user-menu-trigger"
                    id="userMenuTrigger"
                >
                    Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?> ▾
                </button>

                <div class="user-menu" id="userMenu">
                    <a href="#profileSection" class="account-menu-link" data-target="profileSection">
                        My Profile
                    </a>

                    <a href="#passwordSection" class="account-menu-link" data-target="passwordSection">
                        Change Password
                    </a>

                    <a href="../logout.php" class="logout-btn">
                        Logout
                    </a>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="panel" style="padding:12px;margin-bottom:12px;color:#14203a">
                <?php
                $messages = [
                    'cancelled' => 'Your pending visit was cancelled.',
                    'updated' => 'Your pending visit was updated. A new QR code was generated.',
                    'locked' => 'Only pending visits can be edited or cancelled.',
                    'limit' => 'You already have three active visits on that date.',
                    'profile_saved' => 'Your profile was updated.',
                    'password_saved' => 'Your password was changed.',
                    'email_used' => 'That email is already used by another account.',
                    'profile_invalid' => 'Please enter valid profile details.',
                    'password_invalid' => 'Current password or new password details are incorrect.',
                    'invalid' => 'The request could not be completed.',
                    'date' => 'Please choose today or a future visit date.'
                ];

                echo htmlspecialchars($messages[$_GET['msg']] ?? '');
                ?>
            </div>
        <?php endif; ?>

        <div class="modal-overlay account-modal" id="profileModal">
            <div class="modal-box account-modal-box">

                <button
                    type="button"
                    class="modal-close"
                    data-close-modal="profileModal"
                >
                    &times;
                </button>

                <h2>My Profile</h2>

                <p class="modal-sub">
                    View and update your account information.
                </p>

                <form method="POST" action="profile_action.php">
                    <?php echo csrf_field(); ?>

                    <input type="hidden" name="action" value="profile">

                    <input
                        type="text"
                        name="full_name"
                        placeholder="Full name"
                        value="<?php echo htmlspecialchars($profile['full_name'] ?? ''); ?>"
                        required
                    >

                    <input
                        type="email"
                        name="email"
                        placeholder="Email address"
                        value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>"
                        required
                    >

                    <input
                        type="text"
                        name="contact_number"
                        placeholder="11-digit contact number"
                        maxlength="11"
                        pattern="[0-9]{11}"
                        value="<?php echo htmlspecialchars($profile['contact_number'] ?? ''); ?>"
                        required
                    >

                    <button type="submit">Save Profile</button>
                </form>

            </div>
        </div>

        <div class="modal-overlay account-modal" id="passwordModal">
            <div class="modal-box account-modal-box">

                <button
                    type="button"
                    class="modal-close"
                    data-close-modal="passwordModal"
                >
                    &times;
                </button>

                <h2>Change Password</h2>

                <p class="modal-sub">
                    Update your account password securely.
                </p>

                <form method="POST" action="profile_action.php">
                    <?php echo csrf_field(); ?>

                    <input type="hidden" name="action" value="password">

                    <input
                        type="password"
                        name="current_password"
                        placeholder="Current password"
                        required
                    >

                    <input
                        type="password"
                        name="new_password"
                        placeholder="New password (8+ characters)"
                        minlength="8"
                        required
                    >

                    <input
                        type="password"
                        name="confirm_password"
                        placeholder="Confirm new password"
                        minlength="8"
                        required
                    >

                    <button type="submit">Change Password</button>
                </form>

                <p class="muted-note">
                    Forgot your current password?
                    <a href="forgot_password.php">Recover it here</a>.
                </p>

            </div>
        </div>

        <div class="panel">

            <div class="panel-header">
                <div>
                    <h1>My Visit Records</h1>

                    <div class="sub">
                        Edit or cancel requests while they are still pending.
                    </div>
                </div>

                <button class="fab-add" id="openAddVisit">
                    + Add Visit
                </button>
            </div>

            <table>
                <tr>
                    <th>Date</th>
                    <th>Purpose</th>
                    <th>Status</th>
                    <th>Time In</th>
                    <th>Time Out</th>
                    <th>QR Code</th>
                    <th>Actions</th>
                </tr>

                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php $pending = $row['status'] === 'pending'; ?>

                        <tr>
                            <td>
                                <?php echo fmt_date($row['visit_date']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars(purpose_label($row['purpose'], $row['purpose_other'])); ?>
                            </td>

                            <td>
                                <span class="badge badge-<?php echo htmlspecialchars($row['status']); ?>">
                                    <?php echo htmlspecialchars(ucwords(str_replace('-', ' ', $row['status']))); ?>
                                </span>
                            </td>

                            <td>
                                <?php echo fmt_time($row['time_in']); ?>
                            </td>

                            <td>
                                <?php echo fmt_time($row['time_out']); ?>
                            </td>

                            <td>
                                <?php if ($row['status'] !== 'cancelled'): ?>
                                    <img
                                        class="qr-thumb view-qr"
                                        src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo urlencode($row['qr_code']); ?>"
                                        alt="QR Code"
                                        data-qr="<?php echo htmlspecialchars($row['qr_code']); ?>"
                                        data-title="<?php echo htmlspecialchars(purpose_label($row['purpose'], $row['purpose_other'])); ?>"
                                        data-sub="Show this to the guard. — <?php echo htmlspecialchars(fmt_date($row['visit_date'])); ?>"
                                    >
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php if ($pending): ?>

                                    <div class="visit-actions">

                                        <button
                                            type="button"
                                            class="btn-edit"
                                            onclick="toggleEdit(<?php echo (int) $row['id']; ?>)"
                                        >
                                            Edit
                                        </button>

                                        <form
                                            method="POST"
                                            action="visit_action.php"
                                            onsubmit="return confirmVisitCancel(event, this);"
                                        >
                                            <?php echo csrf_field(); ?>

                                            <input type="hidden" name="action" value="cancel">

                                            <input
                                                type="hidden"
                                                name="visit_id"
                                                value="<?php echo (int) $row['id']; ?>"
                                            >

                                            <button type="submit" class="btn-delete">
                                                Cancel
                                            </button>
                                        </form>

                                    </div>

                                <?php else: ?>

                                    <span class="muted-note">
                                        Not editable
                                    </span>

                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if ($pending): ?>

                            <div
                                class="modal-overlay edit-visit-modal"
                                id="edit-<?php echo (int) $row['id']; ?>"
                            >
                                <div class="modal-box edit-visit-modal-box">

                                    <button
                                        type="button"
                                        class="modal-close"
                                        onclick="closeEdit(<?php echo (int) $row['id']; ?>)"
                                    >
                                        &times;
                                    </button>

                                    <h2>Edit Visit</h2>

                                    <p class="modal-sub">
                                        Update the date or purpose of your pending visit.
                                    </p>

                                    <form
                                        method="POST"
                                        action="visit_action.php"
                                        class="edit-visit-form"
                                    >
                                        <?php echo csrf_field(); ?>

                                        <input type="hidden" name="action" value="edit">

                                        <input
                                            type="hidden"
                                            name="visit_id"
                                            value="<?php echo (int) $row['id']; ?>"
                                        >

                                        <label>Visit Date</label>

                                        <input
                                            type="date"
                                            name="visit_date"
                                            min="<?php echo date('Y-m-d'); ?>"
                                            value="<?php echo htmlspecialchars($row['visit_date']); ?>"
                                            required
                                        >

                                        <label>Purpose of Visit</label>

                                        <select name="purpose" class="edit-purpose-select" required>
                                            <?php foreach ($allowed as $p): ?>
                                                <option
                                                    value="<?php echo htmlspecialchars($p); ?>"
                                                    <?php echo $row['purpose'] === $p ? 'selected' : ''; ?>
                                                >
                                                    <?php echo htmlspecialchars($p); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <input
                                            type="text"
                                            name="purpose_other"
                                            class="edit-purpose-other"
                                            maxlength="150"
                                            placeholder="Specify other purpose"
                                            value="<?php echo htmlspecialchars($row['purpose_other'] ?? ''); ?>"
                                            style="<?php echo $row['purpose'] === 'Other' ? '' : 'display:none'; ?>"
                                            <?php echo $row['purpose'] === 'Other' ? 'required' : ''; ?>
                                        >

                                        <div class="edit-modal-actions">
                                            <button type="submit">Save Changes</button>

                                            <button
                                                type="button"
                                                class="btn-small btn-secondary"
                                                onclick="closeEdit(<?php echo (int) $row['id']; ?>)"
                                            >
                                                Cancel
                                            </button>
                                        </div>
                                    </form>

                                    <p class="muted-note">
                                        Saving your changes will generate a new QR code.
                                    </p>

                                </div>
                            </div>

                        <?php endif; ?>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                You have no visit records yet. Click “+ Add Visit” to create one.
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

            </table>

        </div>
    </div>

    <div class="modal-overlay" id="addVisitModal">
        <div class="modal-box">

            <button class="modal-close" id="closeAddVisit">
                &times;
            </button>

            <h2>New Campus Visit</h2>

            <p class="modal-sub">
                Choose your visit date and purpose.
            </p>

            <form
                method="POST"
                action="add_visit.php"
                class="validate-form"
            >
                <?php echo csrf_field(); ?>

                <input
                    type="date"
                    name="visit_date"
                    min="<?php echo date('Y-m-d'); ?>"
                    value="<?php echo date('Y-m-d'); ?>"
                    required
                >

                <select name="purpose" id="purposeSelect" required>
                    <option value="">-- Select Purpose of Visit --</option>

                    <?php foreach ($allowed as $p): ?>
                        <option value="<?php echo htmlspecialchars($p); ?>">
                            <?php echo htmlspecialchars($p); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input
                    type="text"
                    name="purpose_other"
                    id="purposeOther"
                    placeholder="Please specify your purpose"
                    maxlength="150"
                    style="display:none"
                >

                <button type="submit">Generate QR Code</button>
            </form>

        </div>
    </div>

    <script>
        function toggleEdit(id) {
            document.getElementById('edit-' + id).classList.add('active');
        }

        function closeEdit(id) {
            document.getElementById('edit-' + id).classList.remove('active');
        }

        document.querySelectorAll('.edit-visit-modal').forEach(function(modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.edit-visit-modal.active').forEach(function(modal) {
                    modal.classList.remove('active');
                });
            }
        });

        document.getElementById('openAddVisit').addEventListener('click', () =>
            document.getElementById('addVisitModal').classList.add('active')
        );

        document.getElementById('closeAddVisit').addEventListener('click', () =>
            document.getElementById('addVisitModal').classList.remove('active')
        );

        const purposeSelect = document.getElementById('purposeSelect'),
            purposeOther = document.getElementById('purposeOther');

        function updateAddOther() {
            const show = purposeSelect.value === 'Other';

            purposeOther.style.display = show ? 'block' : 'none';
            purposeOther.required = show;

            if (!show) {
                purposeOther.value = '';
            }
        }

        purposeSelect.addEventListener('change', updateAddOther);
        updateAddOther();

        document.querySelector('#addVisitModal form').addEventListener('submit', function(e) {
            if (purposeSelect.value === 'Other' && !purposeOther.value.trim()) {
                e.preventDefault();

                Swal.fire({
                    icon: 'warning',
                    title: 'Purpose Required',
                    text: 'Please specify your other purpose of visit.',
                    confirmButtonColor: '#14203a'
                });

                purposeOther.focus();
            }
        });

        const userMenuTrigger = document.getElementById('userMenuTrigger'),
            userMenu = document.getElementById('userMenu');

        userMenuTrigger.addEventListener('click', function() {
            userMenu.classList.toggle('open');
        });

        document.addEventListener('click', function(e) {
            if (!userMenu.contains(e.target) && !userMenuTrigger.contains(e.target)) {
                userMenu.classList.remove('open');
            }
        });

        document.querySelectorAll('.account-menu-link').forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();

                const modalId = this.dataset.target === 'passwordSection'
                    ? 'passwordModal'
                    : 'profileModal';

                document.getElementById(modalId).classList.add('active');
                userMenu.classList.remove('open');
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach(function(button) {
            button.addEventListener('click', function() {
                document.getElementById(this.dataset.closeModal).classList.remove('active');
            });
        });

        document.querySelectorAll('.account-modal').forEach(function(modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.account-modal.active').forEach(function(modal) {
                    modal.classList.remove('active');
                });
            }
        });

        function confirmVisitCancel(event, form) {
            event.preventDefault();

            Swal.fire({
                title: 'Cancel this visit?',
                text: 'This pending visit will be cancelled.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, cancel visit',
                cancelButtonText: 'Keep visit',
                confirmButtonColor: '#b3342f',
                cancelButtonColor: '#64748b'
            }).then(function(r) {
                if (r.isConfirmed) {
                    form.submit();
                }
            });

            return false;
        }

        document.querySelectorAll('.edit-visit-modal').forEach(function(row) {
            const select = row.querySelector('.edit-purpose-select'),
                other = row.querySelector('.edit-purpose-other');

            function updateOther() {
                const show = select.value === 'Other';

                other.style.display = show ? 'block' : 'none';
                other.required = show;

                if (!show) {
                    other.value = '';
                }
            }

            select.addEventListener('change', updateOther);
            updateOther();
        });

        const flashMessages = {
            cancelled: ['success', 'Visit Cancelled', 'Your pending visit was cancelled.'],
            updated: ['success', 'Visit Updated', 'Your visit was updated and a new QR code was generated.'],
            locked: ['error', 'Action Not Allowed', 'Only pending visits can be edited or cancelled.'],
            limit: ['warning', 'Visit Limit Reached', 'You already have three active visits on that date.'],
            profile_saved: ['success', 'Profile Updated', 'Your profile was updated successfully.'],
            password_saved: ['success', 'Password Changed', 'Your password was changed successfully.'],
            email_used: ['error', 'Email Already Used', 'That email is already used by another account.'],
            profile_invalid: ['error', 'Invalid Profile Details', 'Please enter valid profile details.'],
            password_invalid: ['error', 'Password Error', 'Check your current password and make sure the new passwords match and contain at least 8 characters.'],
            invalid: ['error', 'Request Failed', 'The request could not be completed. Please check your details and try again.'],
            date: ['error', 'Invalid Date', 'Please choose today or a future visit date.'],
            other: ['warning', 'Purpose Required', 'Please specify your other purpose of visit.']
        };

        const params = new URLSearchParams(location.search),
            flash = params.get('msg') || params.get('err');

        if (flash && flashMessages[flash]) {
            const m = flashMessages[flash];

            Swal.fire({
                icon: m[0],
                title: m[1],
                text: m[2],
                confirmButtonColor: '#14203a'
            });

            history.replaceState({}, document.title, 'user_dashboard.php');
        }

        <?php if ($new_qr): ?>

            const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=260x260&data=<?php echo urlencode($new_qr); ?>';

            Swal.fire({
                icon: 'success',
                title: 'Visit Created!',
                html: '<p>Show this QR code to the guard.</p><img src="' + qrUrl + '" style="width:220px;height:220px">',
                confirmButtonColor: '#14203a'
            });

            window.history.replaceState({}, document.title, 'user_dashboard.php');

        <?php endif; ?>
    </script>

</body>
</html>
