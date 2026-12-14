<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireAdmin();

$page_title = 'Users & Roles (Admin)';
$users = $pdo->query("SELECT u.*, e.emp_code FROM users u LEFT JOIN employees e ON u.employee_id = e.id ORDER BY u.id ASC")->fetchAll();
$allEmployees = $pdo->query("SELECT id, emp_code, full_name FROM employees ORDER BY full_name ASC")->fetchAll();
$me = currentUser();

require_once 'includes/header.php';
?>

<div class="flex justify-between items-center mb-3">
    <div class="text-sm text-muted">Public sign-up is disabled. Only Admins can create staff logins. New users must change their password on first login.</div>
    <button type="button" class="btn btn-sm btn-primary" onclick="openModal('userModal')">+ Create User Login</button>
</div>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Linked Employee</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th class="text-right">Controls</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div class="fw-bold"><?= e($u['full_name']) ?> <?= (int)$u['id']===(int)$me['id'] ? '<span class="badge badge-gray">You</span>' : '' ?></div>
                        <div class="text-xs text-muted">@<?= e($u['username']) ?></div>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge <?= $u['role']==='Admin'?'badge-indigo':'badge-success' ?>"><?= e($u['role']) ?></span></td>
                    <td><?= e($u['emp_code'] ?: '—') ?></td>
                    <td><span class="badge <?= $u['status']==='Active'?'badge-success':'badge-gray' ?>"><?= e($u['status']) ?></span></td>
                    <td class="text-xs text-muted"><?= e($u['last_login'] ?: 'Never') ?></td>
                    <td class="text-right" style="white-space:nowrap;">
                        <?php if ((int)$u['id'] !== (int)$me['id']): ?>
                            <form method="POST" action="actions.php" style="display:inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="change_user_role">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="new_role" value="<?= $u['role']==='Admin'?'Employee':'Admin' ?>">
                                <button type="submit" class="btn btn-sm btn-outline">Switch Role</button>
                            </form>
                            <form method="POST" action="actions.php" style="display:inline;">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="toggle_user_status">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $u['status']==='Active'?'Inactive':'Active' ?>">
                                <button type="submit" class="btn btn-sm btn-light"><?= $u['status']==='Active'?'Deactivate':'Activate' ?></button>
                            </form>
                            <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Delete this user account?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-light-danger">🗑️</button>
                            </form>
                        <?php else: ?>
                            <span class="text-xs text-muted">Active Session</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-backdrop" id="userModal">
    <div class="modal-box">
        <form method="POST" action="actions.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_user">
            <div class="modal-header">
                <h3 class="modal-title">Create User Account</h3>
                <button type="button" class="modal-close" onclick="closeModal('userModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2">
                    <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Username *</label><input type="text" name="username" class="form-control" required></div>
                </div>
                <div class="form-group"><label class="form-label">Work Email *</label><input type="email" name="email" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Temporary Password (8+ chars, A-Z, a-z, 0-9) *</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">Role *</label>
                        <select name="role" class="form-select">
                            <option value="Employee">Employee</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Link Employee (Required for scoping)</label>
                        <select name="employee_id" class="form-select">
                            <option value="">-- None --</option>
                            <?php foreach ($allEmployees as $ae): ?>
                                <option value="<?= $ae['id'] ?>"><?= e($ae['full_name']) ?> (<?= e($ae['emp_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('userModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create User</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
