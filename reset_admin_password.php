<?php
/**
 * Admin Password Reset Utility
 * This script allows you to reset the admin password
 */

require_once 'includes/db_connect.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($newPassword) || empty($confirmPassword)) {
        $message = 'Please fill in all fields';
        $messageType = 'danger';
    } elseif ($newPassword !== $confirmPassword) {
        $message = 'Passwords do not match';
        $messageType = 'danger';
    } else {
        // Hash the new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Update admin password
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
        $stmt->bind_param("s", $hashedPassword);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $message = "Admin password has been successfully reset to: " . htmlspecialchars($newPassword);
                $messageType = 'success';
            } else {
                $message = 'Admin user not found in database';
                $messageType = 'warning';
            }
        } else {
            $message = 'Error updating password: ' . $conn->error;
            $messageType = 'danger';
        }
        
        $stmt->close();
    }
}

// Check current admin user
$stmt = $conn->prepare("SELECT username, full_name, email, created_at FROM users WHERE username = 'admin'");
$stmt->execute();
$result = $stmt->get_result();
$adminUser = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Password - Pharmacy System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
        }
        .reset-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 2rem;
            max-width: 500px;
            width: 100%;
        }
        .reset-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .reset-header i {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        .btn-reset {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 0.75rem;
            font-weight: 600;
        }
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .info-box {
            background: #f8f9fa;
            border-radius: 0.5rem;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="reset-card">
        <div class="reset-header">
            <i class="bi bi-shield-lock"></i>
            <h2>Admin Password Reset</h2>
            <p class="text-muted">Reset your admin password</p>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($adminUser): ?>
        <div class="info-box">
            <h6><i class="bi bi-info-circle me-2"></i>Current Admin User Info</h6>
            <p class="mb-1"><strong>Username:</strong> <?php echo htmlspecialchars($adminUser['username']); ?></p>
            <p class="mb-1"><strong>Full Name:</strong> <?php echo htmlspecialchars($adminUser['full_name']); ?></p>
            <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($adminUser['email']); ?></p>
            <p class="mb-0"><strong>Created:</strong> <?php echo htmlspecialchars($adminUser['created_at']); ?></p>
        </div>
        <?php else: ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Admin user not found in database! Please check your database connection.
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-key me-2"></i>New Password</label>
                <input type="password" name="new_password" class="form-control" required 
                       minlength="6" placeholder="Enter new password">
                <small class="text-muted">Minimum 6 characters</small>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-key-fill me-2"></i>Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required 
                       minlength="6" placeholder="Confirm new password">
            </div>

            <button type="submit" class="btn btn-reset w-100">
                <i class="bi bi-arrow-repeat me-2"></i>Reset Password
            </button>
        </form>

        <div class="text-center mt-3">
            <a href="index.php" class="text-decoration-none">
                <i class="bi bi-arrow-left me-2"></i>Back to Login
            </a>
        </div>

        <div class="alert alert-info mt-3 mb-0">
            <small>
                <i class="bi bi-lightbulb me-2"></i>
                <strong>Default credentials:</strong><br>
                Username: admin<br>
                Password: admin123
            </small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
