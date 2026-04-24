<?php
// config/functions.php - COMPLETE VERSION
require_once 'db.php';
require_once 'csrf.php';
require_once 'session_config.php';

// ========== SECURITY FUNCTIONS ==========

// XSS Protection
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

// Password validation
function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters";
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter";
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter";
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number";
    }
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = "Password must contain at least one special character";
    }
    return $errors;
}

// ========== OTP FUNCTIONS ==========

// Generate OTP
function generateOTP() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

// Save OTP to database
function saveOTP($userId, $otp) {
    $conn = getDB();
    
    try {
        // Invalidate old OTPs
        $stmt = $conn->prepare("UPDATE otp_codes SET is_used = TRUE WHERE user_id = ? AND is_used = FALSE");
        $stmt->execute([$userId]);
        
        // Create new OTP
        $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
        $stmt = $conn->prepare("INSERT INTO otp_codes (user_id, otp_code, expires_at) VALUES (?, ?, ?)");
        return $stmt->execute([$userId, $otp, $expiresAt]);
    } catch (PDOException $e) {
        error_log("Save OTP error: " . $e->getMessage());
        return false;
    }
}

// Verify OTP
function verifyOTP($userId, $otp) {
    $conn = getDB();
    $now = date('Y-m-d H:i:s');
    
    try {
        $stmt = $conn->prepare("SELECT id, attempts_used FROM otp_codes 
                               WHERE user_id = ? AND otp_code = ? 
                               AND expires_at > ? AND is_used = FALSE");
        $stmt->execute([$userId, $otp, $now]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            if ($result['attempts_used'] >= 5) {
                return ['success' => false, 'message' => 'Maximum attempts exceeded. Request new OTP.'];
            }
            
            // Mark OTP as used
            $stmt = $conn->prepare("UPDATE otp_codes SET is_used = TRUE WHERE id = ?");
            $stmt->execute([$result['id']]);
            
            // Mark user as verified
            $stmt = $conn->prepare("UPDATE users SET is_verified = TRUE WHERE id = ?");
            $stmt->execute([$userId]);
            
            return ['success' => true, 'message' => 'Account verified successfully!'];
        }
        
        // Increment attempts
        $stmt = $conn->prepare("UPDATE otp_codes SET attempts_used = attempts_used + 1 
                               WHERE user_id = ? AND otp_code = ? AND is_used = FALSE");
        $stmt->execute([$userId, $otp]);
        
        return ['success' => false, 'message' => 'Invalid OTP. Please try again.'];
    } catch (PDOException $e) {
        error_log("Verify OTP error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Verification failed. Please try again.'];
    }
}

// ========== LOGIN SECURITY FUNCTIONS ==========

// Check login attempts for brute force protection
function checkBruteForce($ip, $username = null) {
    $conn = getDB();
    $window = date('Y-m-d H:i:s', strtotime('-15 minutes'));
    
    try {
        $query = "SELECT COUNT(*) FROM login_attempts 
                  WHERE (ip_address = ? OR username = ?) 
                  AND attempt_time > ? AND was_successful = FALSE";
        $stmt = $conn->prepare($query);
        $stmt->execute([$ip, $username, $window]);
        $attempts = $stmt->fetchColumn();
        
        return $attempts < 5;
    } catch (PDOException $e) {
        error_log("Check brute force error: " . $e->getMessage());
        return true; // Allow login if check fails
    }
}

// Log login attempt
function logLoginAttempt($username, $ip, $success) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("INSERT INTO login_attempts (username, ip_address, attempt_time, was_successful) 
                               VALUES (?, ?, NOW(), ?)");
        $stmt->execute([$username, $ip, $success ? 1 : 0]);
    } catch (PDOException $e) {
        error_log("Log login attempt error: " . $e->getMessage());
    }
}

// ========== ACTIVITY LOGGING ==========

// Log activity - FIXED VERSION
function logActivity($userId, $action, $details = null) {
    $conn = getDB();
    try {
        // Get username and role for better logging
        $username = null;
        $roleName = null;
        
        if ($userId) {
            $stmt = $conn->prepare("SELECT u.username, r.role_name 
                                   FROM users u 
                                   LEFT JOIN roles r ON u.role_id = r.id 
                                   WHERE u.id = ?");
            $stmt->execute([$userId]);
            $userData = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($userData) {
                $username = $userData['username'];
                $roleName = $userData['role_name'];
            }
        }
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, username, role_name, action, details, ip_address, created_at) 
                               VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$userId, $username, $roleName, $action, $details, $ip]);
        return true;
    } catch (PDOException $e) {
        error_log("Log activity error: " . $e->getMessage());
        return false;
    }
}

// Get recent activities
function getRecentActivities($limit = 20) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("
            SELECT * FROM activity_logs 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get activities error: " . $e->getMessage());
        return [];
    }
}

// ========== USER MANAGEMENT FUNCTIONS ==========

// Check if account is locked
function isAccountLocked($userId) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("SELECT account_locked, lock_until FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && $user['account_locked']) {
            if (strtotime($user['lock_until']) > time()) {
                return true;
            } else {
                // Unlock account
                $stmt = $conn->prepare("UPDATE users SET account_locked = FALSE, failed_attempts = 0 WHERE id = ?");
                $stmt->execute([$userId]);
                return false;
            }
        }
        return false;
    } catch (PDOException $e) {
        error_log("Check account locked error: " . $e->getMessage());
        return false;
    }
}

// Get user by ID
function getUserById($id) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get user error: " . $e->getMessage());
        return null;
    }
}

// Update last login
function updateLastLogin($userId) {
    $conn = getDB();
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $stmt = $conn->prepare("UPDATE users SET last_login = NOW(), last_login_ip = ? WHERE id = ?");
        $stmt->execute([$ip, $userId]);
        return true;
    } catch (PDOException $e) {
        error_log("Update last login error: " . $e->getMessage());
        return false;
    }
}

// Generate remember me token
function generateRememberToken($userId) {
    $conn = getDB();
    try {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $stmt = $conn->prepare("INSERT INTO user_sessions (user_id, session_token, expires_at, ip_address, user_agent) 
                               VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $token, $expires, $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', $_SERVER['HTTP_USER_AGENT'] ?? '']);
        
        setcookie('remember_token', $token, strtotime('+30 days'), '/', '', false, true);
        return true;
    } catch (PDOException $e) {
        error_log("Generate remember token error: " . $e->getMessage());
        return false;
    }
}

// Check remember me
function checkRememberMe() {
    if (isset($_COOKIE['remember_token'])) {
        $conn = getDB();
        try {
            $stmt = $conn->prepare("SELECT user_id FROM user_sessions 
                                   WHERE session_token = ? AND expires_at > NOW() AND is_active = TRUE");
            $stmt->execute([$_COOKIE['remember_token']]);
            $session = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($session) {
                $_SESSION['user_id'] = $session['user_id'];
                updateLastLogin($session['user_id']);
                return true;
            }
        } catch (PDOException $e) {
            error_log("Check remember me error: " . $e->getMessage());
        }
    }
    return false;
}

// ========== TOAST NOTIFICATIONS ==========

// Show toast notification
function showToast($message, $type = 'success') {
    $_SESSION['toast'] = ['message' => $message, 'type' => $type];
}

// Display toast
function displayToast() {
    if (isset($_SESSION['toast'])) {
        $toast = $_SESSION['toast'];
        $icon = $toast['type'] == 'success' ? 'fa-check-circle' : 
                ($toast['type'] == 'error' ? 'fa-exclamation-circle' : 'fa-info-circle');
        echo '<div class="toast-notification" data-type="' . $toast['type'] . '">
                <i class="fas ' . $icon . ' me-2"></i>
                ' . htmlspecialchars($toast['message']) . '
              </div>';
        unset($_SESSION['toast']);
    }
}

// ========== ROLE MANAGEMENT FUNCTIONS ==========

// Get user role
function getUserRole($userId) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("
            SELECT r.id, r.role_name, r.role_description 
            FROM users u 
            JOIN roles r ON u.role_id = r.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get user role error: " . $e->getMessage());
        return null;
    }
}

// Get user permissions
function getUserPermissions($userId) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("
            SELECT DISTINCT p.permission_name 
            FROM users u
            JOIN roles r ON u.role_id = r.id
            JOIN role_permissions rp ON r.id = rp.role_id
            JOIN permissions p ON rp.permission_id = p.id
            WHERE u.id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException $e) {
        error_log("Get user permissions error: " . $e->getMessage());
        return [];
    }
}

// Check if user has permission
function hasPermission($userId, $permission) {
    $permissions = getUserPermissions($userId);
    return in_array($permission, $permissions);
}

// Check permission for current session
function checkPermission($permission) {
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    return hasPermission($_SESSION['user_id'], $permission);
}

// Require permission (redirect if not allowed)
function requirePermission($permission) {
    if (!checkPermission($permission)) {
        showToast('You do not have permission to access this page.', 'error');
        header('Location: dashboard.php');
        exit();
    }
}

// Get role ID by name
function getRoleIdByName($roleName) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("SELECT id FROM roles WHERE role_name = ?");
        $stmt->execute([$roleName]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['id'] : null;
    } catch (PDOException $e) {
        error_log("Get role ID error: " . $e->getMessage());
        return null;
    }
}

// Get all roles
function getAllRoles() {
    $conn = getDB();
    try {
        $stmt = $conn->query("SELECT * FROM roles ORDER BY id");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get all roles error: " . $e->getMessage());
        return [];
    }
}

// Get all permissions
function getAllPermissions() {
    $conn = getDB();
    try {
        $stmt = $conn->query("SELECT * FROM permissions ORDER BY permission_name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get all permissions error: " . $e->getMessage());
        return [];
    }
}

// Update user role
function updateUserRole($userId, $roleId, $adminId) {
    $conn = getDB();
    
    // Check if admin has permission
    if (!hasPermission($adminId, 'assign_roles')) {
        return ['success' => false, 'message' => 'You do not have permission to assign roles'];
    }
    
    try {
        $stmt = $conn->prepare("UPDATE users SET role_id = ? WHERE id = ?");
        $stmt->execute([$roleId, $userId]);
        
        logActivity($adminId, 'role_assigned', "User ID $userId assigned to role ID $roleId");
        return ['success' => true, 'message' => 'Role updated successfully'];
    } catch (PDOException $e) {
        error_log("Update user role error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to update role'];
    }
}

// Get all users with roles
function getAllUsersWithRoles() {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("
            SELECT u.*, r.role_name, r.role_description,
                   (SELECT COUNT(*) FROM users WHERE created_by = u.id) as users_created
            FROM users u
            JOIN roles r ON u.role_id = r.id
            ORDER BY u.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get all users error: " . $e->getMessage());
        return [];
    }
}

// Delete user (soft delete)
function deleteUser($userId, $adminId) {
    $conn = getDB();
    
    // Check if admin has permission
    if (!hasPermission($adminId, 'delete_users')) {
        return ['success' => false, 'message' => 'You do not have permission to delete users'];
    }
    
    // Prevent deleting yourself
    if ($userId == $adminId) {
        return ['success' => false, 'message' => 'You cannot delete your own account'];
    }
    
    try {
        // Get user info before deletion
        $stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Soft delete - deactivate account
        $stmt = $conn->prepare("UPDATE users SET is_active = FALSE WHERE id = ?");
        $stmt->execute([$userId]);
        
        logActivity($adminId, 'user_deleted', "Deleted user: {$user['username']}");
        return ['success' => true, 'message' => 'User deleted successfully'];
    } catch (PDOException $e) {
        error_log("Delete user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to delete user'];
    }
}

// Activate user
function activateUser($userId, $adminId) {
    $conn = getDB();
    
    if (!hasPermission($adminId, 'edit_users')) {
        return ['success' => false, 'message' => 'You do not have permission to activate users'];
    }
    
    try {
        $stmt = $conn->prepare("UPDATE users SET is_active = TRUE WHERE id = ?");
        $stmt->execute([$userId]);
        
        logActivity($adminId, 'user_activated', "Activated user ID $userId");
        return ['success' => true, 'message' => 'User activated successfully'];
    } catch (PDOException $e) {
        error_log("Activate user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to activate user'];
    }
}

// Get role statistics
function getRoleStatistics() {
    $conn = getDB();
    try {
        $stmt = $conn->query("
            SELECT r.role_name, COUNT(u.id) as user_count
            FROM roles r
            LEFT JOIN users u ON r.id = u.role_id AND u.is_active = TRUE
            GROUP BY r.id
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get role statistics error: " . $e->getMessage());
        return [];
    }
}

// Create new user
function createUser($username, $email, $password, $fullName, $roleId, $createdBy) {
    $conn = getDB();
    
    if (!hasPermission($createdBy, 'edit_users')) {
        return ['success' => false, 'message' => 'You do not have permission to create users'];
    }
    
    try {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("
            INSERT INTO users (username, email, password_hash, full_name, role_id, created_by, is_verified, is_active)
            VALUES (?, ?, ?, ?, ?, ?, TRUE, TRUE)
        ");
        $stmt->execute([$username, $email, $passwordHash, $fullName, $roleId, $createdBy]);
        
        $userId = $conn->lastInsertId();
        logActivity($createdBy, 'user_created', "Created user: $username with role ID $roleId");
        
        return ['success' => true, 'message' => 'User created successfully', 'user_id' => $userId];
    } catch (PDOException $e) {
        error_log("Create user error: " . $e->getMessage());
        return ['success' => false, 'message' => 'Failed to create user: ' . $e->getMessage()];
    }
}

// ========== ADDITIONAL HELPER FUNCTIONS ==========

// Sanitize input
function sanitizeInput($input) {
    $input = trim($input);
    $input = stripslashes($input);
    $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    return $input;
}

// Generate CSRF token (if not already defined in csrf.php)
if (!function_exists('generateCSRFToken')) {
    function generateCSRFToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verifyCSRFToken')) {
    function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            throw new Exception('CSRF token validation failed');
        }
        return true;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field() {
        $token = generateCSRFToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
    }
}

// Get user activity logs
function getUserActivityLogs($userId, $limit = 20) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("
            SELECT * FROM activity_logs 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Get user activity logs error: " . $e->getMessage());
        return [];
    }
}

// Get system statistics
function getSystemStats() {
    $conn = getDB();
    try {
        $stats = [];
        
        // Total users
        $stmt = $conn->query("SELECT COUNT(*) FROM users");
        $stats['total_users'] = $stmt->fetchColumn();
        
        // Active users
        $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE is_active = TRUE");
        $stats['active_users'] = $stmt->fetchColumn();
        
        // Verified users
        $stmt = $conn->query("SELECT COUNT(*) FROM users WHERE is_verified = TRUE");
        $stats['verified_users'] = $stmt->fetchColumn();
        
        // Today's logins
        $stmt = $conn->query("SELECT COUNT(*) FROM activity_logs WHERE action = 'login' AND DATE(created_at) = CURDATE()");
        $stats['today_logins'] = $stmt->fetchColumn();
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Get system stats error: " . $e->getMessage());
        return [];
    }
}

// Format date for display
function formatDate($date, $format = 'M j, Y g:i A') {
    if (!$date) return 'Never';
    return date($format, strtotime($date));
}

// Generate user initials for avatar
function getUserInitials($username) {
    $words = explode(' ', $username);
    $initials = '';
    foreach ($words as $word) {
        if (strlen($word) > 0) {
            $initials .= strtoupper($word[0]);
        }
        if (strlen($initials) >= 2) break;
    }
    return $initials ?: 'U';
}

// Check if username exists
function usernameExists($username) {
    $conn = getDB();
    try {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Check username error: " . $e->getMessage());
        return false;
    }
}

// Check if email exists
function emailExists($email) {
    if (empty($email)) return false;
    $conn = getDB();
    try {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch() !== false;
    } catch (PDOException $e) {
        error_log("Check email error: " . $e->getMessage());
        return false;
    }
}
?>