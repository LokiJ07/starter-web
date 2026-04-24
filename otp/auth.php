<?php
// ============================================================
// config/auth.php — Authentication & Session Helpers
// SecureStart | Login state, remember-me, redirect guards
// ============================================================

require_once __DIR__ . '/../db/config.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/functions.php';

// ---- Secure session configuration --------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => false,   // Set true on HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ---- Auto-login via remember-me cookie ---------------------
if (empty($_SESSION['user_id']) && isset($_COOKIE['remember_token'])) {
    _restoreRememberSession($_COOKIE['remember_token']);
}

// ============================================================
// Public guard: redirect to dashboard if already logged in
// ============================================================
function requireGuest(string $redirect = 'dashboard.php'): void {
    if (!empty($_SESSION['user_id'])) {
        header("Location: $redirect");
        exit;
    }
}

// ============================================================
// Protected guard: redirect to login if not logged in
// ============================================================
function requireLogin(string $redirect = 'login.php'): void {
    if (empty($_SESSION['user_id'])) {
        header("Location: $redirect");
        exit;
    }
}

// ============================================================
// Log a user in: set session, update DB, handle remember-me
// ============================================================
function loginUser(array $user, bool $remember = false): void {
    $pdo = getDB();

    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    $_SESSION['user_id']       = $user['id'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['role']          = $user['role'];
    $_SESSION['full_name']     = $user['full_name'];
    $_SESSION['avatar_color']  = $user['avatar_color'];
    $_SESSION['login_time']    = time();

    // Update last login info
    $ip = getUserIP();
    $stmt = $pdo->prepare("UPDATE users SET last_login = NOW(), last_login_ip = ?, login_count = login_count + 1 WHERE id = ?");
    $stmt->execute([$ip, $user['id']]);

    // Remember me: generate token, store in DB + cookie
    if ($remember) {
        $token   = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));

        $stmt = $pdo->prepare("UPDATE users SET remember_token = ?, remember_expires = ? WHERE id = ?");
        $stmt->execute([$token, $expires, $user['id']]);

        setcookie('remember_token', $token, [
            'expires'  => strtotime('+30 days'),
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }
}

// ============================================================
// Log out: clear session + remember-me cookie
// ============================================================
function logoutUser(): void {
    $pdo = getDB();

    // Clear remember token from DB
    if (!empty($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL, remember_expires = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }

    // Destroy session
    $_SESSION = [];
    session_destroy();

    // Remove cookie
    setcookie('remember_token', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
}

// ============================================================
// Restore session from remember-me token (internal helper)
// ============================================================
function _restoreRememberSession(string $token): void {
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE remember_token = ? AND remember_expires > NOW() AND is_active = 1 LIMIT 1");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if ($user) {
        session_regenerate_id(true);
        $_SESSION['user_id']      = $user['id'];
        $_SESSION['username']     = $user['username'];
        $_SESSION['role']         = $user['role'];
        $_SESSION['full_name']    = $user['full_name'];
        $_SESSION['avatar_color'] = $user['avatar_color'];
        $_SESSION['login_time']   = time();
    }
}

// ============================================================
// Get the currently logged-in user row from DB
// ============================================================
function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}