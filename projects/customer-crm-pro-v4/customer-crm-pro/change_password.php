<?php
require_once 'config/db.php';
require_once 'config/auth.php';

requireLogin(true); // Allow access even if must_change_password = 1

$user = currentUser();
$forced = !empty($user['must_change_password']);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$user['id']]);
        $row = $stmt->fetch();

        $strengthErr = validatePasswordStrength($new);
        if (!$row || !password_verify($current, $row['password_hash'])) {
            $error = 'Current password is incorrect.';
        } elseif ($strengthErr !== null) {
            $error = $strengthErr;
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif (password_verify($new, $row['password_hash'])) {
            $error = 'New password must be different from your current password.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?")->execute([$hash, $user['id']]);
            $_SESSION['user']['must_change_password'] = 0;
            logAudit($pdo, 'PASSWORD_CHANGED', $user['username'], $forced ? 'Completed mandatory first-login password change.' : 'Updated account password.');
            header("Location: dashboard.php?msg=" . urlencode("Password updated successfully!") . "&type=success");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | ClientFlow CRM Pro</title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth-bg">
    <div class="auth-card">
        <h3 style="margin-top:0;margin-bottom:6px;"><?= $forced ? '🔒 First-Login Password Update Required' : '🔑 Change Password' ?></h3>
        <p class="text-sm text-muted mb-3">
            <?= $forced ? 'For security, you must replace your temporary password before accessing the CRM.' : 'Use at least 8 characters including uppercase, lowercase, and a number.' ?>
        </p>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>
            <div class="form-group">
                <label class="form-label">Current Password *</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">New Password (8+ chars, A-Z, a-z, 0-9) *</label>
                <input type="password" name="new_password" class="form-control" minlength="8" required>
            </div>
            <div class="form-group">
                <label class="form-label">Confirm New Password *</label>
                <input type="password" name="confirm_password" class="form-control" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary w-100" style="padding:10px;">Save New Password</button>
            <div class="text-center mt-2">
                <?php if (!$forced): ?>
                    <a href="dashboard.php" class="text-xs">← Back to Dashboard</a>
                <?php else: ?>
                    <a href="logout.php" class="text-xs text-muted">Sign Out</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</body>
</html>
