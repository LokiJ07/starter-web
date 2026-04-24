<?php
// login.php
session_start();
require_once 'config/functions.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');
        
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $remember = isset($_POST['remember']);
        $ip = $_SERVER['REMOTE_ADDR'];
        
        // Check brute force
        if (!checkBruteForce($ip, $username)) {
            throw new Exception('Too many failed attempts. Please try again later.');
        }
        
        $conn = getDB();
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Check if account is locked
            if (isAccountLocked($user['id'])) {
                throw new Exception('Account is temporarily locked due to multiple failed attempts.');
            }
            
            // Check if email verified
            if (!$user['is_verified']) {
                // Generate new OTP
                $otp = generateOTP();
                saveOTP($user['id'], $otp);
                $_SESSION['temp_user_id'] = $user['id'];
                showToast("Please verify your account. OTP: $otp", 'warning');
                header('Location: verify-otp.php');
                exit();
            }
            
            // Successful login
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            
            // Reset failed attempts
            $stmt = $conn->prepare("UPDATE users SET failed_attempts = 0 WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Update last login
            updateLastLogin($user['id']);
            
            // Handle remember me
            if ($remember) {
                generateRememberToken($user['id']);
            }
            
            // Log activity
            logActivity($user['id'], 'login', 'User logged in successfully');
            
            showToast('Welcome back, ' . htmlspecialchars($user['username']) . '!', 'success');
            header('Location: dashboard.php');
            exit();
        } else {
            // Failed login
            logLoginAttempt($username, $ip, false);
            
            if ($user) {
                // Increment failed attempts
                $stmt = $conn->prepare("UPDATE users SET failed_attempts = failed_attempts + 1 WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                // Lock account after 5 attempts
                if ($user['failed_attempts'] + 1 >= 5) {
                    $lockUntil = date('Y-m-d H:i:s', strtotime('+15 minutes'));
                    $stmt = $conn->prepare("UPDATE users SET account_locked = TRUE, lock_until = ? WHERE id = ?");
                    $stmt->execute([$lockUntil, $user['id']]);
                    throw new Exception('Account locked for 15 minutes due to multiple failed attempts.');
                }
            }
            
            throw new Exception('Invalid username/email or password');
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SecureStart</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-gradient">
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card glass-card fade-in-up">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <i class="fas fa-sign-in-alt fa-3x text-primary mb-3"></i>
                            <h2 class="fw-bold">Welcome Back</h2>
                            <p class="text-muted">Login to your account</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            
                            <div class="mb-3">
                                <label class="form-label">Username or Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                                    <input type="text" class="form-control" name="username" required autofocus>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control" name="password" id="password" required>
                                    <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="remember" id="remember">
                                    <label class="form-check-label" for="remember">Remember me</label>
                                </div>
                                <a href="forgot-password.php" class="text-primary">Forgot Password?</a>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-gradient btn-lg">
                                    <i class="fas fa-arrow-right me-2"></i>Login
                                </button>
                            </div>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="mb-0">Don't have an account? <a href="register.php" class="text-primary">Register here</a></p>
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