<?php
/**
 * Authentication Session Handler
 * Protects pages and validates user sessions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

// Session timeout (30 minutes of inactivity)
$timeout_duration = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout_duration) {
    session_unset();
    session_destroy();
    header("Location: index.php?timeout=1");
    exit();
}

// Update last activity time
$_SESSION['last_activity'] = time();

// Get user data from session
$userId = $_SESSION['user_id'];
$username = $_SESSION['username'];
$userRole = $_SESSION['role'] ?? 'pharmacist';
$userFullName = $_SESSION['full_name'] ?? $username;
?>
