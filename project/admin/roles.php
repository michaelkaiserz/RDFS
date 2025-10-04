<?php
$pageTitle = 'Manage Roles';
require_once 'admin_header.php';

// Fetch all roles from the database
$roles = Role::getAllRoles($pdo);

?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Manage Roles</h3>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#roleModal" data-action="add">
            <i class="fas fa-plus"></i> Add New Role
        </button>
    </div>

    <div id="action-status-message"></div>
    <form class="d-none"><?php echo csrf_input(); ?></form>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Role Name</th>
                            <th>Storage Limit</th>
                            <th>Max Upload Size</th>
                            <th>Is Admin?</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roles as $role): ?>
                            <tr id="role-row-<?php echo e($role['id']); ?>">
                                <td><?php echo e($role['id']); ?></td>
                                <td><?php echo e($role['name']); ?></td>
                                <td><?php echo e($role['storage_limit_gb']); ?> GB</td>
                                <td><?php echo e($role['max_upload_size_mb']); ?> MB</td>
                                <td>
                                    <span class="badge bg-<?php echo $role['is_admin'] ? 'primary' : 'secondary'; ?>">
                                        <?php echo $role['is_admin'] ? 'Yes' : 'No'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-primary admin-action-btn edit-role-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#roleModal"
                                            data-action="edit"
                                            data-role-id="<?php echo e($role['id']); ?>"
                                            data-role-name="<?php echo e($role['name']); ?>"
                                            data-storage-limit="<?php echo e($role['storage_limit_gb']); ?>"
                                            data-upload-size="<?php echo e($role['max_upload_size_mb']); ?>"
                                            data-is-admin="<?php echo e($role['is_admin']); ?>">
                                        Edit
                                    </button>
                                    <?php if ($role['id'] > 3): // Prevent deleting the 3 core roles ?>
                                    <button class="btn btn-sm btn-danger admin-action-btn"
                                            data-action="delete_role"
                                            data-role-id="<?php echo e($role['id']); ?>"
                                            data-confirm="Are you sure you want to delete this role? This cannot be undone.">
                                        Delete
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

<!-- Role Modal (for Add/Edit) -->
<div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="roleModalLabel">Add New Role</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="roleForm">
                    <input type="hidden" id="roleId" name="role_id">
                    <div class="mb-3">
                        <label for="roleName" class="form-label">Role Name</label>
                        <input type="text" class="form-control" id="roleName" name="role_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="storageLimit" class="form-label">Storage Limit (GB)</label>
                        <input type="number" class="form-control" id="storageLimit" name="storage_limit_gb" required>
                    </div>
                    <div class="mb-3">
                        <label for="uploadSize" class="form-label">Max Upload Size (MB)</label>
                        <input type="number" class="form-control" id="uploadSize" name="max_upload_size_mb" required>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="isAdmin" name="is_admin">
                        <label class="form-check-label" for="isAdmin">
                            Is Administrator Role?
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="saveRoleBtn">Save Role</button>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/admin.js"></script>
<?php include '../includes/footer.php'; ?>