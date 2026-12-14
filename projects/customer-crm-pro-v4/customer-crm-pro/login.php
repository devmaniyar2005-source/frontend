<?php
require_once 'config/db.php';
require_once 'config/auth.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

$settings = getAppSettings($pdo);
$error = '';
$success = $_GET['msg'] ?? '';
$msgType = $_GET['type'] ?? 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token mismatch. Please refresh and try again.';
        logAudit($pdo, 'CSRF_BLOCKED', 'Login', 'Invalid CSRF token on login form.');
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';
        $ip         = getClientIp();

        if ($identifier === '' || $password === '') {
            $error = 'Please enter both your email/username and password.';
        } else {
            $limit = checkLoginRateLimit($pdo, $identifier, $ip);
            if ($limit['locked']) {
                $error = 'Too many failed login attempts. Locked for ' . LOCKOUT_MINUTES . ' minutes.';
                logAudit($pdo, 'LOGIN_LOCKED', $identifier, 'Brute-force lockout triggered.');
            } else {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE (email = ? OR username = ?) LIMIT 1");
                $stmt->execute([$identifier, $identifier]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['status'] !== 'Active') {
                        $error = 'Your account is deactivated. Contact your Administrator.';
                        logAudit($pdo, 'LOGIN_BLOCKED', $identifier, 'Inactive user attempted login.', $user);
                    } else {
                        recordLoginAttempt($pdo, $identifier, $ip, true);
                        $pdo->prepare("UPDATE users SET last_login = ? WHERE id = ?")->execute([date('Y-m-d H:i:s'), $user['id']]);

                        session_regenerate_id(true);
                        $_SESSION['user'] = [
                            'id'                   => (int)$user['id'],
                            'username'             => $user['username'],
                            'email'                => $user['email'],
                            'full_name'            => $user['full_name'],
                            'role'                 => $user['role'],
                            'employee_id'          => $user['employee_id'] ? (int)$user['employee_id'] : null,
                            'must_change_password' => (int)$user['must_change_password'],
                        ];
                        $_SESSION['last_activity']  = time();
                        $_SESSION['ua_fingerprint'] = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
                        $_SESSION['csrf_token']     = bin2hex(random_bytes(32));

                        logAudit($pdo, 'LOGIN_SUCCESS', 'Session', 'Signed in successfully.');

                        if (!empty($user['must_change_password'])) {
                            header("Location: change_password.php?forced=1");
                            exit;
                        }
                        header("Location: dashboard.php?msg=" . urlencode("Welcome back, " . $user['full_name'] . "!") . "&type=success");
                        exit;
                    }
                } else {
                    recordLoginAttempt($pdo, $identifier, $ip, false);
                    $remaining = max(0, $limit['remaining'] - 1);
                    $error = 'Invalid credentials. ' . ($remaining > 0 ? "$remaining attempt(s) remaining." : 'Account locked for ' . LOCKOUT_MINUTES . ' minutes.');
                    logAudit($pdo, 'LOGIN_FAILED', $identifier, "Invalid credentials ($remaining attempts left).");
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | <?= e($settings['company_name']) ?></title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth-bg">
    <div class="auth-card">
        <div class="flex items-center gap-2 mb-3">
            <div class="brand-logo"><?= e(strtoupper(substr($settings['company_name'], 0, 2))) ?></div>
            <div>
                <div style="font-weight:800;font-size:18px;"><?= e($settings['company_name']) ?></div>
                <div class="text-xs text-muted">Authorized Staff & Admin Portal</div>
            </div>
        </div>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-<?= e($msgType) ?>"><?= e($success) ?></div><?php endif; ?>

        <form method="POST">
            <?= csrfField() ?>
            <div class="form-group">
                <label class="form-label">Work Email or Username</label>
                <input type="text" name="identifier" class="form-control" placeholder="name@company.com" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
            </div>
            <div class="flex justify-between items-center mb-3">
                <span class="text-xs text-muted">Protected by 5-attempt lockout</span>
                <a href="forgot_password.php" class="text-xs fw-semibold">Forgot Password?</a>
            </div>
            <button type="submit" class="btn btn-primary w-100" style="padding:10px;">Sign In Securely</button>
        </form>

        <div class="text-center text-xs text-muted mt-3" style="border-top:1px solid #e2e8f0;padding-top:12px;">
            Public registration is disabled. Contact your Administrator for an account.
        </div>
    </div>
</body>
</html>
