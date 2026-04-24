<?php
// dashboard.php (updated with role-based content)
session_start();
require_once 'config/functions.php';

if (!isset($_SESSION['user_id'])) {
    if (!checkRememberMe()) {
        header('Location: login.php');
        exit();
    }
}

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$userRole = getUserRole($userId);
$permissions = getUserPermissions($userId);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit();
}

// Check if user is active
if (!$user['is_active']) {
    session_destroy();
    showToast('Your account has been deactivated. Please contact administrator.', 'error');
    header('Location: login.php');
    exit();
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');
        
        if (!hasPermission($userId, 'edit_profile')) {
            throw new Exception('You do not have permission to edit profile');
        }
        
        $fullName = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        
        $conn = getDB();
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
        $stmt->execute([$fullName, $email, $userId]);
        
        logActivity($userId, 'profile_update', 'Profile updated successfully');
        showToast('Profile updated successfully!', 'success');
        header('Location: dashboard.php');
        exit();
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');
        
        if (!hasPermission($userId, 'edit_profile')) {
            throw new Exception('You do not have permission to change password');
        }
        
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new Exception('Current password is incorrect');
        }
        
        $passwordErrors = validatePassword($newPassword);
        if (!empty($passwordErrors)) {
            throw new Exception(implode('<br>', $passwordErrors));
        }
        
        if ($newPassword !== $confirmPassword) {
            throw new Exception('New passwords do not match');
        }
        
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $conn = getDB();
        $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$newHash, $userId]);
        
        logActivity($userId, 'password_change', 'Password changed successfully');
        showToast('Password changed successfully!', 'success');
        header('Location: dashboard.php');
        exit();
    } catch (Exception $e) {
        $passwordError = $e->getMessage();
    }
}

// Get activity logs (limited based on role)
$conn = getDB();
if (hasPermission($userId, 'view_reports')) {
    $stmt = $conn->prepare("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 20");
    $stmt->execute();
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->prepare("SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$userId]);
    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get system stats for admin/manager
$systemStats = [];
if (hasPermission($userId, 'view_reports')) {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users");
    $systemStats['total_users'] = $stmt->fetchColumn();
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE is_active = TRUE");
    $systemStats['active_users'] = $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SecureStart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include 'includes/navbar.php'; ?>
    <?php displayToast(); ?>
    
    <div class="container py-4">
        <!-- Role Banner -->
        <div class="alert alert-<?php 
            echo $userRole['role_name'] == 'admin' ? 'danger' : 
                ($userRole['role_name'] == 'manager' ? 'warning' : 'info'); 
        ?> mb-4">
            <i class="fas fa-shield-alt me-2"></i>
            Logged in as: <strong><?php echo ucfirst($userRole['role_name']); ?></strong>
            <?php if ($userRole['role_name'] == 'admin'): ?>
                - <a href="admin/" class="alert-link">Go to Admin Panel <i class="fas fa-arrow-right ms-1"></i></a>
            <?php endif; ?>
        </div>
        
        <!-- Welcome Banner -->
        <div class="gradient-banner rounded-3 p-4 mb-4 text-white">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="display-6 fw-bold">Welcome back, <?php echo escape($user['username']); ?>!</h2>
                    <p class="mb-0">Role: <?php echo ucfirst($userRole['role_name']); ?> | 
                    Permissions: <?php echo count($permissions); ?> granted</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="avatar-circle">
                        <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Stats for admin/manager -->
        <?php if (hasPermission($userId, 'view_reports')): ?>
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5 class="card-title">Total Users</h5>
                        <h2><?php echo $systemStats['total_users'] ?? 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5 class="card-title">Active Users</h5>
                        <h2><?php echo $systemStats['active_users'] ?? 0; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5 class="card-title">Your Role</h5>
                        <h2><?php echo ucfirst($userRole['role_name']); ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h5 class="card-title">Permissions</h5>
                        <h2><?php echo count($permissions); ?></h2>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="row">
            <!-- Profile Card -->
            <div class="col-md-4 mb-4">
                <div class="card premium-card fade-in-up">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">
                            <i class="fas fa-user-circle text-primary me-2"></i>Profile Information
                        </h5>
                        <div class="profile-info">
                            <div class="info-item mb-3">
                                <label class="text-muted small">Username</label>
                                <div class="fw-bold"><?php echo escape($user['username']); ?></div>
                            </div>
                            <div class="info-item mb-3">
                                <label class="text-muted small">Role</label>
                                <div>
                                    <span class="badge bg-<?php 
                                        echo $userRole['role_name'] == 'admin' ? 'danger' : 
                                            ($userRole['role_name'] == 'manager' ? 'warning' : 'info'); 
                                    ?>">
                                        <?php echo ucfirst($userRole['role_name']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-item mb-3">
                                <label class="text-muted small">Full Name</label>
                                <div class="fw-bold"><?php echo escape($user['full_name'] ?? 'Not set'); ?></div>
                            </div>
                            <div class="info-item mb-3">
                                <label class="text-muted small">Email</label>
                                <div class="fw-bold"><?php echo escape($user['email'] ?? 'Not set'); ?></div>
                            </div>
                            <div class="info-item mb-3">
                                <label class="text-muted small">Account Status</label>
                                <div>
                                    <?php if ($user['is_verified']): ?>
                                        <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Verified</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning"><i class="fas fa-exclamation-triangle me-1"></i>Unverified</span>
                                    <?php endif; ?>
                                    <?php if ($user['is_active']): ?>
                                        <span class="badge bg-success ms-1">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger ms-1">Inactive</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="info-item mb-3">
                                <label class="text-muted small">Member Since</label>
                                <div><?php echo date('F j, Y', strtotime($user['created_at'])); ?></div>
                            </div>
                            <?php if ($user['last_login']): ?>
                            <div class="info-item">
                                <label class="text-muted small">Last Login</label>
                                <div><?php echo date('M j, Y g:i A', strtotime($user['last_login'])); ?></div>
                                <small class="text-muted">IP: <?php echo $user['last_login_ip']; ?></small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Permissions Card -->
                <div class="card premium-card mt-4 fade-in-up" style="animation-delay: 0.1s">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">
                            <i class="fas fa-key text-primary me-2"></i>Your Permissions
                        </h5>
                        <div class="permissions-list">
                            <?php foreach ($permissions as $permission): ?>
                            <div class="permission-item mb-2">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                <?php echo str_replace('_', ' ', ucfirst($permission)); ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-8">
                <!-- Edit Profile Card -->
                <?php if (hasPermission($userId, 'edit_profile')): ?>
                <div class="card premium-card mb-4 fade-in-up">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="fas fa-edit text-primary me-2"></i>Edit Profile
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" class="form-control" name="full_name" 
                                           value="<?php echo escape($user['full_name'] ?? ''); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?php echo escape($user['email'] ?? ''); ?>">
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Profile
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Change Password Card -->
                <div class="card premium-card mb-4 fade-in-up" style="animation-delay: 0.1s">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="fas fa-key text-primary me-2"></i>Change Password
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($passwordError)): ?>
                            <div class="alert alert-danger"><?php echo $passwordError; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" id="new_password" required>
                                <div class="password-strength mt-2">
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                            <button type="submit" name="change_password" class="btn btn-warning">
                                <i class="fas fa-exchange-alt me-1"></i>Change Password
                            </button>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Recent Activity -->
                <div class="card premium-card fade-in-up" style="animation-delay: 0.2s">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="fas fa-history text-primary me-2"></i>Recent Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="activity-timeline">
                            <?php foreach ($activities as $activity): ?>
                            <div class="timeline-item d-flex mb-3">
                                <div class="timeline-icon me-3">
                                    <?php
                                    $icon = 'fa-clock';
                                    if (strpos($activity['action'], 'login') !== false) $icon = 'fa-sign-in-alt';
                                    elseif (strpos($activity['action'], 'verify') !== false) $icon = 'fa-check-circle';
                                    elseif (strpos($activity['action'], 'password') !== false) $icon = 'fa-key';
                                    else $icon = 'fa-user';
                                    ?>
                                    <i class="fas <?php echo $icon; ?> text-primary"></i>
                                </div>
                                <div class="timeline-content flex-grow-1">
                                    <div class="d-flex justify-content-between">
                                        <strong><?php echo ucfirst(str_replace('_', ' ', $activity['action'])); ?></strong>
                                        <small class="text-muted"><?php echo date('M j, g:i A', strtotime($activity['created_at'])); ?></small>
                                    </div>
                                    <p class="mb-0 small text-muted">
                                        <?php echo escape($activity['details'] ?? 'No details'); ?>
                                        <?php if ($activity['username'] && $activity['username'] != $user['username']): ?>
                                            <br><span class="text-primary">User: <?php echo $activity['username']; ?></span>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($activities)): ?>
                            <p class="text-muted text-center">No activity yet</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
</body>
</html>