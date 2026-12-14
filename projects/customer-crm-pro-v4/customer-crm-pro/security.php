<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireAdmin();

$page_title = 'Security, Audit Logs & Backup';
$filter = $_GET['filter'] ?? '';
$where = "1=1";
$params = [];
if ($filter !== '') {
    $where = "action LIKE ?";
    $params[] = "%$filter%";
}
$stmt = $pdo->prepare("SELECT * FROM audit_logs WHERE $where ORDER BY id DESC LIMIT 150");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$failed24 = (int)$pdo->query("SELECT COUNT(*) FROM login_attempts WHERE success = 0")->fetchColumn();

require_once 'includes/header.php';
?>

<!-- Backup & Restore Card -->
<div class="grid grid-2 mb-4">
    <div class="card">
        <h3 style="margin-top:0;font-size:15px;">💾 Database Backup & Restore</h3>
        <p class="text-xs text-muted mb-3">Download a full portable JSON snapshot of all CRM tables (Customers, Employees, Key Persons, Invoices, Follow-ups, Settings) or restore from a previous backup.</p>
        <div class="flex flex-wrap gap-2 mb-3">
            <a href="actions.php?action=download_backup" class="btn btn-sm btn-primary">⬇ Download Full Backup (.json)</a>
            <a href="actions.php?action=export&entity=audit_logs" class="btn btn-sm btn-outline">📤 Export Audit CSV</a>
        </div>
        <form method="POST" action="actions.php" enctype="multipart/form-data" class="flex gap-2 items-center" onsubmit="return confirm('Restore will replace existing business records with the backup file. Continue?');">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="restore_backup">
            <input type="file" name="backup_file" accept=".json" class="form-control" required>
            <button type="submit" class="btn btn-sm btn-danger">Restore</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top:0;font-size:15px;">🛡️ Active Security Controls</h3>
        <div class="flex flex-wrap gap-1 mb-3">
            <span class="badge badge-success">✓ CSRF Tokens</span>
            <span class="badge badge-success">✓ Forced 1st-Login Password Change</span>
            <span class="badge badge-success">✓ Public Sign-Up Disabled</span>
            <span class="badge badge-success">✓ Strict Email/Phone/GST Validation</span>
            <span class="badge badge-success">✓ 5-Try Lockout</span>
            <span class="badge badge-success">✓ 15-Min Idle Timeout</span>
            <span class="badge badge-success">✓ Local CSS (Zero CDN)</span>
            <span class="badge badge-success">✓ .htaccess DB Shield</span>
        </div>
        <div class="flex justify-between items-center">
            <span class="text-xs text-muted">Active Failed Attempts Tracked: <strong><?= $failed24 ?></strong></span>
            <div class="flex gap-2">
                <form method="POST" action="actions.php" style="display:inline;">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="clear_lockouts">
                    <button type="submit" class="btn btn-sm btn-outline">🔓 Reset Lockouts</button>
                </form>
                <form method="POST" action="actions.php" style="display:inline;" onsubmit="return confirm('Clear audit history?');">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="clear_audit_logs">
                    <button type="submit" class="btn btn-sm btn-light-danger">Clear Logs</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Audit Log Table -->
<div class="card card-flush">
    <div style="padding:14px 16px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;">
        <div class="fw-bold">Security & Activity Audit Trail</div>
        <form method="GET" class="flex gap-2">
            <select name="filter" class="form-select" style="width:auto;" onchange="this.form.submit()">
                <option value="">All Events</option>
                <option value="LOGIN" <?= $filter==='LOGIN'?'selected':'' ?>>Login / Auth</option>
                <option value="DELETE" <?= $filter==='DELETE'?'selected':'' ?>>Deletions</option>
                <option value="BACKUP" <?= $filter==='BACKUP'?'selected':'' ?>>Backup / Restore</option>
                <option value="IMPORT" <?= $filter==='IMPORT'?'selected':'' ?>>Imports / Exports</option>
                <option value="PASSWORD" <?= $filter==='PASSWORD'?'selected':'' ?>>Password Events</option>
            </select>
        </form>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User & Role</th>
                    <th>Action</th>
                    <th>Target</th>
                    <th>Details</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="text-xs text-muted" style="white-space:nowrap;"><?= e($l['created_at']) ?></td>
                    <td><div class="fw-semibold text-sm"><?= e($l['user_name']) ?></div><div class="text-xs text-muted"><?= e($l['user_role']) ?></div></td>
                    <td><span class="badge <?= (str_contains($l['action'],'DELETE')||str_contains($l['action'],'FAIL')||str_contains($l['action'],'LOCK'))?'badge-danger':'badge-indigo' ?>"><?= e($l['action']) ?></span></td>
                    <td class="text-sm fw-semibold"><?= e($l['target']) ?></td>
                    <td class="text-xs text-muted"><?= e($l['details']) ?></td>
                    <td class="text-xs text-muted"><?= e($l['ip_address']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
