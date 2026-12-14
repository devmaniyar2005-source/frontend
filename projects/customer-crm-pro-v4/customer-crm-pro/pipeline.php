<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Lead Pipeline';
$is_admin = isAdmin();
$empId = currentEmployeeId();

$stages = ['New', 'Contacted', 'Proposal', 'Won', 'Lost'];
$stageColors = [
    'New'       => '#6366f1',
    'Contacted' => '#0284c7',
    'Proposal'  => '#d97706',
    'Won'       => '#059669',
    'Lost'      => '#dc2626',
];

$sql = "SELECT c.*, e.full_name AS emp_name FROM customers c LEFT JOIN employees e ON c.assigned_employee_id = e.id";
$params = [];
if (!$is_admin) {
    $sql .= " WHERE c.assigned_employee_id = ?";
    $params[] = $empId;
}
$sql .= " ORDER BY c.deal_value DESC, c.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allLeads = $stmt->fetchAll();

$grouped = array_fill_keys($stages, []);
foreach ($allLeads as $lead) {
    $st = in_array($lead['pipeline_stage'], $stages, true) ? $lead['pipeline_stage'] : 'New';
    $grouped[$st][] = $lead;
}

require_once 'includes/header.php';
?>

<div class="flex justify-between items-center mb-3">
    <div class="text-sm text-muted">Move leads across stages from <strong>New → Contacted → Proposal → Won / Lost</strong>.</div>
    <a href="customers.php" class="btn btn-sm btn-primary">+ Add New Lead</a>
</div>

<div class="kanban-board">
    <?php foreach ($stages as $st):
        $items = $grouped[$st];
        $sumVal = array_sum(array_column($items, 'deal_value'));
    ?>
        <div class="kanban-col">
            <div class="kanban-col-head">
                <span style="color:<?= $stageColors[$st] ?>;">● <?= e($st) ?> (<?= count($items) ?>)</span>
                <span class="badge badge-gray">₹<?= number_format($sumVal, 0) ?></span>
            </div>

            <?php if (empty($items)): ?>
                <div class="text-xs text-muted text-center" style="padding:24px 6px;">No deals in <?= e($st) ?></div>
            <?php else: foreach ($items as $item):
                $wa = cleanPhoneForWhatsApp($item['phone']);
            ?>
                <div class="kanban-card" style="border-left-color: <?= $stageColors[$st] ?>;">
                    <div class="fw-bold text-sm"><?= e($item['company'] ?: $item['full_name']) ?></div>
                    <div class="text-xs text-muted"><?= e($item['full_name']) ?> · <?= e($item['city'] ?: 'India') ?></div>
                    <div class="fw-bold mt-1" style="color:#0f172a;">₹<?= number_format((float)$item['deal_value'], 0) ?></div>
                    <?php if ($item['emp_name']): ?>
                        <div class="text-xs text-muted mt-1">Owner: <?= e($item['emp_name']) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="actions.php" class="flex gap-1 mt-2">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="move_pipeline">
                        <input type="hidden" name="id" value="<?= $item['id'] ?>">
                        <select name="pipeline_stage" class="form-select" style="padding:4px 6px;font-size:12px;" onchange="this.form.submit()">
                            <?php foreach ($stages as $opt): ?>
                                <option value="<?= $opt ?>" <?= $opt === $st ? 'selected' : '' ?>>Move: <?= $opt ?></option>
                            <?php endforeach; ?>
                        </select>
                        <a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp" title="WhatsApp">WA</a>
                    </form>
                </div>
            <?php endforeach; endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
