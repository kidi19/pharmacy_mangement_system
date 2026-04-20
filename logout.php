<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    // Log the logout
    logActivity($conn, $_SESSION['user_id'], 'Logout', 'user', $_SESSION['user_id'], 'User logged out');
    
    // Destroy session
    session_unset();
    session_destroy();
    
    // Clear remember me cookie
    if (isset($_COOKIE['remember_user'])) {
        setcookie('remember_user', '', time() - 3600, '/');
    }
}

// Redirect to login page
header("Location: index.php");
exit();
?>
