<?php
$user = currentUser();
$is_admin = isAdmin();
$settings = getAppSettings($pdo);
$current_page = basename($_SERVER['PHP_SELF']);

// Count today & overdue follow-ups for sidebar badge
$today = date('Y-m-d');
if ($is_admin) {
    $dueStmt = $pdo->prepare("SELECT COUNT(*) FROM interactions WHERE status != 'Completed' AND follow_up_date != '' AND follow_up_date <= ?");
    $dueStmt->execute([$today]);
} else {
    $dueStmt = $pdo->prepare("SELECT COUNT(*) FROM interactions WHERE status != 'Completed' AND follow_up_date != '' AND follow_up_date <= ? AND employee_id = ?");
    $dueStmt->execute([$today, currentEmployeeId()]);
}
$dueCount = (int)$dueStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? 'Dashboard') ?> | <?= e($settings['company_name']) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div class="app-shell">
    <!-- Sidebar -->
    <aside class="sidebar" id="appSidebar">
        <div class="sidebar-brand">
            <div class="brand-logo"><?= e(strtoupper(substr($settings['company_name'], 0, 2))) ?></div>
            <div>
                <div class="brand-title"><?= e($settings['company_name']) ?></div>
                <div class="brand-sub">CRM Pro v4 · <?= $is_admin ? 'Admin' : 'Employee' ?></div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-label">Workspace</div>
            <a href="dashboard.php" class="nav-item <?= $current_page === 'dashboard.php' ? 'active' : '' ?>"><span class="nav-left">📊 Dashboard</span></a>
            <a href="customers.php" class="nav-item <?= $current_page === 'customers.php' ? 'active' : '' ?>"><span class="nav-left">🏢 Customers</span></a>
            <a href="pipeline.php" class="nav-item <?= $current_page === 'pipeline.php' ? 'active' : '' ?>"><span class="nav-left">📈 Lead Pipeline</span></a>
            <a href="invoices.php" class="nav-item <?= $current_page === 'invoices.php' ? 'active' : '' ?>"><span class="nav-left">🧾 Quotes & GST Invoices</span></a>
            <a href="followups.php" class="nav-item <?= $current_page === 'followups.php' ? 'active' : '' ?>">
                <span class="nav-left">🔔 Follow-ups</span>
                <?php if ($dueCount > 0): ?><span class="badge badge-danger"><?= $dueCount ?></span><?php endif; ?>
            </a>
            <a href="key_persons.php" class="nav-item <?= $current_page === 'key_persons.php' ? 'active' : '' ?>"><span class="nav-left">👔 Key Persons</span></a>
            <a href="templates.php" class="nav-item <?= $current_page === 'templates.php' ? 'active' : '' ?>"><span class="nav-left">💬 Templates</span></a>

            <div class="nav-section-label">Organization</div>
            <a href="employees.php" class="nav-item <?= $current_page === 'employees.php' ? 'active' : '' ?>"><span class="nav-left">👥 Employees</span></a>
            <?php if ($is_admin): ?>
                <a href="users.php" class="nav-item <?= $current_page === 'users.php' ? 'active' : '' ?>"><span class="nav-left">🛡️ Users & Roles</span></a>
                <a href="security.php" class="nav-item <?= $current_page === 'security.php' ? 'active' : '' ?>"><span class="nav-left">🔒 Security & Backup</span></a>
                <a href="settings.php" class="nav-item <?= $current_page === 'settings.php' ? 'active' : '' ?>"><span class="nav-left">⚙️ Company Settings</span></a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <div style="color:#fff;font-weight:700;"><?= e($user['full_name']) ?></div>
            <div style="color:#94a3b8;font-size:11px;margin-bottom:8px;"><?= e($user['email']) ?></div>
            <div class="flex gap-1">
                <a href="change_password.php" class="btn btn-sm btn-outline" style="flex:1;background:#1e293b;color:#e2e8f0;border-color:#334155;">Password</a>
                <a href="logout.php" class="btn btn-sm btn-danger" style="flex:1;">Sign Out</a>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="main-area">
        <header class="topbar">
            <div class="flex items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline mobile-toggle" onclick="toggleSidebar()">☰ Menu</button>
                <h2 style="margin:0;font-size:18px;font-weight:800;"><?= e($page_title ?? 'Dashboard') ?></h2>
            </div>
            <div class="flex items-center gap-2">
                <span class="badge <?= $is_admin ? 'badge-indigo' : 'badge-success' ?>">
                    <?= $is_admin ? '🛡️ Admin Access' : '👤 Employee (Assigned Scope)' ?>
                </span>
            </div>
        </header>

        <main class="page-content">
            <?php if (isset($_GET['msg'])): ?>
                <div class="alert alert-<?= e($_GET['type'] ?? 'info') ?>">
                    <span><?= e($_GET['msg']) ?></span>
                    <button type="button" class="modal-close" onclick="this.parentElement.remove()">&times;</button>
                </div>
            <?php endif; ?>
