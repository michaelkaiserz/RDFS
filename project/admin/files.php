<?php
$pageTitle = 'Manage Files';
require_once 'admin_header.php';

// Fetch all files with their owner's username
$stmt = $pdo->query(
    "SELECT f.id, f.filename, f.size, f.status, f.upload_date, u.username as owner_username
     FROM files f
     JOIN users u ON f.owner_id = u.id
     ORDER BY f.upload_date DESC"
);
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<div class="container mt-4">
    <h3>Manage All Files</h3>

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
                            <th>Filename</th>
                            <th>Owner</th>
                            <th>Size</th>
                            <th>Status</th>
                            <th>Uploaded</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($files as $file): ?>
                            <tr>
                                <td><?php echo e($file['id']); ?></td>
                                <td class="text-break"><?php echo e($file['filename']); ?></td>
                                <td><?php echo e($file['owner_username']); ?></td>
                                <td><?php echo format_bytes($file['size']); ?></td>
                                <td>
                                    <span class="badge bg-<?php
                                        if ($file['status'] === 'public') echo 'success';
                                        elseif ($file['status'] === 'private') echo 'secondary';
                                        else echo 'warning';
                                    ?>">
                                        <?php echo e(ucfirst($file['status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($file['upload_date'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-danger admin-action-btn"
                                            data-action="admin_delete_file"
                                            data-file-id="<?php echo $file['id']; ?>"
                                            data-confirm="Are you sure you want to permanently delete this file? This action is irreversible and will affect the user's storage quota.">
                                        Delete
                                    </button>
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