<?php
// forgot-password.php
session_start();
require_once 'config/functions.php';

$step = 1;
$error = '';
$success = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        verifyCSRFToken($_POST['csrf_token'] ?? '');
        
        if (isset($_POST['verify_user'])) {
            $username = trim($_POST['username']);
            
            $conn = getDB();
            $stmt = $conn->prepare("SELECT id, username FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                throw new Exception('User not found');
            }
            
            // Generate OTP for password reset
            $otp = generateOTP();
            $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));
            $stmt = $conn->prepare("INSERT INTO otp_codes (user_id, otp_code, expires_at) VALUES (?, ?, ?)");
            $stmt->execute([$user['id'], $otp, $expiresAt]);
            
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_otp'] = $otp;
            $step = 2;
            $success = "Verification code sent! Your OTP is: $otp";
        } elseif (isset($_POST['verify_otp'])) {
            $otp = trim($_POST['otp']);
            
            if (!isset($_SESSION['reset_user_id'])) {
                throw new Exception('Session expired. Please start over.');
            }
            
            $conn = getDB();
            $stmt = $conn->prepare("SELECT id FROM otp_codes 
                                   WHERE user_id = ? AND otp_code = ? 
                                   AND expires_at > NOW() AND is_used = FALSE");
            $stmt->execute([$_SESSION['reset_user_id'], $otp]);
            $validOtp = $stmt->fetch();
            
            if (!$validOtp) {
                throw new Exception('Invalid or expired OTP');
            }
            
            // Mark OTP as used
            $stmt = $conn->prepare("UPDATE otp_codes SET is_used = TRUE WHERE id = ?");
            $stmt->execute([$validOtp['id']]);
            
            $_SESSION['reset_verified'] = true;
            $step = 3;
            $success = 'OTP verified. Please set your new password.';
        } elseif (isset($_POST['reset_password'])) {
            if (!isset($_SESSION['reset_verified']) || !$_SESSION['reset_verified']) {
                throw new Exception('Please verify your OTP first');
            }
            
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];
            
            $passwordErrors = validatePassword($newPassword);
            if (!empty($passwordErrors)) {
                throw new Exception(implode('<br>', $passwordErrors));
            }
            
            if ($newPassword !== $confirmPassword) {
                throw new Exception('Passwords do not match');
            }
            
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $conn = getDB();
            $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$newHash, $_SESSION['reset_user_id']]);
            
            // Clear reset session
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_otp']);
            unset($_SESSION['reset_verified']);
            
            showToast('Password reset successful! Please login with your new password.', 'success');
            header('Location: login.php');
            exit();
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
    <title>Forgot Password - SecureStart</title>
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
                            <i class="fas fa-key fa-3x text-primary mb-3"></i>
                            <h2 class="fw-bold">Reset Password</h2>
                            <p class="text-muted">
                                <?php echo $step == 1 ? 'Enter your username or email' : 
                                          ($step == 2 ? 'Enter the verification code' : 'Create new password'); ?>
                            </p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($step == 1): ?>
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            <div class="mb-4">
                                <label class="form-label">Username or Email</label>
                                <input type="text" class="form-control" name="username" required autofocus>
                            </div>
                            <button type="submit" name="verify_user" class="btn btn-gradient w-100">
                                Send Verification Code
                            </button>
                        </form>
                        <?php elseif ($step == 2): ?>
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            <div class="mb-4">
                                <label class="form-label">6-Digit Verification Code</label>
                                <input type="text" class="form-control text-center" name="otp" 
                                       maxlength="6" pattern="[0-9]{6}" required 
                                       style="font-size: 1.5rem; letter-spacing: 3px;">
                            </div>
                            <button type="submit" name="verify_otp" class="btn btn-gradient w-100">
                                Verify Code
                            </button>
                        </form>
                        <?php elseif ($step == 3): ?>
                        <form method="POST" action="">
                            <?php echo csrf_field(); ?>
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" id="new_password" required>
                                <div class="password-strength mt-2">
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                            <button type="submit" name="reset_password" class="btn btn-gradient w-100">
                                Reset Password
                            </button>
                        </form>
                        <?php endif; ?>
                        
                        <div class="text-center mt-4">
                            <a href="login.php" class="text-muted">
                                <i class="fas fa-arrow-left me-1"></i>Back to Login
                            </a>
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