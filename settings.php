<?php
require_once 'includes/auth_session.php';
require_once 'includes/db_connect.php';
require_once 'includes/functions.php';

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'update_profile') {
            $fullName = sanitizeInput($_POST['full_name']);
            $email = sanitizeInput($_POST['email']);
            $theme = sanitizeInput($_POST['theme_preference']);
            
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, theme_preference = ? WHERE id = ?");
            $stmt->bind_param("sssi", $fullName, $email, $theme, $userId);
            
            if ($stmt->execute()) {
                $_SESSION['full_name'] = $fullName;
                setToast('success', 'Profile updated successfully!');
            } else {
                setToast('error', 'Error updating profile.');
            }
            $stmt->close();
        } elseif ($_POST['action'] === 'change_password') {
            $currentPassword = $_POST['current_password'];
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];
            
            // Verify current password
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            
            if (password_verify($currentPassword, $result['password'])) {
                if ($newPassword === $confirmPassword) {
                    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $updateStmt->bind_param("si", $hashedPassword, $userId);
                    
                    if ($updateStmt->execute()) {
                        logActivity($conn, $userId, 'Change Password', 'user', $userId, 'Password changed');
                        setToast('success', 'Password changed successfully!');
                    } else {
                        setToast('error', 'Error changing password.');
                    }
                    $updateStmt->close();
                } else {
                    setToast('error', 'New passwords do not match.');
                }
            } else {
                setToast('error', 'Current password is incorrect.');
            }
            $stmt->close();
        }
    }
    header("Location: settings.php");
    exit();
}

// Get user data
$user = $conn->query("SELECT * FROM users WHERE id = $userId")->fetch_assoc();

include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row mb-4 fade-in">
        <div class="col-12">
            <h1 class="section-title">
                <i class="bi bi-gear me-2"></i>Settings
            </h1>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Profile Settings -->
        <div class="col-lg-6">
            <div class="card-premium fade-in">
                <div class="card-gradient-header">
                    <i class="bi bi-person me-2"></i>Profile Settings
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                            <small class="text-muted">Username cannot be changed</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Theme Preference</label>
                            <select name="theme_preference" class="form-select">
                                <option value="light" <?php echo $user['theme_preference'] == 'light' ? 'selected' : ''; ?>>Light</option>
                                <option value="dark" <?php echo $user['theme_preference'] == 'dark' ? 'selected' : ''; ?>>Dark</option>
                                <option value="auto" <?php echo $user['theme_preference'] == 'auto' ? 'selected' : ''; ?>>Auto</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-gradient">
                            <i class="bi bi-save me-2"></i>Save Changes
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="col-lg-6">
            <div class="card-premium fade-in">
                <div class="card-gradient-header">
                    <i class="bi bi-shield-lock me-2"></i>Change Password
                </div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" 
                                   minlength="6" required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" 
                                   minlength="6" required>
                        </div>
                        
                        <button type="submit" class="btn btn-gradient">
                            <i class="bi bi-key me-2"></i>Change Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
