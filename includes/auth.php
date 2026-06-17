<?php
// Start secure session if not already active
if (session_status() == PHP_SESSION_NONE) {
    // Set secure cookie flags
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

/**
 * Check if the user is authenticated
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Require user login, redirecting to login.php if not authenticated
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: /smart-expense-tracker/login.php");
        exit;
    }
}

/**
 * Require admin access level, redirecting to dashboard or login if not authorized
 */
function require_admin() {
    require_login();
    if ($_SESSION['user_role'] !== 'admin') {
        header("Location: /smart-expense-tracker/dashboard.php?error=unauthorized");
        exit;
    }
}

/**
 * Sanitize variables for HTML output to prevent Cross-Site Scripting (XSS)
 */
function h($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency outputs
 */
function format_amount($amount) {
    return '$' . number_format((float)$amount, 2);
}

/**
 * Generate CSRF token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validate_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Add a user notification
 */
function add_notification($pdo, $user_id, $message, $type = 'general') {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $message, $type]);
    } catch (PDOException $e) {
        // Fail silently or log
    }
}
?>
