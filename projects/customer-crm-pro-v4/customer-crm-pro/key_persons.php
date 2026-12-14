<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Company Key Persons';
$is_admin = isAdmin();
$empId = currentEmployeeId();
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = ["1=1"];
$params = [];
if (!$is_admin) {
    $where[] = "c.assigned_employee_id = ?";
    $params[] = $empId;
}
if ($search !== '') {
    $where[] = "(kp.full_name LIKE ? OR kp.designation LIKE ? OR kp.email LIKE ? OR kp.phone LIKE ? OR c.company LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$totalRows = (int)$pdo->prepare("SELECT COUNT(*) FROM key_persons kp LEFT JOIN customers c ON kp.customer_id = c.id WHERE $whereSql")->execute($params) ?: 0;
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM key_persons kp LEFT JOIN customers c ON kp.customer_id = c.id WHERE $whereSql");
$cStmt->execute($params);
$totalRows = (int)$cStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$stmt = $pdo->prepare("SELECT kp.*, c.company AS company_name FROM key_persons kp LEFT JOIN customers c ON kp.customer_id = c.id WHERE $whereSql ORDER BY kp.is_primary DESC, kp.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$keyPersons = $stmt->fetchAll();

if ($is_admin) {
    $customers = $pdo->query("SELECT id, company, full_name FROM customers ORDER BY company ASC")->fetchAll();
} else {
    $cs = $pdo->prepare("SELECT id, company, full_name FROM customers WHERE assigned_employee_id = ? ORDER BY company ASC");
    $cs->execute([$empId]);
    $customers = $cs->fetchAll();
}

require_once 'includes/header.php';
?>

<div class="flex flex-wrap justify-between items-center gap-2 mb-3">
    <form method="GET" class="flex gap-2" style="flex:1;max-width:420px;">
        <input type="text" name="search" class="form-control" placeholder="Search key person, designation, company..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-dark">Search</button>
    </form>
    <div class="flex gap-2">
        <a href="actions.php?action=export&entity=key_persons" class="btn btn-sm btn-outline">📤 Export CSV</a>
        <button type="button" class="btn btn-sm btn-primary" onclick="openKpForm()">+ Add Key Person</button>
    </div>
</div>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Key Person</th>
                    <th>Company</th>
                    <th>Designation & Dept</th>
                    <th>Contact & Ext</th>
                    <th>Notes</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($keyPersons)): ?>
                    <tr><td colspan="6" class="text-center text-muted" style="padding:36px;">No key persons found.</td></tr>
                <?php else: foreach ($keyPersons as $kp): $wa = cleanPhoneForWhatsApp($kp['phone']); ?>
                    <tr>
                        <td>
                            <div class="fw-bold"><?= e($kp['full_name']) ?> <?php if ($kp['is_primary']): ?><span class="badge badge-warning">Primary</span><?php endif; ?></div>
                        </td>
                        <td class="fw-semibold" style="color:#4338ca;"><?= e($kp['company_name'] ?: '—') ?></td>
                        <td>
                            <div class="text-sm fw-semibold"><?= e($kp['designation']) ?></div>
                            <div class="text-xs text-muted"><?= e($kp['department'] ?: 'General') ?></div>
                        </td>
                        <td>
                            <div class="text-sm"><?= e($kp['email']) ?></div>
                            <div class="text-xs text-muted"><?= e($kp['phone']) ?> <?php if ($kp['ext']): ?><span class="badge badge-gray">Ext. <?= e($kp['ext']) ?></span><?php endif; ?></div>
                        </td>
                        <td class="text-xs text-muted"><?= e($kp['notes'] ?: '—') ?></td>
                        <td class="text-right" style="white-space:nowrap;">
                            <a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp">WA</a>
                            <button type="button" class="btn btn-sm btn-light" onclick='openKpForm(<?= json_encode($kp) ?>)'>✏️</button>
                            <?php if ($is_admin): ?>
                                <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Delete this key person?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_key_person">
                                    <input type="hidden" name="id" value="<?= $kp['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-light-danger">🗑️</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a href="?<?= e(http_build_query(array_merge($_GET, ['page' => $p]))) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<div class="modal-backdrop" id="kpModal">
    <div class="modal-box">
        <form method="POST" action="actions.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" id="kpAction" value="add_key_person">
            <input type="hidden" name="id" id="kpId">
            <div class="modal-header">
                <h3 class="modal-title" id="kpModalTitle">Add Company Key Person</h3>
                <button type="button" class="modal-close" onclick="closeModal('kpModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">Company *</label>
                        <select name="customer_id" id="kpCustomer" class="form-select" required>
                            <option value="">-- Select Company --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= e($c['company'] ?: $c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" id="kpName" class="form-control" required>
                    </div>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">Designation *</label>
                        <input type="text" name="designation" id="kpDesignation" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Department</label>
                        <input type="text" name="department" id="kpDept" class="form-control">
                    </div>
                </div>
                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="kpEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone *</label>
                        <input type="text" name="phone" id="kpPhone" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ext.</label>
                        <input type="text" name="ext" id="kpExt" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" id="kpNotes" class="form-control" rows="2"></textarea>
                </div>
                <label class="flex items-center gap-1 text-sm fw-semibold">
                    <input type="checkbox" name="is_primary" id="kpPrimary" value="1"> Primary Decision Maker
                </label>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('kpModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Key Person</button>
            </div>
        </form>
    </div>
</div>

<script>
function openKpForm(kp = null) {
    document.getElementById('kpModalTitle').innerText = kp ? 'Edit Key Person' : 'Add Company Key Person';
    document.getElementById('kpAction').value = kp ? 'edit_key_person' : 'add_key_person';
    document.getElementById('kpId').value = kp ? kp.id : '';
    document.getElementById('kpCustomer').value = kp ? kp.customer_id : '';
    document.getElementById('kpName').value = kp ? kp.full_name : '';
    document.getElementById('kpDesignation').value = kp ? kp.designation : '';
    document.getElementById('kpDept').value = kp ? (kp.department || '') : '';
    document.getElementById('kpEmail').value = kp ? kp.email : '';
    document.getElementById('kpPhone').value = kp ? kp.phone : '';
    document.getElementById('kpExt').value = kp ? (kp.ext || '') : '';
    document.getElementById('kpNotes').value = kp ? (kp.notes || '') : '';
    document.getElementById('kpPrimary').checked = kp ? (kp.is_primary == 1) : false;
    openModal('kpModal');
}
</script>

<?php require_once 'includes/footer.php'; ?>
