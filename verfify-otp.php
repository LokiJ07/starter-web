<?php
// verify-otp.php
session_start();
require_once 'config/functions.php';

if (!isset($_SESSION['temp_user_id'])) {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['temp_user_id'];
$error = '';
$success = '';

// Handle OTP verification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['verify'])) {
        try {
            verifyCSRFToken($_POST['csrf_token'] ?? '');
            $otp = trim($_POST['otp']);
            
            $result = verifyOTP($userId, $otp);
            
            if ($result['success']) {
                unset($_SESSION['temp_user_id']);
                $_SESSION['user_id'] = $userId;
                $user = getUserById($userId);
                $_SESSION['username'] = $user['username'];
                updateLastLogin($userId);
                logActivity($userId, 'verify', 'Account verified successfully');
                showToast($result['message'], 'success');
                header('Location: dashboard.php');
                exit();
            } else {
                $error = $result['message'];
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    } elseif (isset($_POST['resend'])) {
        try {
            verifyCSRFToken($_POST['csrf_token'] ?? '');
            $otp = generateOTP();
            saveOTP($userId, $otp);
            $success = "New OTP sent! Your verification code is: $otp";
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - SecureStart</title>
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
                    <div class="card-body p-5 text-center">
                        <div class="mb-4">
                            <i class="fas fa-shield-alt fa-4x text-primary mb-3"></i>
                            <h2 class="fw-bold">Verify Your Account</h2>
                            <p class="text-muted">Please enter the 6-digit OTP sent to your device</p>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            For demo purposes, the OTP is displayed here. In production, this would be sent via SMS/Email.
                        </div>
                        
                        <form method="POST" action="" id="otpForm">
                            <?php echo csrf_field(); ?>
                            
                            <div class="mb-4">
                                <div class="otp-input-group">
                                    <input type="text" class="form-control form-control-lg text-center" 
                                           name="otp" placeholder="Enter 6-digit code" 
                                           maxlength="6" pattern="[0-9]{6}" required
                                           style="font-size: 2rem; letter-spacing: 5px;">
                                </div>
                                <div class="timer mt-3">
                                    <span id="timer"></span>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 mb-3">
                                <button type="submit" name="verify" class="btn btn-gradient btn-lg">
                                    <i class="fas fa-check-circle me-2"></i>Verify Account
                                </button>
                            </div>
                        </form>
                        
                        <form method="POST" action="" id="resendForm">
                            <?php echo csrf_field(); ?>
                            <button type="submit" name="resend" class="btn btn-link" id="resendBtn" disabled>
                                <i class="fas fa-redo-alt me-1"></i>Resend OTP
                            </button>
                        </form>
                        
                        <div class="mt-3">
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
    <script>
        // Timer functionality
        let timeLeft = 300; // 5 minutes
        const timerDisplay = document.getElementById('timer');
        const resendBtn = document.getElementById('resendBtn');
        
        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            timerDisplay.textContent = `Code expires in: ${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                clearInterval(timerInterval);
                timerDisplay.textContent = 'Code expired. Please request a new one.';
                resendBtn.disabled = false;
            } else {
                resendBtn.disabled = true;
                timeLeft--;
            }
        }
        
        const timerInterval = setInterval(updateTimer, 1000);
        updateTimer();
    </script>
</body>
</html>