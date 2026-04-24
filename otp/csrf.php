<?php
// ============================================================
// config/csrf.php — CSRF Token Generation & Validation
// SecureStart | Protects all POST forms from cross-site attacks
// ============================================================

/**
 * Generate a CSRF token and store it in session.
 * Returns the token string.
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field — use inside every <form>.
 */
function csrfField(): void {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

/**
 * Verify the CSRF token submitted with a POST request.
 * Kills the request if the token is missing or invalid.
 */
function csrfVerify(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;

    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';

    if (empty($submitted) || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;text-align:center;padding:40px;color:#dc2626;">
                <h2>403 — Invalid Request</h2>
                <p>CSRF token mismatch. Please go back and try again.</p>
             </div>');
    }
}