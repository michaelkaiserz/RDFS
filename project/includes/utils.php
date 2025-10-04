<?php
// This file requires config.php to be included first, as it uses $pdo and BASE_URL.

/**
 * Checks if a user is currently logged in.
 *
 * @return bool True if logged in, false otherwise.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * If the user is not logged in, redirect them to the login page.
 */
function require_login() {
    if (!is_logged_in()) {
        redirect('/auth/login.php');
    }
}

/**
 * Redirects the user to a given path within the application.
 *
 * @param string $path The path to redirect to (e.g., '/dashboard/index.php').
 */
function redirect($path) {
    // Ensure the config file is loaded for BASE_URL. If not, this might fail silently.
    if (!defined('BASE_URL')) {
        // Fallback or error
        die("BASE_URL is not defined. Please include config.php.");
    }
    header("Location: " . BASE_URL . $path);
    exit();
}

/**
 * Generates a hidden HTML input field with the CSRF token.
 *
 * @return string The HTML input field.
 */
function csrf_input() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}

/**
 * Verifies the submitted CSRF token from a POST request. Dies if the token is invalid.
 */
function verify_csrf_token() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        // In a real app, you might want to show a user-friendly error page.
        die('CSRF token validation failed. Please try again.');
    }
}

/**
 * Formats a file size in bytes into a human-readable string.
 *
 * @param int $bytes The file size in bytes.
 * @param int $precision The number of decimal places.
 * @return string The formatted size (e.g., "1.23 MB").
 */
function format_bytes($bytes, $precision = 2) {
    if ($bytes === null || $bytes < 0) {
        return '0 B';
    }
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

/**
 * Sanitizes output to prevent XSS attacks. A shorthand for htmlspecialchars.
 *
 * @param string|null $data The data to sanitize.
 * @return string The sanitized data.
 */
function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}
?>