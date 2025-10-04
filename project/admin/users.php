<?php
$pageTitle = 'Manage Users';
require_once 'admin_header.php';

// Fetch all users with their role names
$stmt = $pdo->query(
    "SELECT u.id, u.username, u.email, u.status, u.storage_used, u.created_at, u.role_id, r.name as role_name
     FROM users u
     JOIN roles r ON u.role_id = r.id
     ORDER BY u.created_at DESC"
);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all roles for the dropdown
$all_roles = Role::getAllRoles($pdo);

?>

<div class="container mt-4">
    <h3>Manage Users</h3>

    <!-- This will be used for action results -->
    <div id="action-status-message"></div>
    <form class="d-none"><?php echo csrf_input(); ?></form>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Storage Used</th>
                            <th>Status</th>
                            <th>Member Since</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo e($user['id']); ?></td>
                                <td><?php echo e($user['username']); ?></td>
                                <td><?php echo e($user['email']); ?></td>
                                <td>
                                    <select class="form-select form-select-sm admin-action-select"
                                            data-action="change_role"
                                            data-user-id="<?php echo e($user['id']); ?>"
                                            <?php echo ($user['id'] === $current_user_obj->get('id')) ? 'disabled' : ''; ?>>
                                        <?php foreach ($all_roles as $role): ?>
                                            <option value="<?php echo e($role['id']); ?>" <?php echo ($role['id'] === $user['role_id']) ? 'selected' : ''; ?>>
                                                <?php echo e($role['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><?php echo format_bytes($user['storage_used']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'danger'; ?>">
                                        <?php echo e(ucfirst($user['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['id'] !== $current_user_obj->get('id')): // Admins can't ban themselves ?>
                                        <button class="btn btn-sm btn-warning admin-action-btn"
                                                data-action="toggle_ban"
                                                data-user-id="<?php echo $user['id']; ?>"
                                                data-current-status="<?php echo $user['status']; ?>">
                                            <?php echo $user['status'] === 'active' ? 'Ban' : 'Unban'; ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<?php include '../includes/footer.php'; ?>