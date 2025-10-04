<?php
require_once '../config.php';
require_once '../includes/utils.php';

require_login();

$user_id = $_SESSION['user_id'];
$current_user = get_user_by_id($pdo, $user_id);

$errors = [];
$success_message = '';

// Handle password change request
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    verify_csrf_token();

    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_new_password = $_POST['confirm_new_password'];

    // 1. Verify current password
    if (!password_verify($current_password, $current_user['password_hash'])) {
        $errors[] = 'Your current password is incorrect.';
    }

    // 2. Validate new password
    if (empty($new_password) || strlen($new_password) < 8) {
        $errors[] = 'New password must be at least 8 characters long.';
    } elseif ($new_password !== $confirm_new_password) {
        $errors[] = 'New passwords do not match.';
    }

    // 3. Update password if no errors
    if (empty($errors)) {
        $new_password_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        if ($stmt->execute([$new_password_hash, $user_id])) {
            $success_message = 'Your password has been updated successfully!';
        } else {
            $errors[] = 'Failed to update password. Please try again.';
        }
    }
}


$pageTitle = 'My Profile';
include '../includes/header.php';
?>

<div class="container mt-4">
    <h2>My Profile</h2>
    <p>Manage your account settings and personal information.</p>

    <div class="row">
        <!-- Profile Information -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4>Account Information</h4>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <strong>Username:</strong>
                            <span><?php echo e($current_user['username']); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <strong>Email:</strong>
                            <span><?php echo e($current_user['email']); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <strong>Current Plan:</strong>
                            <span><?php echo e($current_user['plan_name']); ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <strong>Storage Used:</strong>
                            <span><?php echo format_bytes($current_user['storage_used']); ?> / <?php echo e($current_user['storage_limit_gb']); ?> GB</span>
                        </li>
                         <li class="list-group-item d-flex justify-content-between align-items-center">
                            <strong>Member Since:</strong>
                            <span><?php echo date('M d, Y', strtotime($current_user['created_at'])); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Change Password -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h4>Change Password</h4>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <?php foreach ($errors as $error): ?>
                                <p class="mb-0"><?php echo e($error); ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($success_message): ?>
                        <div class="alert alert-success">
                            <?php echo e($success_message); ?>
                        </div>
                    <?php endif; ?>

                    <form action="profile.php" method="POST">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="change_password" value="1">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_new_password" class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>