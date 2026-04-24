<?php
// ============================================================
// verify-otp.php — In-App OTP Verification
// ============================================================
require_once 'config/auth.php';

// Must have a pending user to verify
if (empty($_SESSION['pending_verification_user_id'])) {
    redirect('register.php', 'warning', 'Please register first.');
}

$userId   = (int)$_SESSION['pending_verification_user_id'];
$username = $_SESSION['pending_username'] ?? 'User';
$errors   = [];
$success  = false;

// ---- Fetch OTP expiry from DB ----
$pdo = getDB();
$stmt = $pdo->prepare("SELECT expires_at FROM otp_codes WHERE user_id = ? AND purpose = 'verify_account' AND is_used = 0 ORDER BY id DESC LIMIT 1");
$stmt->execute([$userId]);
$otpRow = $stmt->fetch();
$expiresIn = $otpRow ? max(0, strtotime($otpRow['expires_at']) - time()) : 0;

// ---- Handle OTP submission ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify') {
    csrfVerify();

    $submitted = preg_replace('/\D/', '', $_POST['otp_code'] ?? '');

    if (strlen($submitted) !== 6) {
        $errors[] = 'Please enter all 6 digits.';
    } else {
        $result = verifyOTP($userId, $submitted, 'verify_account');

        if ($result['success']) {
            // Activate the account
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");
            $stmt->execute([$userId]);

            // Clear pending session keys
            unset($_SESSION['pending_verification_user_id'],
                  $_SESSION['pending_otp_display'],
                  $_SESSION['pending_username']);

            redirect('login.php', 'success', '🎉 Account verified! You can now log in.');
        } else {
            $errors[] = $result['error'];
        }
    }
}

// ---- Handle Resend OTP ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend') {
    csrfVerify();

    // Rate limit: check last OTP time
    $stmt = $pdo->prepare("SELECT created_at FROM otp_codes WHERE user_id = ? AND purpose = 'verify_account' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$userId]);
    $last = $stmt->fetch();

    if ($last && (time() - strtotime($last['created_at'])) < 60) {
        $errors[] = 'Please wait 60 seconds before requesting a new OTP.';
    } else {
        $otp = generateOTP($userId, 'verify_account');
        $_SESSION['pending_otp_display'] = $otp;
        // Re-fetch expiry
        $stmt = $pdo->prepare("SELECT expires_at FROM otp_codes WHERE user_id = ? AND purpose = 'verify_account' AND is_used = 0 ORDER BY id DESC LIMIT 1");
        $stmt->execute([$userId]);
        $otpRow    = $stmt->fetch();
        $expiresIn = $otpRow ? max(0, strtotime($otpRow['expires_at']) - time()) : 300;
        setFlash('info', 'A new OTP has been generated.');
        header('Location: verify-otp.php');
        exit;
    }
}

$pageTitle  = 'Verify OTP';
$activePage = '';
$rootPath   = '';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<div class="min-h-screen flex items-center justify-center px-4 pt-24 pb-12">
    <div class="w-full max-w-md">

        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl mb-4 glow-primary"
                 style="background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <span style="font-size:1.8rem;">🛡️</span>
            </div>
            <h1 class="text-3xl font-bold mb-2">Verify Your Account</h1>
            <p style="color:var(--text-muted);">
                Hi <strong style="color:#e2e8f0;"><?= e($username) ?></strong>! Enter your 6-digit OTP below.
            </p>
        </div>

        <!-- Errors -->
        <?php if ($errors): ?>
        <div class="alert alert-error mb-5">
            <span>⚠</span>
            <span><?= e($errors[0]) ?></span>
        </div>
        <?php endif; ?>

        <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= e($flash['type'] === 'info' ? 'info' : $flash['type']) ?> mb-5">
            <span><?= $flash['type'] === 'success' ? '✓' : 'ℹ' ?></span>
            <span><?= e($flash['message']) ?></span>
        </div>
        <?php endif; ?>

        <!-- OTP display box (testing mode) -->
        <?php if (!empty($_SESSION['pending_otp_display'])): ?>
        <div class="glass-card p-4 mb-5 text-center" style="border-color:rgba(245,158,11,0.4);background:rgba(245,158,11,0.08);">
            <p class="text-xs font-bold uppercase tracking-widest mb-2" style="color:#fcd34d;">
                🧪 Development Mode — Your OTP
            </p>
            <p class="text-4xl font-black tracking-widest" style="color:#fcd34d;letter-spacing:0.2em;">
                <?= e($_SESSION['pending_otp_display']) ?>
            </p>
            <p class="text-xs mt-2" style="color:var(--text-muted);">
                Remove this box in production. Deliver OTP via email/SMS instead.
            </p>
        </div>
        <?php endif; ?>

        <!-- OTP form card -->
        <div class="glass-card p-8">
            <form method="POST" action="verify-otp.php" data-loading>
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="verify">
                <input type="hidden" name="otp_code" id="otp_code">

                <p class="text-center text-sm mb-6" style="color:var(--text-muted);">
                    Enter the 6-digit code. Expires in:
                    <span id="otp-timer" class="font-bold ml-1" style="color:#6ee7b7;"></span>
                </p>

                <!-- OTP boxes -->
                <div class="otp-inputs mb-6">
                    <?php for ($i = 0; $i < 6; $i++): ?>
                    <input type="text" class="otp-box" maxlength="1" inputmode="numeric"
                           pattern="[0-9]" autocomplete="one-time-code"
                           aria-label="OTP digit <?= $i + 1 ?>">
                    <?php endfor; ?>
                </div>

                <button type="submit" class="btn-primary w-full justify-center py-3 text-base"
                        data-loading-text="Verifying...">
                    ✓ Verify OTP
                </button>
            </form>

            <!-- Resend OTP -->
            <form method="POST" action="verify-otp.php" class="mt-5 text-center">
                <?php csrfField(); ?>
                <input type="hidden" name="action" value="resend">
                <p class="text-sm" style="color:var(--text-muted);">
                    Didn't get the code?
                    <button type="submit" id="resend-btn" class="link ml-1 bg-transparent border-none cursor-pointer">
                        Resend OTP<span id="resend-countdown"></span>
                    </button>
                </p>
            </form>

            <div class="divider my-5"></div>

            <p class="text-center text-sm" style="color:var(--text-muted);">
                Wrong account?
                <a href="register.php" class="link ml-1">Register again</a>
            </p>
        </div>

        <!-- Attempts info -->
        <p class="text-center text-xs mt-4" style="color:var(--text-muted);">
            Maximum 5 attempts. OTP expires in 5 minutes.
        </p>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
// Start timers after DOM load
document.addEventListener('DOMContentLoaded', () => {
    initOTPExpiry(<?= (int)$expiresIn ?>);
    initResendTimer(60);
});
</script>