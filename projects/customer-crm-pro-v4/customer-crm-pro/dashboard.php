<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Dashboard & Analytics';
$is_admin = isAdmin();
$empId = currentEmployeeId();

// Scope helper for Employee vs Admin
$custScope = $is_admin ? "1=1" : "assigned_employee_id = " . $empId;
$invScope  = $is_admin ? "1=1" : "employee_id = " . $empId;
$intScope  = $is_admin ? "1=1" : "employee_id = " . $empId;

$totalCustomers = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE $custScope")->fetchColumn();
$totalLeads     = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE $custScope AND pipeline_stage IN ('New','Contacted','Proposal')")->fetchColumn();
$wonDeals       = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE $custScope AND pipeline_stage = 'Won'")->fetchColumn();
$lostDeals      = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE $custScope AND pipeline_stage = 'Lost'")->fetchColumn();
$pipelineValue  = (float)$pdo->query("SELECT COALESCE(SUM(deal_value),0) FROM customers WHERE $custScope AND pipeline_stage IN ('New','Contacted','Proposal')")->fetchColumn();
$paidRevenue    = (float)$pdo->query("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE $invScope AND doc_type = 'Invoice' AND status = 'Paid'")->fetchColumn();
$unpaidRevenue  = (float)$pdo->query("SELECT COALESCE(SUM(grand_total),0) FROM invoices WHERE $invScope AND doc_type = 'Invoice' AND status IN ('Unpaid','Sent','Overdue')")->fetchColumn();

$winRate = ($wonDeals + $lostDeals + $totalLeads) > 0 ? round(($wonDeals / ($wonDeals + $lostDeals + $totalLeads)) * 100, 1) : 0;

// Monthly Revenue (Last 6 Months) - works identically in MySQL and SQLite
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $months[$ym] = ['label' => date('M Y', strtotime("-$i months")), 'amount' => 0.0];
}
$revRows = $pdo->query("SELECT SUBSTR(issue_date, 1, 7) AS ym, SUM(grand_total) AS total FROM invoices WHERE $invScope AND doc_type = 'Invoice' AND status = 'Paid' GROUP BY ym")->fetchAll();
foreach ($revRows as $r) {
    if (isset($months[$r['ym']])) {
        $months[$r['ym']]['amount'] = (float)$r['total'];
    }
}
$maxRev = max(1, max(array_column($months, 'amount')));

// Today's & Overdue Follow-ups
$today = date('Y-m-d');
$stmtDue = $pdo->prepare(
    "SELECT i.*, c.company, c.full_name AS client_name, c.phone AS client_phone, c.email AS client_email
     FROM interactions i
     LEFT JOIN customers c ON i.customer_id = c.id
     WHERE ($intScope) AND i.status != 'Completed' AND i.follow_up_date != '' AND i.follow_up_date <= ?
     ORDER BY i.follow_up_date ASC LIMIT 8"
);
$stmtDue->execute([$today]);
$dueFollowups = $stmtDue->fetchAll();

// Pipeline Breakdown
$stages = ['New', 'Contacted', 'Proposal', 'Won', 'Lost'];
$stageStats = [];
foreach ($stages as $st) {
    $s = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(deal_value),0) AS val FROM customers WHERE $custScope AND pipeline_stage = ?");
    $s->execute([$st]);
    $stageStats[$st] = $s->fetch();
}

require_once 'includes/header.php';
?>

<!-- KPI Row -->
<div class="grid grid-4 mb-4">
    <div class="stat-card">
        <div>
            <div class="stat-label">Paid Invoice Revenue</div>
            <div class="stat-value">₹<?= number_format($paidRevenue, 0) ?></div>
            <div class="text-xs text-muted mt-1">Pending: ₹<?= number_format($unpaidRevenue, 0) ?></div>
        </div>
        <div class="stat-icon bg-green-soft">₹</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Leads vs Won</div>
            <div class="stat-value"><?= $wonDeals ?> <span class="text-sm text-muted">/ <?= $totalLeads ?> active</span></div>
            <div class="text-xs text-muted mt-1">Conversion Rate: <?= $winRate ?>%</div>
        </div>
        <div class="stat-icon bg-indigo-soft">🏆</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Active Pipeline Value</div>
            <div class="stat-value">₹<?= number_format($pipelineValue, 0) ?></div>
            <div class="text-xs text-muted mt-1"><?= $totalCustomers ?> total accounts</div>
        </div>
        <div class="stat-icon bg-amber-soft">📈</div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Today / Overdue Follow-ups</div>
            <div class="stat-value" style="color:<?= count($dueFollowups) > 0 ? '#dc2626' : '#059669' ?>;"><?= count($dueFollowups) ?></div>
            <div class="text-xs text-muted mt-1"><a href="followups.php">View all reminders →</a></div>
        </div>
        <div class="stat-icon bg-red-soft">🔔</div>
    </div>
</div>

<!-- Chart + Today's Follow-ups -->
<div class="grid grid-2 mb-4">
    <!-- Monthly Revenue Chart (100% Local Pure CSS) -->
    <div class="card">
        <div class="flex justify-between items-center mb-2">
            <div>
                <h3 style="margin:0;font-size:15px;">Monthly Paid Revenue (Last 6 Months)</h3>
                <div class="text-xs text-muted">Based on Paid GST Invoices</div>
            </div>
            <a href="invoices.php" class="btn btn-sm btn-outline">Manage Invoices</a>
        </div>
        <div class="chart-bars">
            <?php foreach ($months as $m):
                $pct = max(4, round(($m['amount'] / $maxRev) * 100));
            ?>
                <div class="chart-col">
                    <div class="chart-val"><?= $m['amount'] > 0 ? '₹' . number_format($m['amount']/1000, 1) . 'k' : '₹0' ?></div>
                    <div class="chart-bar" style="height: <?= $pct ?>%;" title="<?= e($m['label']) ?>: ₹<?= number_format($m['amount'], 2) ?>"></div>
                    <div class="chart-lbl"><?= e($m['label']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Today's & Overdue Follow-ups -->
    <div class="card">
        <div class="flex justify-between items-center mb-2">
            <div>
                <h3 style="margin:0;font-size:15px;">Today's & Overdue Follow-ups</h3>
                <div class="text-xs text-muted">Quick WhatsApp & Email reminders</div>
            </div>
            <a href="followups.php" class="btn btn-sm btn-primary">+ Log Follow-up</a>
        </div>
        <?php if (empty($dueFollowups)): ?>
            <div class="text-center text-muted" style="padding:40px 10px;">🎉 You're all caught up for today!</div>
        <?php else: ?>
            <div style="display:flex;flex-direction:column;gap:10px;">
                <?php foreach ($dueFollowups as $df):
                    $isOverdue = $df['follow_up_date'] < $today;
                    $waPhone = cleanPhoneForWhatsApp($df['client_phone'] ?? '');
                    $waText  = urlencode("Hello " . ($df['client_name'] ?? '') . ", following up regarding: " . $df['subject']);
                ?>
                    <div style="padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;">
                        <div>
                            <div class="fw-bold text-sm"><?= e($df['subject']) ?></div>
                            <div class="text-xs text-muted">
                                <?= e($df['company'] ?: $df['client_name']) ?> ·
                                <span class="badge <?= $isOverdue ? 'badge-danger' : 'badge-warning' ?>">
                                    <?= $isOverdue ? 'Overdue: ' : 'Today: ' ?><?= e($df['follow_up_date']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex gap-1">
                            <?php if ($waPhone): ?>
                                <a href="https://wa.me/<?= e($waPhone) ?>?text=<?= $waText ?>" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp" title="WhatsApp Reminder">WA</a>
                            <?php endif; ?>
                            <?php if (!empty($df['client_email'])): ?>
                                <a href="mailto:<?= e($df['client_email']) ?>?subject=<?= rawurlencode('Follow-up: ' . $df['subject']) ?>" class="btn btn-sm btn-outline" title="Email Reminder">Mail</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Pipeline Summary -->
<div class="card">
    <div class="flex justify-between items-center mb-2">
        <h3 style="margin:0;font-size:15px;">Lead Pipeline Summary</h3>
        <a href="pipeline.php" class="btn btn-sm btn-outline">Open Kanban Board →</a>
    </div>
    <div class="grid grid-5">
        <?php foreach ($stageStats as $stName => $stData): ?>
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;">
                <div class="text-xs fw-bold text-muted"><?= e($stName) ?></div>
                <div style="font-size:20px;font-weight:800;margin:4px 0;"><?= (int)$stData['cnt'] ?> <span class="text-xs text-muted">deals</span></div>
                <div class="text-xs fw-semibold" style="color:#4f46e5;">₹<?= number_format((float)$stData['val'], 0) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
