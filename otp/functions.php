<?php
// ============================================================
// config/functions.php — Reusable Utility Functions
// SecureStart | Validation, OTP, brute-force, sanitization
// ============================================================

// ---- Output escaping (XSS protection) ----------------------
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ---- Get real client IP ------------------------------------
function getUserIP(): string {
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

// ---- Flash message helpers ---------------------------------
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// ---- Password strength validation --------------------------
function validatePassword(string $password): array {
    $errors = [];
    if (strlen($password) < 8)                          $errors[] = 'At least 8 characters required.';
    if (!preg_match('/[A-Z]/', $password))              $errors[] = 'At least one uppercase letter required.';
    if (!preg_match('/[a-z]/', $password))              $errors[] = 'At least one lowercase letter required.';
    if (!preg_match('/[0-9]/', $password))              $errors[] = 'At least one number required.';
    if (!preg_match('/[^A-Za-z0-9]/', $password))       $errors[] = 'At least one special character required.';
    return $errors;
}

// ---- Username validation -----------------------------------
function validateUsername(string $username): array {
    $errors = [];
    if (strlen($username) < 3)  $errors[] = 'Username must be at least 3 characters.';
    if (strlen($username) > 30) $errors[] = 'Username cannot exceed 30 characters.';
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username))
        $errors[] = 'Username can only contain letters, numbers, and underscores.';
    return $errors;
}

// ============================================================
// OTP Functions
// ============================================================

/**
 * Generate a 6-digit OTP and save it to the database.
 * Deletes any previous unused OTPs for the same user/purpose.
 * Returns the plain OTP code.
 */
function generateOTP(int $userId, string $purpose = 'verify_account'): string {
    $pdo = getDB();

    // Delete old unused OTPs for this user+purpose
    $stmt = $pdo->prepare("DELETE FROM otp_codes WHERE user_id = ? AND purpose = ?");
    $stmt->execute([$userId, $purpose]);

    // Generate 6-digit OTP
    $otp       = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

    $stmt = $pdo->prepare("INSERT INTO otp_codes (user_id, otp_code, purpose, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $otp, $purpose, $expiresAt]);

    return $otp;
}

/**
 * Verify an OTP submitted by the user.
 * Returns ['success' => true] or ['success' => false, 'error' => '...']
 */
function verifyOTP(int $userId, string $submitted, string $purpose = 'verify_account'): array {
    $pdo = getDB();

    $stmt = $pdo->prepare(
        "SELECT * FROM otp_codes WHERE user_id = ? AND purpose = ? AND is_used = 0 ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$userId, $purpose]);
    $row = $stmt->fetch();

    if (!$row) {
        return ['success' => false, 'error' => 'No active OTP found. Please request a new one.'];
    }

    // Check expiry
    if (strtotime($row['expires_at']) < time()) {
        return ['success' => false, 'error' => 'OTP has expired. Please request a new one.'];
    }

    // Check max attempts (5)
    if ($row['attempts'] >= 5) {
        return ['success' => false, 'error' => 'Too many failed attempts. Please request a new OTP.'];
    }

    // Increment attempt counter
    $stmt = $pdo->prepare("UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?");
    $stmt->execute([$row['id']]);

    // Compare
    if (!hash_equals($row['otp_code'], $submitted)) {
        $remaining = 4 - $row['attempts'];
        return ['success' => false, 'error' => "Incorrect OTP. $remaining attempt(s) remaining."];
    }

    // Mark as used
    $stmt = $pdo->prepare("UPDATE otp_codes SET is_used = 1 WHERE id = ?");
    $stmt->execute([$row['id']]);

    return ['success' => true];
}

// ============================================================
// Brute-Force Protection
// ============================================================

define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_MINUTES', 15);

/**
 * Record a login attempt (success or failure).
 */
function recordLoginAttempt(string $identifier, bool $success = false): void {
    $pdo  = getDB();
    $ip   = getUserIP();
    $stmt = $pdo->prepare("INSERT INTO login_attempts (identifier, ip_address, success) VALUES (?, ?, ?)");
    $stmt->execute([$identifier, $ip, (int)$success]);
}

/**
 * Check if the given identifier or IP is currently locked out.
 */
function isLockedOut(string $identifier): bool {
    $pdo    = getDB();
    $ip     = getUserIP();
    $since  = date('Y-m-d H:i:s', strtotime('-' . LOCKOUT_MINUTES . ' minutes'));

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE (identifier = ? OR ip_address = ?) AND success = 0 AND attempted_at > ?"
    );
    $stmt->execute([$identifier, $ip, $since]);
    return (int)$stmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

/**
 * Seconds remaining until lockout expires (0 if not locked).
 */
function lockoutSecondsRemaining(string $identifier): int {
    $pdo   = getDB();
    $ip    = getUserIP();
    $since = date('Y-m-d H:i:s', strtotime('-' . LOCKOUT_MINUTES . ' minutes'));

    $stmt = $pdo->prepare(
        "SELECT attempted_at FROM login_attempts
         WHERE (identifier = ? OR ip_address = ?) AND success = 0 AND attempted_at > ?
         ORDER BY attempted_at ASC LIMIT 1"
    );
    $stmt->execute([$identifier, $ip, $since]);
    $row = $stmt->fetchColumn();

    if (!$row) return 0;
    $unlockAt = strtotime($row) + (LOCKOUT_MINUTES * 60);
    return max(0, $unlockAt - time());
}

// ============================================================
// Avatar Initials Color Generator
// ============================================================
function avatarInitials(string $name): string {
    $parts    = explode(' ', trim($name));
    $initials = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $initials .= strtoupper(substr(end($parts), 0, 1));
    return $initials;
}

$AVATAR_COLORS = ['#6366f1','#8b5cf6','#ec4899','#14b8a6','#f59e0b','#ef4444','#3b82f6','#10b981'];

function randomAvatarColor(): string {
    global $AVATAR_COLORS;
    return $AVATAR_COLORS[array_rand($AVATAR_COLORS)];
}

// ============================================================
// Redirect with optional flash
// ============================================================
function redirect(string $url, string $flashType = '', string $flashMsg = ''): void {
    if ($flashType && $flashMsg) setFlash($flashType, $flashMsg);
    header("Location: $url");
    exit;
}