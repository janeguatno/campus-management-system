<?php
include '../db.php';
include '../auth.php';
require_permission('manage_users');

$tab          = (isset($_GET['tab']) && $_GET['tab'] === 'visitors') ? 'visitors' : 'staff';
$showArchived = isset($_GET['archived']) && $_GET['archived'] === '1';
$cond         = $showArchived ? "users.deleted_at IS NOT NULL" : "users.deleted_at IS NULL";

if ($tab === 'staff') {
    $rows = mysqli_fetch_all(mysqli_query($conn,
        "SELECT admins.id, users.full_name, users.username, users.email, admins.role
         FROM admins
         JOIN users ON users.id = admins.user_id
         WHERE $cond ORDER BY users.full_name"), MYSQLI_ASSOC);
} else {
    $rows = mysqli_fetch_all(mysqli_query($conn,
        "SELECT users.id, users.full_name, users.email, users.contact_number
         FROM users
         WHERE $cond AND users.id NOT IN (SELECT user_id FROM admins)
         ORDER BY users.full_name"), MYSQLI_ASSOC);
}
$q = "tab=$tab" . ($showArchived ? "&archived=1" : "");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Users - SLSU Visitor Log System</title>
    <link rel="stylesheet" href="../style.css?v=<?php echo filemtime(__DIR__ . '/../style.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<div class="page-wrap">

    <div class="navbar">
        <div class="brand">SLSU Visitor Log — Admin</div>
        <div class="nav-links">
            <a href="../guard/dashboard.php">Dashboard</a>
            <a href="../guard/logs.php">Logs</a>
            <a href="../guard/scan.php">Scan QR</a>
            <a href="users.php" class="active">Manage Users</a>
            <span style="color:#cfd6e4; font-size:12px;"><?php echo htmlspecialchars($_SESSION['staff_name']); ?></span>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <h1>Manage Users</h1>
                <div class="sub"><?php echo $showArchived ? 'Archived' : 'Active'; ?> <?php echo $tab === 'staff' ? 'staff accounts' : 'visitor accounts'; ?> — <?php echo count($rows); ?> total</div>
            </div>
            <div class="header-actions">
                <a class="fab-add fab-light" href="users.php?tab=<?php echo $tab; ?><?php echo $showArchived ? '' : '&archived=1'; ?>"><?php echo $showArchived ? 'Active accounts' : 'View archived'; ?></a>
                <?php if (!$showArchived): ?>
                    <button class="fab-add" id="addBtn" type="button">+ Add <?php echo $tab === 'staff' ? 'Staff' : 'Visitor'; ?></button>
                <?php endif; ?>
            </div>
        </div>

        <div class="tabs">
            <a href="users.php?tab=staff<?php echo $showArchived ? '&archived=1' : ''; ?>" class="<?php echo $tab === 'staff' ? 'active' : ''; ?>">Staff</a>
            <a href="users.php?tab=visitors<?php echo $showArchived ? '&archived=1' : ''; ?>" class="<?php echo $tab === 'visitors' ? 'active' : ''; ?>">Visitors</a>
        </div>

        <table>
            <?php if ($tab === 'staff'): ?>
                <tr><th>Full name</th><th>Username</th><th>Email</th><th>Role</th><th>Action</th></tr>
            <?php else: ?>
                <tr><th>Full name</th><th>Email</th><th>Contact #</th><th>Action</th></tr>
            <?php endif; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="5"><div class="empty-state">No accounts here.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                    <?php if ($tab === 'staff'): ?>
                        <td><?php echo htmlspecialchars($r['username']); ?></td>
                        <td><?php echo $r['email'] ? htmlspecialchars($r['email']) : '—'; ?></td>
                        <td><span class="badge <?php echo $r['role'] === 'admin' ? 'badge-checked-out' : 'badge-checked-in'; ?>"><?php echo $r['role']; ?></span></td>
                    <?php else: ?>
                        <td><?php echo htmlspecialchars($r['email']); ?></td>
                        <td><?php echo htmlspecialchars($r['contact_number']); ?></td>
                    <?php endif; ?>
                    <td class="row-actions">
                        <?php if ($showArchived): ?>
                            <button class="btn-restore" data-act="restore" data-id="<?php echo $r['id']; ?>" data-name="<?php echo htmlspecialchars($r['full_name']); ?>">Restore</button>
                        <?php else: ?>
                            <button class="btn-edit" data-act="edit" data-row='<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES); ?>'>Edit</button>
                            <?php if (!($tab === 'staff' && (int)$r['id'] === (int)$_SESSION['staff_id'])): ?>
                                <button class="btn-delete" data-act="archive" data-id="<?php echo $r['id']; ?>" data-name="<?php echo htmlspecialchars($r['full_name']); ?>">Archive</button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<div class="modal-overlay" id="userModal">
    <div class="modal-box">
        <button class="modal-close" id="closeModal" type="button">&times;</button>
        <h2 id="modalTitle">Add account</h2>
        <p class="modal-sub" id="modalSub"></p>
        <form id="userForm" autocomplete="off">
            <input type="text" name="full_name" placeholder="Full Name" required>
            <?php if ($tab === 'staff'): ?>
                <input type="text" name="username" placeholder="Username" required>
                <input type="email" name="email" placeholder="Email (optional)">
                <select name="role" required>
                    <option value="guard">Guard — logs, scan, dashboard</option>
                    <option value="admin">Admin — manage users</option>
                </select>
            <?php else: ?>
                <input type="email" name="email" placeholder="Email Address" required>
                <input type="text" name="contact_number" placeholder="Contact Number (11 digits)" maxlength="11" inputmode="numeric" required>
            <?php endif; ?>
            <input type="password" name="password" id="pwField" placeholder="Password">
            <button type="submit">Save</button>
        </form>
    </div>
</div>

<script>
const TYPE = <?php echo json_encode($tab === 'staff' ? 'staff' : 'visitor'); ?>;
const CSRF_TOKEN = <?php echo json_encode(csrf_token()); ?>;
const modal = document.getElementById('userModal');
const form  = document.getElementById('userForm');
let mode = 'add', editId = 0;

function post(data) {
    return fetch('user_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams(data).toString()
    }).then(r => r.json());
}
function openModal(m, row) {
    mode = m; editId = row ? row.id : 0;
    form.reset();
    document.getElementById('modalTitle').textContent = (m === 'add' ? 'Add ' : 'Edit ') + (TYPE === 'staff' ? 'staff account' : 'visitor account');
    document.getElementById('modalSub').textContent = m === 'edit' ? 'Leave the password blank to keep the current one.' : '';
    document.getElementById('pwField').required = (m === 'add');
    if (row) { Object.keys(row).forEach(k => { if (form.elements[k] && k !== 'password') form.elements[k].value = row[k] || ''; }); }
    modal.classList.add('active');
}
const addBtn = document.getElementById('addBtn');
if (addBtn) addBtn.addEventListener('click', () => openModal('add'));
document.getElementById('closeModal').addEventListener('click', () => modal.classList.remove('active'));

const cn = form.elements['contact_number'];
if (cn) cn.addEventListener('input', () => { cn.value = cn.value.replace(/[^0-9]/g, ''); });

form.addEventListener('submit', function (e) {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(form).entries());
    data.action = mode; data.type = TYPE; data.id = editId; data.csrf_token = CSRF_TOKEN;
    post(data).then(res => {
        if (res.success) {
            Swal.fire({icon: 'success', title: 'Saved', timer: 1200, showConfirmButton: false}).then(() => location.reload());
        } else {
            Swal.fire({icon: 'error', title: 'Could not save', text: res.message, confirmButtonColor: '#14203a'});
        }
    });
});

document.querySelectorAll('[data-act]').forEach(btn => {
    btn.addEventListener('click', function () {
        const act = this.dataset.act;
        if (act === 'edit') { openModal('edit', JSON.parse(this.dataset.row)); return; }
        const verb = act === 'archive' ? 'Archive' : 'Restore';
        Swal.fire({
            icon: 'warning',
            title: verb + ' ' + this.dataset.name + '?',
            text: act === 'archive' ? 'They will no longer be able to log in. You can restore them anytime from "View archived".' : 'They will be able to log in again.',
            showCancelButton: true, confirmButtonText: 'Yes, ' + verb.toLowerCase(),
            confirmButtonColor: '#14203a', cancelButtonColor: '#7a2b31'
        }).then(r => {
            if (!r.isConfirmed) return;
            post({action: act, type: TYPE, id: this.dataset.id, csrf_token: CSRF_TOKEN}).then(res => {
                if (res.success) location.reload();
                else Swal.fire({icon: 'error', title: 'Error', text: res.message, confirmButtonColor: '#14203a'});
            });
        });
    });
});
</script>
</body>
</html>