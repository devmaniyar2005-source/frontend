<?php
require_once 'config/db.php';
require_once 'config/auth.php';

if (isLoggedIn()) {
    logAudit($pdo, 'LOGOUT', 'Session', 'User signed out cleanly.');
}
destroySessionCleanly();
header("Location: login.php?msg=" . urlencode("You have been signed out safely.") . "&type=info");
exit;
