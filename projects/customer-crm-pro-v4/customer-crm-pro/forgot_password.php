<?php
require_once 'config/db.php';
require_once 'config/auth.php';

$error = '';
$info  = '';
$devLink = '';
$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif (($_POST['step'] ?? '') === 'request') {
        $email = trim($_POST['email'] ?? '');
        if (!validateEmail($email)) {
            $error = 'Please enter a valid work email address.';
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ? AND status = 'Active' LIMIT 1");
            $stmt->execute([$email]);
            $u = $stmt->fetch();

            if ($u) {
                $newToken = bin2hex(random_bytes(32));
                $expires  = date('Y-m-d H:i:s', time() + 1800); // 30 mins
                $pdo->prepare("INSERT INTO password_resets (user_id, token, expires_at, used) VALUES (?, ?, ?, 0)")->execute([$u['id'], $newToken, $expires]);
                logAudit($pdo, 'PASSWORD_RESET_REQUEST', $email, 'Generated 30-minute password reset token.');

                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
                $dir    = rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
                $resetUrl = "$scheme://$host$dir/forgot_password.php?token=$newToken";

                // Attempt standard PHP mail (works on live hosting with SMTP; on local XAMPP show local link)
                @mail($email, "Password Reset - ClientFlow CRM", "Reset your password using this link (valid 30 minutes):\n$resetUrl");
                if (in_array(getClientIp(), ['127.0.0.1', '::1'], true)) {
                    $devLink = $resetUrl;
                }
            }
            $info = 'If that email is registered and active, a password reset link has been generated (valid for 30 minutes).';
        }
    } elseif (($_POST['step'] ?? '') === 'reset') {
        $newPwd  = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $strengthErr = validatePasswordStrength($newPwd);

        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at >= ? LIMIT 1");
        $stmt->execute([$token, date('Y-m-d H:i:s')]);
        $resetRow = $stmt->fetch();

        if (!$resetRow) {
            $error = 'This reset link is invalid or has expired.';
        } elseif ($strengthErr !== null) {
            $error = $strengthErr;
        } elseif ($newPwd !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?")
                ->execute([password_hash($newPwd, PASSWORD_DEFAULT), $resetRow['user_id']]);
            $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")->execute([$resetRow['id']]);
            logAudit($pdo, 'PASSWORD_RESET_COMPLETE', "User #" . $resetRow['user_id'], 'Password reset via secure token.');
            header("Location: login.php?msg=" . urlencode("Password has been reset. You can now sign in.") . "&type=success");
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
    <title>Reset Password | ClientFlow CRM Pro</title>
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="auth-bg">
    <div class="auth-card">
        <h3 style="margin-top:0;margin-bottom:6px;"><?= $token ? '🔑 Set New Password' : '📩 Forgot Password' ?></h3>

        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if ($info): ?><div class="alert alert-info"><?= e($info) ?></div><?php endif; ?>
        <?php if ($devLink): ?>
            <div class="alert alert-warning" style="display:block;">
                <strong>Localhost Dev Mode:</strong> No SMTP server is configured on XAMPP. Use your generated reset link:<br>
                <a href="<?= e($devLink) ?>" style="word-break:break-all;font-weight:700;"><?= e($devLink) ?></a>
            </div>
        <?php endif; ?>

        <?php if ($token): ?>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="step" value="reset">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="form-group">
                    <label class="form-label">New Password (8+ chars, A-Z, a-z, 0-9) *</label>
                    <input type="password" name="new_password" class="form-control" minlength="8" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-primary w-100" style="padding:10px;">Reset Password</button>
            </form>
        <?php else: ?>
            <p class="text-sm text-muted mb-3">Enter your registered work email to receive a 30-minute reset token.</p>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="step" value="request">
                <div class="form-group">
                    <label class="form-label">Work Email *</label>
                    <input type="email" name="email" class="form-control" placeholder="name@company.com" required>
                </div>
                <button type="submit" class="btn btn-primary w-100" style="padding:10px;">Send Reset Link</button>
            </form>
        <?php endif; ?>

        <div class="text-center mt-3"><a href="login.php" class="text-xs">← Back to Sign In</a></div>
    </div>
</body>
</html>
