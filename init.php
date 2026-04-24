<?php
// init.php - Include this at the TOP of EVERY page
// Set Philippine Timezone first
date_default_timezone_set('Asia/Manila');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Required configuration files
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/session_config.php';
require_once __DIR__ . '/config/csrf.php';
require_once __DIR__ . '/config/functions.php';

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to require login
function requireLogin() {
    if (!isLoggedIn()) {
        if (!checkRememberMe()) {
            showToast('Please login to continue', 'warning');
            header('Location: login.php');
            exit();
        }
    }
}

// Function to require specific role
function requireRole($role) {
    requireLogin();
    $userRole = getUserRole($_SESSION['user_id']);
    if (!$userRole || $userRole['role_name'] !== $role) {
        showToast('Access denied. Insufficient permissions.', 'error');
        header('Location: dashboard.php');
        exit();
    }
}

// Function to get current Philippine Time
function nowPH() {
    return date('Y-m-d H:i:s');
}

// Function to display Philippine Time
function displayPHTime($timestamp = null) {
    if ($timestamp) {
        return date('F j, Y g:i A', strtotime($timestamp));
    }
    return date('F j, Y g:i A');
}
?>