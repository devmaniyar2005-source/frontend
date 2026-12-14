<?php
require_once __DIR__ . '/security.php';

function isLoggedIn(): bool {
    return isset($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['user']['role'] ?? '') === 'Admin';
}

function currentEmployeeId(): int {
    return (int)($_SESSION['user']['employee_id'] ?? 0);
}

function destroySessionCleanly(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
}

function requireLogin(bool $allowPasswordChangePage = false): void {
    if (!isLoggedIn()) {
        header("Location: login.php?msg=" . urlencode("Please sign in to access ClientFlow CRM.") . "&type=warning");
        exit;
    }

    // 1. User-Agent Fingerprint Check
    $currentUa = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (isset($_SESSION['ua_fingerprint']) && !hash_equals($_SESSION['ua_fingerprint'], hash('sha256', $currentUa))) {
        destroySessionCleanly();
        header("Location: login.php?msg=" . urlencode("Session security check failed. Please sign in again.") . "&type=danger");
        exit;
    }

    // 2. Idle Timeout (15 mins)
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
        destroySessionCleanly();
        header("Location: login.php?msg=" . urlencode("Signed out due to 15 minutes of inactivity.") . "&type=warning");
        exit;
    }
    $_SESSION['last_activity'] = time();

    // 3. Mandatory First-Login Password Change
    if (!$allowPasswordChangePage && !empty($_SESSION['user']['must_change_password'])) {
        header("Location: change_password.php?forced=1");
        exit;
    }
}

function requireAdmin(string $redirect = 'dashboard.php'): void {
    requireLogin();
    if (!isAdmin()) {
        header("Location: $redirect?msg=" . urlencode("Access Denied: Admin privileges are required.") . "&type=danger");
        exit;
    }
}
?>
