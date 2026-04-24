<?php
// admin/index.php
session_start();
require_once '../config/functions.php';

// Check if user is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$userRole = getUserRole($_SESSION['user_id']);
if ($userRole['role_name'] !== 'admin') {
    showToast('Access denied. Admin privileges required.', 'error');
    header('Location: ../dashboard.php');
    exit();
}

$activeTab = $_GET['tab'] ?? 'dashboard';
$success = '';
$error = '';

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');
        
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $fullName = trim($_POST['full_name']);
        $roleId = $_POST['role_id'];
        
        // Validate
        if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
            throw new Exception('Invalid username format');
        }
        
        $passwordErrors = validatePassword($password);
        if (!empty($passwordErrors)) {
            throw new Exception(implode('<br>', $passwordErrors));
        }
        
        $result = createUser($username, $email, $password, $fullName, $roleId, $_SESSION['user_id']);
        
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');
        
        $userId = $_POST['user_id'];
        $roleId = $_POST['role_id'];
        
        $result = updateUserRole($userId, $roleId, $_SESSION['user_id']);
        
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle user deletion
if (isset($_GET['delete_user'])) {
    try {
        $userId = $_GET['delete_user'];
        $result = deleteUser($userId, $_SESSION['user_id']);
        
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get data
$users = getAllUsersWithRoles();
$roles = getAllRoles();
$permissions = getAllPermissions();
$roleStats = getRoleStatistics();
$activities = getRecentActivities(50);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - SecureStart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="../assets/css/admin.css" rel="stylesheet">
</head>
<body class="bg-light">
    <?php include '../includes/navbar.php'; ?>
    <?php displayToast(); ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?php echo $activeTab == 'dashboard' ? 'active' : ''; ?>" href="?tab=dashboard">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $activeTab == 'users' ? 'active' : ''; ?>" href="?tab=users">
                                <i class="fas fa-users me-2"></i>Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $activeTab == 'roles' ? 'active' : ''; ?>" href="?tab=roles">
                                <i class="fas fa-lock me-2"></i>Roles & Permissions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo $activeTab == 'activities' ? 'active' : ''; ?>" href="?tab=activities">
                                <i class="fas fa-history me-2"></i>Activity Log
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../dashboard.php">
                                <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            
            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Admin Panel</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="badge bg-primary">Role: <?php echo $userRole['role_name']; ?></span>
                    </div>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Dashboard Tab -->
                <?php if ($activeTab == 'dashboard'): ?>
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body">
                                <h5 class="card-title">Total Users</h5>
                                <h2><?php echo count($users); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h5 class="card-title">Active Users</h5>
                                <h2><?php echo count(array_filter($users, function($u) { return $u['is_active']; })); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h5 class="card-title">Roles</h5>
                                <h2><?php echo count($roles); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h5 class="card-title">Permissions</h5>
                                <h2><?php echo count($permissions); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>User Distribution by Role</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="roleChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <button class="btn btn-primary w-100 mb-2" data-bs-toggle="modal" data-bs-target="#createUserModal">
                                    <i class="fas fa-user-plus me-2"></i>Create New User
                                </button>
                                <button class="btn btn-info w-100 mb-2" data-bs-toggle="modal" data-bs-target="#roleModal">
                                    <i class="fas fa-edit me-2"></i>Manage Roles
                                </button>
                                <button class="btn btn-secondary w-100" onclick="window.location.href='../dashboard.php'">
                                    <i class="fas fa-home me-2"></i>Return to Dashboard
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Users Tab -->
                <?php if ($activeTab == 'users'): ?>
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>User Management</h5>
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createUserModal">
                            <i class="fas fa-plus me-1"></i>Add User
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <table>
                                        <th>ID</th>
                                        <th>Username</th>
                                        <th>Full Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Verified</th>
                                        <th>Last Login</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo escape($user['username']); ?></td>
                                        <td><?php echo escape($user['full_name'] ?? 'N/A'); ?></td>
                                        <td><?php echo escape($user['email'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                echo $user['role_name'] == 'admin' ? 'danger' : 
                                                    ($user['role_name'] == 'manager' ? 'warning' : 
                                                    ($user['role_name'] == 'user' ? 'info' : 'secondary')); 
                                            ?>">
                                                <?php echo $user['role_name']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($user['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($user['is_verified']): ?>
                                                <i class="fas fa-check-circle text-success"></i>
                                            <?php else: ?>
                                                <i class="fas fa-times-circle text-danger"></i>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $user['last_login'] ? date('M j, Y', strtotime($user['last_login'])) : 'Never'; ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="editUser(<?php echo $user['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Roles Tab -->
                <?php if ($activeTab == 'roles'): ?>
                <div class="row">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h5>Roles</h5>
                            </div>
                            <div class="card-body">
                                <div class="list-group">
                                    <?php foreach ($roles as $role): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo ucfirst($role['role_name']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo $role['role_description']; ?></small>
                                            </div>
                                            <span class="badge bg-primary rounded-pill">
                                                <?php 
                                                    $count = count(array_filter($users, function($u) use ($role) {
                                                        return $u['role_id'] == $role['id'];
                                                    }));
                                                    echo $count;
                                                ?> users
                                            </span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5>Permissions Matrix</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Permission</th>
                                                <?php foreach ($roles as $role): ?>
                                                    <th class="text-center"><?php echo ucfirst($role['role_name']); ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($permissions as $permission): ?>
                                            <tr>
                                                <td><?php echo str_replace('_', ' ', ucfirst($permission['permission_name'])); ?></td>
                                                <?php foreach ($roles as $role): ?>
                                                <td class="text-center">
                                                    <?php
                                                    $conn = getDB();
                                                    $stmt = $conn->prepare("
                                                        SELECT COUNT(*) FROM role_permissions rp 
                                                        WHERE rp.role_id = ? AND rp.permission_id = ?
                                                    ");
                                                    $stmt->execute([$role['id'], $permission['id']]);
                                                    $hasPermission = $stmt->fetchColumn() > 0;
                                                    ?>
                                                    <?php if ($hasPermission): ?>
                                                        <i class="fas fa-check-circle text-success"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-times-circle text-danger"></i>
                                                    <?php endif; ?>
                                                </td>
                                                <?php endforeach; ?>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Activities Tab -->
                <?php if ($activeTab == 'activities'): ?>
                <div class="card">
                    <div class="card-header">
                        <h5>System Activity Log</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th>Action</th>
                                        <th>Details</th>
                                        <th>IP Address</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activities as $activity): ?>
                                    <tr>
                                        <td><?php echo date('Y-m-d H:i:s', strtotime($activity['created_at'])); ?></td>
                                        <td><?php echo escape($activity['username'] ?? 'System'); ?></td>
                                        <td><?php echo escape($activity['role_name'] ?? 'N/A'); ?></td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo str_replace('_', ' ', ucfirst($activity['action'])); ?>
                                            </span>
                                        </td>
                                        <td><?php echo escape($activity['details'] ?? ''); ?></td>
                                        <td><?php echo $activity['ip_address']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    
    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <?php echo csrf_field(); ?>
                        <div class="mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username" required pattern="[a-zA-Z0-9_]{3,20}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" name="full_name">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password *</label>
                            <input type="password" class="form-control" name="password" id="new_password" required>
                            <small class="text-muted">Min 8 chars with uppercase, lowercase, number, special char</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role</label>
                            <select class="form-control" name="role_id" required>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?php echo $role['id']; ?>">
                                        <?php echo ucfirst($role['role_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_user" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/app.js"></script>
    <script>
        // Role chart
        const ctx = document.getElementById('roleChart')?.getContext('2d');
        if (ctx) {
            const roleStats = <?php echo json_encode($roleStats); ?>;
            new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: roleStats.map(r => r.role_name),
                    datasets: [{
                        data: roleStats.map(r => r.user_count),
                        backgroundColor: ['#dc3545', '#ffc107', '#0dcaf0', '#6c757d']
                    }]
                }
            });
        }
        
        function editUser(userId) {
            // Implement edit user functionality
            alert('Edit user ' + userId + ' - Feature coming soon');
        }
        
        function deleteUser(userId) {
            if (confirm('Are you sure you want to delete this user?')) {
                window.location.href = '?tab=users&delete_user=' + userId;
            }
        }
    </script>
</body>
</html>