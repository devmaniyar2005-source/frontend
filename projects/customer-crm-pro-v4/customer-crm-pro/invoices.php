<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Quotations & GST Invoices';
$is_admin = isAdmin();
$empId = currentEmployeeId();

$typeFilter = $_GET['doc_type'] ?? '';
$where = ["1=1"];
$params = [];
if (!$is_admin) {
    $where[] = "i.employee_id = ?";
    $params[] = $empId;
}
if ($typeFilter !== '') {
    $where[] = "i.doc_type = ?";
    $params[] = $typeFilter;
}
$sql = "SELECT i.*, c.company, c.full_name AS client_name, c.phone AS client_phone
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY i.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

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
    <div class="flex gap-2">
        <a href="invoices.php" class="btn btn-sm <?= $typeFilter===''?'btn-dark':'btn-outline' ?>">All</a>
        <a href="invoices.php?doc_type=Quotation" class="btn btn-sm <?= $typeFilter==='Quotation'?'btn-dark':'btn-outline' ?>">Quotations</a>
        <a href="invoices.php?doc_type=Invoice" class="btn btn-sm <?= $typeFilter==='Invoice'?'btn-dark':'btn-outline' ?>">GST Invoices</a>
    </div>
    <button type="button" class="btn btn-sm btn-primary" onclick="openModal('invoiceModal')">+ New Quotation / GST Invoice</button>
</div>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Doc # & Type</th>
                    <th>Customer / Company</th>
                    <th>Issue / Due Date</th>
                    <th>GST Breakdown</th>
                    <th>Grand Total</th>
                    <th>Status</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="7" class="text-center text-muted" style="padding:40px;">No quotations or invoices created yet.</td></tr>
                <?php else: foreach ($invoices as $inv): ?>
                    <tr>
                        <td>
                            <div class="fw-bold"><?= e($inv['doc_number']) ?></div>
                            <span class="badge <?= $inv['doc_type']==='Invoice'?'badge-indigo':'badge-info' ?>"><?= e($inv['doc_type']) ?></span>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($inv['company'] ?: $inv['client_name']) ?></div>
                            <div class="text-xs text-muted"><?= e($inv['client_name']) ?></div>
                        </td>
                        <td class="text-xs">
                            <div>Issued: <?= e($inv['issue_date']) ?></div>
                            <div class="text-muted">Due: <?= e($inv['due_date'] ?: '—') ?></div>
                        </td>
                        <td class="text-xs">
                            <div>Sub: ₹<?= number_format((float)$inv['subtotal'], 2) ?></div>
                            <div class="text-muted"><?= $inv['gst_type']==='IGST'?'IGST':'CGST+SGST' ?> (<?= e($inv['gst_rate']) ?>%): ₹<?= number_format((float)$inv['tax_amount'], 2) ?></div>
                        </td>
                        <td class="fw-bold">₹<?= number_format((float)$inv['grand_total'], 2) ?></td>
                        <td>
                            <span class="badge <?= $inv['status']==='Paid'?'badge-success':($inv['status']==='Sent'?'badge-info':'badge-warning') ?>">
                                <?= e($inv['status']) ?>
                            </span>
                        </td>
                        <td class="text-right" style="white-space:nowrap;">
                            <a href="print_document.php?id=<?= $inv['id'] ?>" target="_blank" class="btn btn-sm btn-primary">🖨️ Print / PDF</a>
                            <?php if ($inv['status'] !== 'Paid' && $inv['doc_type'] === 'Invoice'): ?>
                                <form method="POST" action="actions.php" style="display:inline;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="mark_invoice_paid">
                                    <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success" title="Mark Paid">✓ Paid</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($is_admin): ?>
                                <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Delete this document?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_invoice">
                                    <input type="hidden" name="id" value="<?= $inv['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-light-danger">🗑️</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create Quotation / GST Invoice Modal -->
<div class="modal-backdrop" id="invoiceModal">
    <div class="modal-box modal-lg">
        <form method="POST" action="actions.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_invoice">
            <div class="modal-header">
                <h3 class="modal-title">Create Quotation / GST Invoice</h3>
                <button type="button" class="modal-close" onclick="closeModal('invoiceModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="grid grid-3">
                    <div class="form-group">
                        <label class="form-label">Document Type *</label>
                        <select name="doc_type" class="form-select">
                            <option value="Invoice">GST Tax Invoice</option>
                            <option value="Quotation">Quotation / Estimate</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Customer / Company *</label>
                        <select name="customer_id" class="form-select" required>
                            <option value="">-- Select Customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= e($c['company'] ?: $c['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Unpaid">Unpaid</option>
                            <option value="Sent">Sent</option>
                            <option value="Paid">Paid</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-4">
                    <div class="form-group">
                        <label class="form-label">Issue Date *</label>
                        <input type="date" name="issue_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Due / Valid Until</label>
                        <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+15 days')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">GST Type</label>
                        <select name="gst_type" class="form-select">
                            <option value="CGST_SGST">Intra-State (CGST + SGST)</option>
                            <option value="IGST">Inter-State (IGST)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">GST Rate (%)</label>
                        <select name="gst_rate" class="form-select">
                            <option value="18">18%</option>
                            <option value="12">12%</option>
                            <option value="5">5%</option>
                            <option value="28">28%</option>
                            <option value="0">0% (Exempt)</option>
                        </select>
                    </div>
                </div>

                <label class="form-label mt-2">Line Items *</label>
                <div id="invoiceItemsWrap">
                    <div class="grid grid-4 mb-2" style="grid-template-columns: 3fr 1fr 1.5fr auto;">
                        <input type="text" name="item_desc[]" class="form-control" placeholder="Product / Service Description" required>
                        <input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control" value="1" placeholder="Qty" required>
                        <input type="number" step="0.01" min="0" name="item_price[]" class="form-control" placeholder="Unit Price (₹)" required>
                        <button type="button" class="btn btn-sm btn-light-danger" onclick="this.parentElement.remove()">×</button>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline mb-3" onclick="addInvoiceRow()">+ Add Line Item</button>

                <div class="form-group">
                    <label class="form-label">Notes / Payment Instructions</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Bank details, validity, delivery timeline..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('invoiceModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Generate Document</button>
            </div>
        </form>
    </div>
</div>

<script>
function addInvoiceRow() {
    const div = document.createElement('div');
    div.className = 'grid grid-4 mb-2';
    div.style.gridTemplateColumns = '3fr 1fr 1.5fr auto';
    div.innerHTML = `
        <input type="text" name="item_desc[]" class="form-control" placeholder="Product / Service Description" required>
        <input type="number" step="0.01" min="0.01" name="item_qty[]" class="form-control" value="1" required>
        <input type="number" step="0.01" min="0" name="item_price[]" class="form-control" placeholder="Unit Price (₹)" required>
        <button type="button" class="btn btn-sm btn-light-danger" onclick="this.parentElement.remove()">×</button>
    `;
    document.getElementById('invoiceItemsWrap').appendChild(div);
}
</script>

<?php require_once 'includes/footer.php'; ?>
