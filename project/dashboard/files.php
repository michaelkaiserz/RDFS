<?php
require_once '../config.php';
require_once '../includes/utils.php';

require_login();

$user_id = $_SESSION['user_id'];
$current_user = get_user_by_id($pdo, $user_id);

// Handle view (e.g., 'all' or 'trash')
$view = $_GET['view'] ?? 'all';
$pageTitle = 'My Files';
$sql_status_filter = "status != 'trash'";

if ($view === 'trash') {
    $pageTitle = 'Trash';
    $sql_status_filter = "status = 'trash'";
}

// Fetch user's files based on the view
$stmt = $pdo->prepare("SELECT * FROM files WHERE owner_id = ? AND {$sql_status_filter} ORDER BY upload_date DESC");
$stmt->execute([$user_id]);
$files = $stmt->fetchAll(PDO::FETCH_ASSOC);

function is_image($mime_type) {
    return str_starts_with($mime_type, 'image/');
}

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><?php echo e($pageTitle); ?></h2>
        <div>
            <a href="?view=all" class="btn btn-outline-primary <?php echo $view === 'all' ? 'active' : ''; ?>">My Files</a>
            <a href="?view=trash" class="btn btn-outline-secondary <?php echo $view === 'trash' ? 'active' : ''; ?>">Trash</a>
        </div>
    </div>

    <!-- This will be used for action results -->
    <div id="action-status-message"></div>

    <!-- Hidden form to provide CSRF token to JS -->
    <form class="d-none"><?php echo csrf_input(); ?></form>

    <div class="card">
        <div class="card-body">
            <?php if (empty($files)): ?>
                <p class="text-center text-muted">You have no files in this view.</p>
                <?php if ($view === 'all'): ?>
                    <div class="text-center">
                        <a href="upload.php" class="btn btn-primary">Upload Your First File</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 5%;"></th>
                                <th scope="col">Name</th>
                                <th scope="col">Size</th>
                                <th scope="col">Status</th>
                                <th scope="col">Uploaded</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($files as $file): ?>
                                <tr>
                                    <td>
                                        <?php if (is_image($file['mime_type']) && $file['status'] !== 'trash'): ?>
                                            <a href="../uploads/<?php echo e($file['storage_path']); ?>" target="_blank">
                                                <img src="../uploads/<?php echo e($file['storage_path']); ?>" alt="thumbnail" class="preview-thumbnail rounded">
                                            </a>
                                        <?php else: ?>
                                            <i class="fas fa-file fa-2x text-muted"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-break"><?php echo e($file['filename']); ?></td>
                                    <td><?php echo format_bytes($file['size']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $file['status'] === 'public' ? 'success' : 'secondary'; ?>">
                                            <?php echo e(ucfirst($file['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($file['upload_date'])); ?></td>
                                    <td>
                                        <?php if ($view === 'all'): ?>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-secondary file-action-btn" data-action="share" data-file-id="<?php echo $file['id']; ?>" title="Create Share Link">
                                                    <i class="fas fa-share-alt"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-info file-action-btn" data-action="toggle_status" data-file-id="<?php echo $file['id']; ?>" title="Toggle Private/Public">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger file-action-btn" data-action="delete" data-file-id="<?php echo $file['id']; ?>" title="Move to Trash">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        <?php else: // Trash view actions ?>
                                            <div class="btn-group">
                                                <button class="btn btn-sm btn-outline-success file-action-btn" data-action="restore" data-file-id="<?php echo $file['id']; ?>" title="Restore File">
                                                    <i class="fas fa-trash-restore"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger file-action-btn" data-action="delete_permanent" data-file-id="<?php echo $file['id']; ?>" data-confirm="Are you sure you want to permanently delete this file? This cannot be undone." title="Delete Permanently">
                                                    <i class="fas fa-times-circle"></i>
                                                </button>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="../assets/js/files.js"></script>
<?php include '../includes/footer.php'; ?>