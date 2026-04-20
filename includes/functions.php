<?php
/**
 * Utility Functions
 * Helper functions for the pharmacy management system
 */

/**
 * Generate unique transaction ID
 */
function generateTransactionID() {
    return 'TXN' . date('Ymd') . rand(1000, 9999);
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Calculate days until expiry
 */
function daysUntilExpiry($expiryDate) {
    $today = new DateTime();
    $expiry = new DateTime($expiryDate);
    $interval = $today->diff($expiry);
    return $interval->days * ($interval->invert ? -1 : 1);
}

/**
 * Get expiry status class
 */
function getExpiryStatusClass($expiryDate) {
    $days = daysUntilExpiry($expiryDate);
    if ($days < 0) return 'expired';
    if ($days <= 7) return 'expiry-critical';
    if ($days <= 30) return 'expiry-warning';
    return 'expiry-good';
}

/**
 * Get stock status class
 */
function getStockStatusClass($quantity, $reorderLevel = 10) {
    if ($quantity == 0) return 'stock-out';
    if ($quantity < $reorderLevel) return 'stock-critical';
    if ($quantity < $reorderLevel * 3) return 'stock-warning';
    return 'stock-good';
}

/**
 * Log user activity
 */
function logActivity($conn, $userId, $action, $entityType = null, $entityId = null, $details = null) {
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississ", $userId, $action, $entityType, $entityId, $details, $ipAddress);
    $stmt->execute();
    $stmt->close();
}

/**
 * Create notification
 */
function createNotification($conn, $type, $title, $message, $relatedId = null) {
    $stmt = $conn->prepare("INSERT INTO notifications (type, title, message, related_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sssi", $type, $title, $message, $relatedId);
    $stmt->execute();
    $stmt->close();
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE is_read = 0");
    $row = $result->fetch_assoc();
    return $row['count'];
}

/**
 * Sanitize input
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Show toast notification (used in session)
 */
function setToast($type, $message) {
    $_SESSION['toast'] = [
        'type' => $type, // success, error, warning, info
        'message' => $message
    ];
}

/**
 * Get and clear toast notification
 */
function getToast() {
    if (isset($_SESSION['toast'])) {
        $toast = $_SESSION['toast'];
        unset($_SESSION['toast']);
        return $toast;
    }
    return null;
}
?>
