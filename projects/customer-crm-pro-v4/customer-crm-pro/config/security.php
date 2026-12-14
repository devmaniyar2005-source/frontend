<?php
// =========================================================================
// ClientFlow CRM Pro v4 - Security & Validation Core
// =========================================================================

define('SESSION_IDLE_TIMEOUT', 900); // 15 minutes
define('MAX_LOGIN_ATTEMPTS', 5);     // Lockout after 5 failed attempts
define('LOCKOUT_MINUTES', 15);       // 15-minute lockout window

// 1. HTTP Security Headers
if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

// 2. Hardened Session
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// 3. CSRF Protection
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(?string $token): bool {
    return !empty($_SESSION['csrf_token']) && !empty($token) && hash_equals($_SESSION['csrf_token'], $token);
}

// 4. Escaping Helper
function e($val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}

// 5. Client IP
function getClientIp(): string {
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

// 6. Strict Input Validators
function validatePasswordStrength(string $password): ?string {
    if (strlen($password) < 8) return 'Password must be at least 8 characters long.';
    if (!preg_match('/[A-Z]/', $password)) return 'Password must include at least one uppercase letter (A-Z).';
    if (!preg_match('/[a-z]/', $password)) return 'Password must include at least one lowercase letter (a-z).';
    if (!preg_match('/[0-9]/', $password)) return 'Password must include at least one number (0-9).';
    return null;
}

function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone(string $phone): bool {
    $digits = preg_replace('/[^0-9]/', '', $phone);
    return strlen($digits) >= 10 && strlen($digits) <= 15;
}

function cleanPhoneForWhatsApp(string $phone): string {
    $digits = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($digits) === 10) {
        return '91' . $digits; // Default India country code
    }
    return $digits;
}

function validateGst(string $gst): bool {
    $gst = strtoupper(trim($gst));
    if ($gst === '') return true; // Optional field
    return (bool)preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', $gst);
}

function validateEnum(string $val, array $allowed, string $default): string {
    return in_array($val, $allowed, true) ? $val : $default;
}

function validateUrl(string $url): bool {
    $url = trim($url);
    if ($url === '') return true;
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

// 7. Brute-Force Rate Limiting
function checkLoginRateLimit(PDO $pdo, string $identifier, string $ip): array {
    $cutoff = date('Y-m-d H:i:s', time() - (LOCKOUT_MINUTES * 60));
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE success = 0 AND attempted_at >= ? AND (ip_address = ? OR identifier = ?)"
    );
    $stmt->execute([$cutoff, $ip, strtolower($identifier)]);
    $failedCount = (int)$stmt->fetchColumn();
    return [
        'locked'    => $failedCount >= MAX_LOGIN_ATTEMPTS,
        'attempts'  => $failedCount,
        'remaining' => max(0, MAX_LOGIN_ATTEMPTS - $failedCount),
    ];
}

function recordLoginAttempt(PDO $pdo, string $identifier, string $ip, bool $success): void {
    $stmt = $pdo->prepare("INSERT INTO login_attempts (identifier, ip_address, success, attempted_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([strtolower($identifier), $ip, $success ? 1 : 0, date('Y-m-d H:i:s')]);
    if ($success) {
        $clear = $pdo->prepare("DELETE FROM login_attempts WHERE success = 0 AND (ip_address = ? OR identifier = ?)");
        $clear->execute([$ip, strtolower($identifier)]);
    }
}

// 8. Audit Logger
function logAudit(PDO $pdo, string $action, string $target = '', string $details = '', ?array $userOverride = null): void {
    try {
        $u = $userOverride ?? ($_SESSION['user'] ?? null);
        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs (user_id, user_name, user_role, action, target, details, ip_address, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $u['id'] ?? null,
            $u['full_name'] ?? ($u['username'] ?? 'Guest'),
            $u['role'] ?? 'System',
            $action,
            $target,
            $details,
            getClientIp(),
            date('Y-m-d H:i:s')
        ]);
    } catch (PDOException $e) {
        // Silent fail to avoid breaking UX
    }
}
?>
