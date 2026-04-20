<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/functions.php';

// Get notification count if user is logged in
$notificationCount = 0;
if (isset($_SESSION['user_id'])) {
    $notificationCount = getUnreadNotificationCount($conn);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Chart.js for analytics -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php if (isset($_SESSION['user_id'])): ?>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-premium fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-capsule-pill gradient-text"></i>
                <span class="brand-text">PharmaSys</span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="inventory.php">
                            <i class="bi bi-box-seam"></i> Inventory
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pos.php">
                            <i class="bi bi-cart3"></i> POS
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="bi bi-graph-up"></i> Reports
                        </a>
                    </li>
                    
                    <!-- Dark Mode Toggle -->
                    <li class="nav-item">
                        <button class="btn btn-icon theme-toggle" id="themeToggle" title="Toggle Dark Mode">
                            <i class="bi bi-moon-stars"></i>
                        </button>
                    </li>
                    
                    <!-- Notifications -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-bell"></i>
                            <?php if ($notificationCount > 0): ?>
                            <span class="notification-badge"><?php echo $notificationCount > 9 ? '9+' : $notificationCount; ?></span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end notification-dropdown">
                            <li class="dropdown-header">
                                <strong>Notifications</strong>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <?php
                            $notifQuery = $conn->query("SELECT * FROM notifications WHERE is_read = 0 ORDER BY created_at DESC LIMIT 5");
                            if ($notifQuery->num_rows > 0):
                                while($notif = $notifQuery->fetch_assoc()):
                            ?>
                            <li>
                                <a class="dropdown-item notification-item" href="notifications.php">
                                    <div class="notification-content">
                                        <strong><?php echo htmlspecialchars($notif['title']); ?></strong>
                                        <p class="mb-0 small"><?php echo htmlspecialchars($notif['message']); ?></p>
                                        <span class="text-muted small"><?php echo date('M d, H:i', strtotime($notif['created_at'])); ?></span>
                                    </div>
                                </a>
                            </li>
                            <?php endwhile; else: ?>
                            <li>
                                <span class="dropdown-item text-muted">No new notifications</span>
                            </li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-center" href="notifications.php">View All</a></li>
                        </ul>
                    </li>
                    
                    <!-- User Profile Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle user-dropdown" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($userFullName ?? $username, 0, 1)); ?>
                            </div>
                            <span class="user-name"><?php echo htmlspecialchars($userFullName ?? $username); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="dropdown-header">
                                <div class="user-info">
                                    <strong><?php echo htmlspecialchars($userFullName ?? $username); ?></strong>
                                    <small class="text-muted"><?php echo ucfirst($userRole ?? 'User'); ?></small>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear"></i> Settings</a></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    <!-- Spacer for fixed navbar -->
    <div style="height: 70px;"></div>
    <?php endif; ?>
    
    <!-- Toast Notification Container -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <?php
        $toast = getToast();
        if ($toast):
        ?>
        <div class="toast show toast-<?php echo $toast['type']; ?>" role="alert">
            <div class="toast-header">
                <i class="bi bi-<?php echo $toast['type'] == 'success' ? 'check-circle' : ($toast['type'] == 'error' ? 'x-circle' : 'info-circle'); ?> me-2"></i>
                <strong class="me-auto"><?php echo ucfirst($toast['type']); ?></strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                <?php echo htmlspecialchars($toast['message']); ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Main Content Wrapper -->
    <div class="content-wrapper">
