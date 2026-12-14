<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Customers';
$is_admin = isAdmin();
$empId = currentEmployeeId();

// Search, Filter, Sort, Pagination
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$stage  = $_GET['stage'] ?? '';
$sortMap = [
    'company'     => 'c.company',
    'total_spent' => 'c.total_spent',
    'deal_value'  => 'c.deal_value',
    'status'      => 'c.status',
    'id'          => 'c.id'
];
$sort = isset($sortMap[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'id';
$dir  = strtoupper($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$where = ["1=1"];
$params = [];

// Employee Data Scoping: Employees only see their assigned customers
if (!$is_admin) {
    $where[] = "c.assigned_employee_id = ?";
    $params[] = $empId;
}
if ($search !== '') {
    $where[] = "(c.company LIKE ? OR c.full_name LIKE ? OR c.email LIKE ? OR c.phone LIKE ? OR c.city LIKE ? OR c.gst_number LIKE ?)";
    $like = "%$search%";
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if ($status !== '') {
    $where[] = "c.status = ?";
    $params[] = $status;
}
if ($stage !== '') {
    $where[] = "c.pipeline_stage = ?";
    $params[] = $stage;
}

$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c WHERE $whereSql");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$sql = "SELECT c.*, e.full_name AS emp_name, e.ext AS emp_ext,
        (SELECT COUNT(*) FROM key_persons kp WHERE kp.customer_id = c.id) AS kp_count
        FROM customers c
        LEFT JOIN employees e ON c.assigned_employee_id = e.id
        WHERE $whereSql
        ORDER BY {$sortMap[$sort]} $dir
        LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$allEmployees = $pdo->query("SELECT id, emp_code, full_name FROM employees ORDER BY full_name ASC")->fetchAll();
$templates = $pdo->query("SELECT * FROM message_templates ORDER BY id ASC")->fetchAll();

function sortLink($col, $label, $curSort, $curDir) {
    $nextDir = ($curSort === $col && $curDir === 'ASC') ? 'DESC' : 'ASC';
    $qs = array_merge($_GET, ['sort' => $col, 'dir' => $nextDir, 'page' => 1]);
    $arrow = $curSort === $col ? ($curDir === 'ASC' ? ' ▲' : ' ▼') : '';
    return '<a href="?' . e(http_build_query($qs)) . '">' . e($label) . $arrow . '</a>';
}

require_once 'includes/header.php';
?>

<!-- Action Bar -->
<div class="flex flex-wrap justify-between items-center gap-2 mb-3">
    <div class="text-sm text-muted">
        Showing <strong><?= count($customers) ?></strong> of <strong><?= $totalRows ?></strong> customer<?= $totalRows == 1 ? '' : 's' ?>
        <?= !$is_admin ? '(Scoped to your assigned accounts)' : '' ?>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="actions.php?action=sample_csv" class="btn btn-sm btn-outline">⬇ Sample Import CSV</a>
        <button type="button" class="btn btn-sm btn-teal" onclick="openModal('importModal')">📥 Bulk Excel/CSV Import</button>
        <a href="actions.php?action=export&entity=customers" class="btn btn-sm btn-outline">📤 Export CSV</a>
        <button type="button" class="btn btn-sm btn-primary" onclick="openCustomerForm()">+ Add Customer</button>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <form method="GET" class="grid grid-4" style="align-items:end;">
        <div>
            <label class="form-label">Search</label>
            <input type="text" name="search" class="form-control" placeholder="Company, name, phone, city, GST..." value="<?= e($search) ?>">
        </div>
        <div>
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach (['Active','VIP','Lead','Inactive'] as $st): ?>
                    <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= $st ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label">Pipeline Stage</label>
            <select name="stage" class="form-select">
                <option value="">All Stages</option>
                <?php foreach (['New','Contacted','Proposal','Won','Lost'] as $sg): ?>
                    <option value="<?= $sg ?>" <?= $stage === $sg ? 'selected' : '' ?>><?= $sg ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-dark" style="flex:1;">Apply Filters</button>
            <a href="customers.php" class="btn btn-outline">Reset</a>
        </div>
    </form>
</div>

<!-- Table -->
<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= sortLink('company', 'Company & Client', $sort, $dir) ?></th>
                    <th>Contact & Ext</th>
                    <th>Assigned To</th>
                    <th>Pipeline</th>
                    <th><?= sortLink('status', 'Status', $sort, $dir) ?></th>
                    <th><?= sortLink('total_spent', 'Spent / Deal', $sort, $dir) ?></th>
                    <th class="text-right">Quick Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr><td colspan="7" class="text-center text-muted" style="padding:40px;">No customers found matching your criteria.</td></tr>
                <?php else: foreach ($customers as $c):
                    $waNum = cleanPhoneForWhatsApp($c['phone']);
                ?>
                    <tr>
                        <td>
                            <div class="fw-bold"><?= e($c['company'] ?: $c['full_name']) ?></div>
                            <div class="text-xs text-muted"><?= e($c['full_name']) ?><?= $c['city'] ? ' · ' . e($c['city']) : '' ?></div>
                            <?php if ($c['gst_number']): ?><div class="text-xs text-muted">GST: <?= e($c['gst_number']) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <div class="text-sm"><?= e($c['email']) ?></div>
                            <div class="text-xs text-muted">
                                <?= e($c['phone']) ?>
                                <?php if ($c['ext']): ?><span class="badge badge-gray">Ext. <?= e($c['ext']) ?></span><?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="text-sm fw-semibold"><?= e($c['emp_name'] ?: 'Unassigned') ?></div>
                            <div class="text-xs text-muted"><?= $c['kp_count'] ?> key person(s)</div>
                        </td>
                        <td><span class="badge badge-indigo"><?= e($c['pipeline_stage']) ?></span></td>
                        <td>
                            <span class="badge <?= $c['status']==='VIP'?'badge-warning':($c['status']==='Active'?'badge-success':($c['status']==='Lead'?'badge-info':'badge-gray')) ?>">
                                <?= e($c['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="fw-bold">₹<?= number_format((float)$c['total_spent'], 0) ?></div>
                            <div class="text-xs text-muted">Deal: ₹<?= number_format((float)$c['deal_value'], 0) ?></div>
                        </td>
                        <td class="text-right" style="white-space:nowrap;">
                            <a href="https://wa.me/<?= e($waNum) ?>?text=<?= rawurlencode('Hello ' . $c['full_name'] . ', reaching out regarding ' . $c['company']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp" title="WhatsApp Chat">WA</a>
                            <button type="button" class="btn btn-sm btn-outline" onclick='openMessageModal(<?= json_encode($c) ?>)' title="Send Email/WA Template">✉️</button>
                            <button type="button" class="btn btn-sm btn-light" onclick='openCustomerForm(<?= json_encode($c) ?>)' title="Edit">✏️</button>
                            <?php if ($is_admin): ?>
                                <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Delete this customer and all linked records?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_customer">
                                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-light-danger" title="Delete">🗑️</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($p = 1; $p <= $totalPages; $p++):
            $pQs = array_merge($_GET, ['page' => $p]);
        ?>
            <a href="?<?= e(http_build_query($pQs)) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<!-- Add / Edit Customer Modal -->
<div class="modal-backdrop" id="customerModal">
    <div class="modal-box modal-lg">
        <form method="POST" action="actions.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" id="custAction" value="add_customer">
            <input type="hidden" name="id" id="custId">
            <div class="modal-header">
                <h3 class="modal-title" id="custModalTitle">Add Customer</h3>
                <button type="button" class="modal-close" onclick="closeModal('customerModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">Company Name *</label>
                        <input type="text" name="company" id="custCompany" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Primary Client Name *</label>
                        <input type="text" name="full_name" id="custName" class="form-control" required>
                    </div>
                </div>
                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="custEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone (10-15 digits) *</label>
                        <input type="text" name="phone" id="custPhone" class="form-control" placeholder="+91 98765 43210" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ext.</label>
                        <input type="text" name="ext" id="custExt" class="form-control" placeholder="e.g. 301">
                    </div>
                </div>
                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Industry</label>
                        <input type="text" name="industry" id="custIndustry" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" id="custCity" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">GSTIN (15-char Indian GST)</label>
                        <input type="text" name="gst_number" id="custGst" class="form-control" placeholder="24AABCT1234F1Z5" maxlength="15">
                    </div>
                </div>
                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Website</label>
                        <input type="url" name="website" id="custWebsite" class="form-control" placeholder="https://example.com">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Assigned Employee</label>
                        <select name="assigned_employee_id" id="custEmp" class="form-select">
                            <?php if ($is_admin): ?>
                                <option value="">-- Unassigned --</option>
                                <?php foreach ($allEmployees as $ae): ?>
                                    <option value="<?= $ae['id'] ?>"><?= e($ae['full_name']) ?> (<?= e($ae['emp_code']) ?>)</option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="<?= $empId ?>" selected>Assigned to Me</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="custStatus" class="form-select">
                            <option value="Active">Active</option>
                            <option value="VIP">VIP</option>
                            <option value="Lead">Lead</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Pipeline Stage</label>
                        <select name="pipeline_stage" id="custStage" class="form-select">
                            <option value="New">New</option>
                            <option value="Contacted">Contacted</option>
                            <option value="Proposal">Proposal</option>
                            <option value="Won">Won</option>
                            <option value="Lost">Lost</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estimated Deal Value (₹)</label>
                        <input type="number" step="0.01" min="0" name="deal_value" id="custDeal" class="form-control" value="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Spent (₹)</label>
                        <input type="number" step="0.01" min="0" name="total_spent" id="custSpent" class="form-control" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('customerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Customer</button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk CSV / Excel Import Modal -->
<div class="modal-backdrop" id="importModal">
    <div class="modal-box">
        <form method="POST" action="actions.php" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="import_customers_csv">
            <div class="modal-header">
                <h3 class="modal-title">📥 Bulk Excel / CSV Customer Import</h3>
                <button type="button" class="modal-close" onclick="closeModal('importModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p class="text-sm text-muted mb-2">
                    Upload a <strong>.csv</strong> file (Save As CSV from Excel). Required columns:
                    <code>full_name, email, phone, company, industry, city, gst_number, status, pipeline_stage, deal_value</code>.
                </p>
                <div class="form-group">
                    <label class="form-label">Choose CSV File *</label>
                    <input type="file" name="csv_file" accept=".csv" class="form-control" required>
                </div>
                <div class="text-xs text-muted">Invalid emails, invalid GSTINs, or duplicate emails will be safely skipped with a summary count.</div>
            </div>
            <div class="modal-footer">
                <a href="actions.php?action=sample_csv" class="btn btn-outline">Download Sample CSV</a>
                <button type="submit" class="btn btn-teal">Upload & Import</button>
            </div>
        </form>
    </div>
</div>

<!-- Email & WhatsApp Template Composer Modal -->
<div class="modal-backdrop" id="messageModal">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="modal-title">💬 Quick Message Composer</h3>
            <button type="button" class="modal-close" onclick="closeModal('messageModal')">&times;</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label">Recipient</label>
                <div id="msgRecipient" class="fw-bold text-sm"></div>
            </div>
            <div class="form-group">
                <label class="form-label">Choose Template</label>
                <select id="msgTemplateSelect" class="form-select" onchange="applyMsgTemplate()">
                    <option value="">-- Select a Template --</option>
                    <?php foreach ($templates as $t): ?>
                        <option value="<?= e(json_encode($t)) ?>"><?= e($t['name']) ?> (<?= e($t['channel']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Subject (for Email)</label>
                <input type="text" id="msgSubject" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Message Body</label>
                <textarea id="msgBody" class="form-control" rows="5"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="copyMsgText()">📋 Copy</button>
            <a id="msgEmailBtn" href="#" class="btn btn-primary">✉️ Open Email</a>
            <a id="msgWaBtn" href="#" target="_blank" rel="noopener" class="btn btn-whatsapp">💬 Open WhatsApp</a>
        </div>
    </div>
</div>

<script>
let activeCustomer = null;

function openCustomerForm(c = null) {
    document.getElementById('custModalTitle').innerText = c ? 'Edit Customer' : 'Add New Customer';
    document.getElementById('custAction').value = c ? 'edit_customer' : 'add_customer';
    document.getElementById('custId').value = c ? c.id : '';
    document.getElementById('custCompany').value = c ? (c.company || '') : '';
    document.getElementById('custName').value = c ? c.full_name : '';
    document.getElementById('custEmail').value = c ? c.email : '';
    document.getElementById('custPhone').value = c ? c.phone : '';
    document.getElementById('custExt').value = c ? (c.ext || '') : '';
    document.getElementById('custIndustry').value = c ? (c.industry || '') : '';
    document.getElementById('custCity').value = c ? (c.city || '') : '';
    document.getElementById('custGst').value = c ? (c.gst_number || '') : '';
    document.getElementById('custWebsite').value = c ? (c.website || '') : '';
    if (c && document.getElementById('custEmp')) {
        document.getElementById('custEmp').value = c.assigned_employee_id || '';
    }
    document.getElementById('custStatus').value = c ? c.status : 'Active';
    document.getElementById('custStage').value = c ? (c.pipeline_stage || 'New') : 'New';
    document.getElementById('custDeal').value = c ? (c.deal_value || 0) : 0;
    document.getElementById('custSpent').value = c ? (c.total_spent || 0) : 0;
    openModal('customerModal');
}

function openMessageModal(c) {
    activeCustomer = c;
    document.getElementById('msgRecipient').innerText = `${c.full_name} (${c.company || 'Client'}) — ${c.email} | ${c.phone}`;
    document.getElementById('msgTemplateSelect').value = '';
    document.getElementById('msgSubject').value = `Regarding ${c.company || 'your inquiry'}`;
    document.getElementById('msgBody').value = `Hello ${c.full_name},\n\n`;
    updateMsgLinks();
    openModal('messageModal');
}

function applyMsgTemplate() {
    const raw = document.getElementById('msgTemplateSelect').value;
    if (!raw || !activeCustomer) return;
    const t = JSON.parse(raw);
    const rep = s => (s || '').replaceAll('{{name}}', activeCustomer.full_name).replaceAll('{{company}}', activeCustomer.company || 'your company');
    document.getElementById('msgSubject').value = rep(t.subject);
    document.getElementById('msgBody').value = rep(t.body);
    updateMsgLinks();
}

function updateMsgLinks() {
    if (!activeCustomer) return;
    const subj = document.getElementById('msgSubject').value;
    const body = document.getElementById('msgBody').value;
    let digits = (activeCustomer.phone || '').replace(/[^0-9]/g, '');
    if (digits.length === 10) digits = '91' + digits;
    document.getElementById('msgWaBtn').href = `https://wa.me/${digits}?text=${encodeURIComponent(body)}`;
    document.getElementById('msgEmailBtn').href = `mailto:${encodeURIComponent(activeCustomer.email)}?subject=${encodeURIComponent(subj)}&body=${encodeURIComponent(body)}`;
}

document.getElementById('msgSubject')?.addEventListener('input', updateMsgLinks);
document.getElementById('msgBody')?.addEventListener('input', updateMsgLinks);
function copyMsgText() {
    navigator.clipboard.writeText(document.getElementById('msgBody').value);
    alert('Message copied to clipboard!');
}
</script>

<?php require_once 'includes/footer.php'; ?>
