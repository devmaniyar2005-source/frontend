<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Follow-up Reminders';
$is_admin = isAdmin();
$empId = currentEmployeeId();
$status = $_GET['status'] ?? '';

$where = ["1=1"];
$params = [];
if (!$is_admin) {
    $where[] = "i.employee_id = ?";
    $params[] = $empId;
}
if ($status !== '') {
    $where[] = "i.status = ?";
    $params[] = $status;
}

$sql = "SELECT i.*, c.company, c.full_name AS client_name, c.phone AS client_phone, c.email AS client_email, e.full_name AS emp_name
        FROM interactions i
        LEFT JOIN customers c ON i.customer_id = c.id
        LEFT JOIN employees e ON i.employee_id = e.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY CASE WHEN i.status = 'Completed' THEN 1 ELSE 0 END, i.follow_up_date ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

if ($is_admin) {
    $customers = $pdo->query("SELECT id, company, full_name FROM customers ORDER BY company ASC")->fetchAll();
} else {
    $cs = $pdo->prepare("SELECT id, company, full_name FROM customers WHERE assigned_employee_id = ? ORDER BY company ASC");
    $cs->execute([$empId]);
    $customers = $cs->fetchAll();
}
$allEmployees = $pdo->query("SELECT id, full_name FROM employees ORDER BY full_name ASC")->fetchAll();
$today = date('Y-m-d');

require_once 'includes/header.php';
?>

<div class="flex flex-wrap justify-between items-center gap-2 mb-3">
    <div class="flex gap-2">
        <a href="followups.php" class="btn btn-sm <?= $status===''?'btn-dark':'btn-outline' ?>">All</a>
        <a href="followups.php?status=Scheduled" class="btn btn-sm <?= $status==='Scheduled'?'btn-dark':'btn-outline' ?>">Scheduled</a>
        <a href="followups.php?status=Pending" class="btn btn-sm <?= $status==='Pending'?'btn-dark':'btn-outline' ?>">Pending</a>
        <a href="followups.php?status=Completed" class="btn btn-sm <?= $status==='Completed'?'btn-dark':'btn-outline' ?>">Completed</a>
    </div>
    <button type="button" class="btn btn-sm btn-primary" onclick="openModal('followupModal')">+ Schedule Follow-up</button>
</div>

<div class="card card-flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Type & Subject</th>
                    <th>Company / Client</th>
                    <th>Owner</th>
                    <th>Follow-up Date</th>
                    <th>Status</th>
                    <th class="text-right">Send Reminder / Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted" style="padding:36px;">No follow-ups found.</td></tr>
                <?php else: foreach ($items as $it):
                    $isOverdue = ($it['status'] !== 'Completed' && $it['follow_up_date'] && $it['follow_up_date'] < $today);
                    $isToday   = ($it['status'] !== 'Completed' && $it['follow_up_date'] === $today);
                    $wa = cleanPhoneForWhatsApp($it['client_phone'] ?? '');
                    $remMsg = "Hello " . ($it['client_name'] ?? '') . ", this is a quick reminder regarding our " . strtolower($it['interaction_type']) . ": " . $it['subject'] . ".";
                ?>
                    <tr>
                        <td>
                            <span class="badge badge-gray"><?= e($it['interaction_type']) ?></span>
                            <span class="fw-bold"><?= e($it['subject']) ?></span>
                            <?php if ($it['notes']): ?><div class="text-xs text-muted mt-1"><?= e($it['notes']) ?></div><?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e($it['company'] ?: $it['client_name']) ?></div>
                            <div class="text-xs text-muted"><?= e($it['client_name']) ?></div>
                        </td>
                        <td class="text-sm"><?= e($it['emp_name'] ?: 'Unassigned') ?></td>
                        <td>
                            <span class="badge <?= $isOverdue?'badge-danger':($isToday?'badge-warning':'badge-gray') ?>">
                                <?= $isOverdue ? 'Overdue: ' : ($isToday ? 'Today: ' : '') ?><?= e($it['follow_up_date'] ?: '—') ?>
                            </span>
                        </td>
                        <td><span class="badge <?= $it['status']==='Completed'?'badge-success':($it['status']==='Pending'?'badge-warning':'badge-info') ?>"><?= e($it['status']) ?></span></td>
                        <td class="text-right" style="white-space:nowrap;">
                            <?php if ($wa): ?>
                                <a href="https://wa.me/<?= e($wa) ?>?text=<?= rawurlencode($remMsg) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp" title="Send WhatsApp Reminder">WA</a>
                            <?php endif; ?>
                            <?php if (!empty($it['client_email'])): ?>
                                <a href="mailto:<?= e($it['client_email']) ?>?subject=<?= rawurlencode('Reminder: ' . $it['subject']) ?>&body=<?= rawurlencode($remMsg) ?>" class="btn btn-sm btn-outline" title="Send Email Reminder">✉️</a>
                            <?php endif; ?>
                            <?php if ($it['status'] !== 'Completed'): ?>
                                <form method="POST" action="actions.php" style="display:inline;">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="complete_interaction">
                                    <input type="hidden" name="id" value="<?= $it['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success" title="Mark Completed">✓</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($is_admin): ?>
                                <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Delete this follow-up?');">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete_interaction">
                                    <input type="hidden" name="id" value="<?= $it['id'] ?>">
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

<div class="modal-backdrop" id="followupModal">
    <div class="modal-box">
        <form method="POST" action="actions.php">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add_interaction">
            <div class="modal-header">
                <h3 class="modal-title">Schedule Follow-up Reminder</h3>
                <button type="button" class="modal-close" onclick="closeModal('followupModal')">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Company / Customer *</label>
                    <select name="customer_id" class="form-select" required>
                        <option value="">-- Select Company --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['company'] ?: $c['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label">Assigned Employee</label>
                        <select name="employee_id" class="form-select">
                            <?php if ($is_admin): ?>
                                <?php foreach ($allEmployees as $ae): ?>
                                    <option value="<?= $ae['id'] ?>"><?= e($ae['full_name']) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="<?= $empId ?>" selected>Assigned to Me</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Interaction Type</label>
                        <select name="interaction_type" class="form-select">
                            <option value="Call">Call</option>
                            <option value="Meeting">Meeting</option>
                            <option value="WhatsApp">WhatsApp</option>
                            <option value="Email">Email</option>
                            <option value="Demo">Demo</option>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label class="form-label">Subject *</label><input type="text" name="subject" class="form-control" required></div>
                <div class="form-group"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                <div class="grid grid-2">
                    <div class="form-group"><label class="form-label">Follow-up Date *</label><input type="date" name="follow_up_date" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Scheduled">Scheduled</option>
                            <option value="Pending">Pending</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('followupModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Reminder</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
