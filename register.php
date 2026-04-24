<?php
// ============================================================
// register.php — User Registration
// ============================================================
require_once 'otp/auth.php';
requireGuest(); // Redirect to dashboard if already logged in

$errors  = [];
$success = false;
$formData = ['username' => '', 'email' => '', 'full_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $username         = trim($_POST['username']         ?? '');
    $email            = trim($_POST['email']            ?? '');
    $full_name        = trim($_POST['full_name']        ?? '');
    $password         = $_POST['password']         ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $formData = compact('username', 'email', 'full_name');

    // --- Validate username
    $errors = array_merge($errors, validateUsername($username));

    // --- Validate password
    $errors = array_merge($errors, validatePassword($password));

    // --- Confirm password
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    // --- Validate email (optional but must be valid if provided)
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // --- Check username uniqueness
    if (!$errors) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        if ($stmt->fetch()) $errors[] = 'Username is already taken. Please choose another.';
    }

    // --- Check email uniqueness
    if (!$errors && $email) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors[] = 'An account with that email already exists.';
    }

    // --- All good: create the user
    if (!$errors) {
        $pdo          = getDB();
        $hash         = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $avatarColor  = randomAvatarColor();

        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, full_name, password_hash, avatar_color, is_verified)
            VALUES (?, ?, ?, ?, ?, 0)
        ");
        $stmt->execute([
            $username,
            $email ?: null,
            $full_name ?: $username,
            $hash,
            $avatarColor,
        ]);

        $userId = (int)$pdo->lastInsertId();

        // Generate OTP and store user_id in session for verification
        $otp = generateOTP($userId, 'verify_account');

        $_SESSION['pending_verification_user_id'] = $userId;
        $_SESSION['pending_otp_display']          = $otp; // Show in-app for testing
        $_SESSION['pending_username']             = $username;

        redirect('verify-otp.php', 'info', 'Account created! Please verify your OTP to activate your account.');
    }
}

$pageTitle  = 'Register';
$activePage = 'register.php';
$rootPath   = '';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- REGISTER FORM -->
<div class="min-h-screen flex items-center justify-center px-4 pt-24 pb-12">
    <div class="w-full max-w-lg">

        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl mb-4 glow-primary"
                 style="background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <span style="font-size:1.6rem;">✨</span>
            </div>
            <h1 class="text-3xl font-bold mb-2">Create your account</h1>
            <p style="color:var(--text-muted);">Join thousands of developers using SecureStart</p>
        </div>

        <!-- Error summary -->
        <?php if ($errors): ?>
        <div class="alert alert-error mb-6">
            <span>⚠</span>
            <ul class="list-none">
                <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Form card -->
        <div class="glass-card p-8">
            <form method="POST" action="register.php" data-loading>
                <?php csrfField(); ?>

                <!-- Full Name -->
                <div class="form-group">
                    <label class="form-label" for="full_name">Full Name <span style="color:var(--text-muted);">(optional)</span></label>
                    <div class="input-wrapper">
                        <span class="input-icon">👤</span>
                        <input type="text" id="full_name" name="full_name"
                               class="input-field"
                               placeholder="Jane Doe"
                               value="<?= e($formData['full_name']) ?>"
                               autocomplete="name">
                    </div>
                </div>

                <!-- Username -->
                <div class="form-group">
                    <label class="form-label" for="username">Username <span style="color:var(--danger);">*</span></label>
                    <div class="input-wrapper">
                        <span class="input-icon">@</span>
                        <input type="text" id="username" name="username"
                               class="input-field <?= in_array('Username is already taken. Please choose another.', $errors) ? 'error' : '' ?>"
                               placeholder="cooluser123"
                               value="<?= e($formData['username']) ?>"
                               autocomplete="username"
                               maxlength="30"
                               required>
                    </div>
                    <div id="username-availability" class="availability-badge"></div>
                    <p class="text-xs mt-1" style="color:var(--text-muted);">Letters, numbers, and underscores only. 3–30 characters.</p>
                </div>

                <!-- Email -->
                <div class="form-group">
                    <label class="form-label" for="email">Email <span style="color:var(--text-muted);">(optional)</span></label>
                    <div class="input-wrapper">
                        <span class="input-icon">✉</span>
                        <input type="email" id="email" name="email"
                               class="input-field"
                               placeholder="jane@example.com"
                               value="<?= e($formData['email']) ?>"
                               autocomplete="email">
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label class="form-label" for="password">Password <span style="color:var(--danger);">*</span></label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="password" name="password"
                               class="input-field"
                               placeholder="Create a strong password"
                               data-strength="pw-strength"
                               autocomplete="new-password"
                               required>
                        <button type="button" class="toggle-password" data-target="password">👁️</button>
                    </div>
                    <!-- Strength meter -->
                    <div class="strength-meter mt-2">
                        <div class="strength-bar strength-0" id="pw-strength-bar"></div>
                    </div>
                    <div class="strength-label" id="pw-strength-label" style="color:var(--text-muted);"></div>
                    <ul class="mt-2 space-y-0.5">
                        <?php
                        $rules = ['At least 8 characters','One uppercase letter','One lowercase letter','One number','One special character (!@#$...)'];
                        foreach ($rules as $rule):
                        ?>
                        <li class="text-xs" style="color:var(--text-muted);">· <?= $rule ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm Password <span style="color:var(--danger);">*</span></label>
                    <div class="input-wrapper">
                        <span class="input-icon">🔒</span>
                        <input type="password" id="confirm_password" name="confirm_password"
                               class="input-field"
                               placeholder="Repeat your password"
                               autocomplete="new-password"
                               required>
                        <button type="button" class="toggle-password" data-target="confirm_password">👁️</button>
                    </div>
                    <div id="confirm-hint" class="text-xs mt-1 font-medium"></div>
                </div>

                <!-- Submit -->
                <button type="submit" class="btn-primary w-full justify-center py-3 text-base mt-2"
                        data-loading-text="Creating Account...">
                    Create Account →
                </button>

                <div class="divider my-5">or</div>

                <p class="text-center text-sm" style="color:var(--text-muted);">
                    Already have an account?
                    <a href="login.php" class="link ml-1">Sign in</a>
                </p>
            </form>
        </div>

        <!-- Security note -->
        <div class="flex items-center justify-center gap-2 mt-4 text-xs" style="color:var(--text-muted);">
            <span>🔒</span> Your password is hashed with bcrypt. We never store plain text.
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>