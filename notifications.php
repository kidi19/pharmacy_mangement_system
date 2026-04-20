<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Handle notification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'mark_read' && isset($_POST['id'])) {
            $id = intval($_POST['id']);
            $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $id");
        } elseif ($_POST['action'] === 'delete' && isset $_POST['id'])) {
            $id = intval($_POST['id']);
            $conn->query("DELETE FROM notifications WHERE id = $id");
        } elseif ($_POST['action'] === 'mark_all_read') {
            $conn->query("UPDATE notifications SET is_read = 1");
        }
    }
    header("Location: notifications.php");
    exit();
}

// Get all notifications
$notifications = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 50");

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4 fade-in">
        <div class="col-md-8">
            <h1 class="section-title">
                <i class="bi bi-bell me-2"></i>Notifications
            </h1>
        </div>
        <div class="col-md-4 text-end">
            <form method="POST" style="display: inline;">
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-outline-gradient">
                    <i class="bi bi-check-all me-2"></i>Mark All Read
                </button>
            </form>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <?php if ($notifications->num_rows > 0): ?>
                <?php while ($notif = $notifications->fetch_assoc()):
                    $typeIcons = [
                        'low_stock' => 'exclamation-triangle',
                        'expiry_warning' => 'calendar-x',
                        'sales_milestone' => 'trophy',
                        'system_alert' => 'info-circle'
                    ];
                    $icon = $typeIcons[$notif['type']] ?? 'bell';
                ?>
                <div class="card-premium mb-3 fade-in <?php echo $notif['is_read'] ? 'opacity-75' : ''; ?>">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-<?php echo $icon; ?> fs-4 me-3 text-primary"></i>
                                    <div>
                                        <h5 class="mb-0"><?php echo htmlspecialchars($notif['title']); ?></h5>
                                        <small class="text-muted">
                                            <?php echo date('M d, Y - h:i A', strtotime($notif['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                                <p class="mb-0 ms-5"><?php echo htmlspecialchars($notif['message']); ?></p>
                            </div>
                            <div class="ms-3">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $notif['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
            <div class="card-premium">
                <div class="card-body text-center py-5">
                    <i class="bi bi-bell-slash display-1 text-muted"></i>
                    <p class="text-muted mt-3">No notifications</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
