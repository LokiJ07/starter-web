<?php
// logout.php
session_start();
require_once 'config/functions.php';

if (isset($_SESSION['user_id'])) {
    logActivity($_SESSION['user_id'], 'logout', 'User logged out');
}

// Clear remember me cookie
if (isset($_COOKIE['remember_token'])) {
    $conn = getDB();
    $stmt = $conn->prepare("UPDATE user_sessions SET is_active = FALSE WHERE session_token = ?");
    $stmt->execute([$_COOKIE['remember_token']]);
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy session
session_destroy();
$_SESSION = array();

showToast('You have been logged out successfully', 'info');
header('Location: index.php');
exit();
?>