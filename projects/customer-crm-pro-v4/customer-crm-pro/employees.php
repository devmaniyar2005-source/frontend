<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Employees Directory';
$is_admin = isAdmin();
$search = trim($_GET['search'] ?? '');
$where = "1=1";
$params = [];
if ($search !== '') {
    $where = "(e.full_name LIKE ? OR e.emp_code LIKE ? OR e.designation LIKE ? OR e.department LIKE ? OR e.email LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like, $like, $like];
}
$stmt = $pdo->prepare("SELECT e.*, (SELECT COUNT(*) FROM customers c WHERE c.assigned_employee_id = e.id) AS client_count FROM employees e WHERE $where ORDER BY e.id DESC");
$stmt->execute($params);
$employees = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<div class="flex flex-wrap justify-between items-center gap-2 mb-3">
    <form method="GET" class="flex gap-2" style="flex:1;max-width:400px;">
        <input type="text" name="search" class="form-control" placeholder="Search employee, code, department..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-dark">Search</button>
    </form>
    <?php if ($is_admin): ?>
    <div class="flex gap-2">
        <a href="actions.php?action=export&entity=employees" class="btn btn-sm btn-outline">📤 Export CSV</a>
        <button type="button" class="btn btn-sm btn-teal" onclick="openEmpForm()">+ Add Employee</button>
    </div>
    <?php endif; ?>
</div>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Role & Department</th>
                    <th>Contact & Ext</th>
                    <th>Assigned Clients</th>
                    <th>Status</th>
                    <?php if ($is_admin): ?><th class="text-right">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $emp): ?>
                <tr>
                    <td>
                        <div class="fw-bold"><?= e($emp['full_name']) ?></div>
                        <div class="text-xs text-muted"><?= e($emp['emp_code']) ?> · Joined <?= e($emp['joined_date'] ?: '—') ?></div>
                    </td>
                    <td>
                        <div class="text-sm fw-semibold"><?= e($emp['designation']) ?></div>
                        <div class="text-xs text-muted"><?= e($emp['department']) ?></div>
                    </td>
                    <td>
                        <div class="text-sm"><?= e($emp['email']) ?></div>
                        <div class="text-xs text-muted"><?= e($emp['phone']) ?> <?php if ($emp['ext']): ?><span class="badge badge-gray">Ext. <?= e($emp['ext']) ?></span><?php endif; ?></div>
                    </td>
                    <td><span class="badge badge-indigo"><?= (int)$emp['client_count'] ?> Accounts</span></td>
                    <td><span class="badge <?= $emp['status']==='Active'?'badge-success':($emp['status']==='On Leave'?'badge-warning':'badge-gray') ?>"><?= e($emp['status']) ?></span></td>
                    <?php if ($is_admin): ?>
                    <td class="text-right" style="white-space:nowrap;">
                        <button type="button" class="btn btn-sm btn-light" onclick='openEmpForm(<?= json_encode($emp) ?>)'>✏️</button>
                        <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Delete this employee?');">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete_employee">
                            <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-light-danger">🗑️</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($is_admin): ?>
<div class="modal-backdrop" id="empModal">
    <div class="modal-box">
        <form method="POST" action="actions.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" id="empAction" value="add_employee">
            <input type="hidden" name="id" id="empId">
            <div class="modal-header">
                <h3 class="modal-title" id="empModalTitle">Add Employee</h3>
                <button type="button" class="modal-close" onclick="closeModal('empModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2">
                    <div class="form-group"><label class="form-label">Employee Code *</label><input type="text" name="emp_code" id="empCode" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="full_name" id="empName" class="form-control" required></div>
                </div>
                <div class="grid grid-2">
                    <div class="form-group"><label class="form-label">Designation *</label><input type="text" name="designation" id="empDesig" class="form-control" required></div>
                    <div class="form-group">
                        <label class="form-label">Department</label>
                        <select name="department" id="empDept" class="form-select">
                            <option value="Sales">Sales</option>
                            <option value="Account Management">Account Management</option>
                            <option value="Customer Support">Customer Support</option>
                            <option value="Operations">Operations</option>
                            <option value="Management">Management</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-3">
                    <div class="form-group"><label class="form-label">Work Email *</label><input type="email" name="email" id="empEmail" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Phone *</label><input type="text" name="phone" id="empPhone" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Ext.</label><input type="text" name="ext" id="empExt" class="form-control"></div>
                </div>
                <div class="grid grid-2">
                    <div class="form-group"><label class="form-label">Joined Date</label><input type="date" name="joined_date" id="empJoined" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="empStatus" class="form-select">
                            <option value="Active">Active</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('empModal')">Cancel</button>
                <button type="submit" class="btn btn-teal">Save Employee</button>
            </div>
        </form>
    </div>
</div>
<script>
function openEmpForm(e = null) {
    document.getElementById('empModalTitle').innerText = e ? 'Edit Employee' : 'Add Employee';
    document.getElementById('empAction').value = e ? 'edit_employee' : 'add_employee';
    document.getElementById('empId').value = e ? e.id : '';
    document.getElementById('empCode').value = e ? e.emp_code : '';
    document.getElementById('empName').value = e ? e.full_name : '';
    document.getElementById('empDesig').value = e ? e.designation : '';
    document.getElementById('empDept').value = e ? e.department : 'Sales';
    document.getElementById('empEmail').value = e ? e.email : '';
    document.getElementById('empPhone').value = e ? e.phone : '';
    document.getElementById('empExt').value = e ? (e.ext || '') : '';
    document.getElementById('empJoined').value = e ? (e.joined_date || '') : '<?= date('Y-m-d') ?>';
    document.getElementById('empStatus').value = e ? e.status : 'Active';
    openModal('empModal');
}
</script>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
