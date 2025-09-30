<?php
require_once '../config.php';
require_once '../includes/utils.php';

require_login();

$user_id = $_SESSION['user_id'];
$current_user = get_user_by_id($pdo, $user_id);

// --- Fetch Dashboard Stats ---

// 1. Total Files
$stmt = $pdo->prepare("SELECT COUNT(*) FROM files WHERE owner_id = ? AND status != 'trash'");
$stmt->execute([$user_id]);
$total_files = $stmt->fetchColumn();

// 2. Storage Used (already in $current_user['storage_used'])
$storage_used = $current_user['storage_used'];
$storage_limit_bytes = $current_user['storage_limit_gb'] * 1024 * 1024 * 1024;
$storage_percentage = ($storage_limit_bytes > 0) ? ($storage_used / $storage_limit_bytes) * 100 : 0;

// 3. Total Downloads
$stmt = $pdo->prepare(
    "SELECT SUM(s.downloads)
     FROM shares s
     JOIN files f ON s.file_id = f.id
     WHERE f.owner_id = ?"
);
$stmt->execute([$user_id]);
$total_downloads = $stmt->fetchColumn() ?? 0;


$pageTitle = 'Dashboard';
include '../includes/header.php';
?>

<div class="container mt-4">
    <h2 class="mb-4">Welcome, <?php echo e($current_user['username']); ?>!</h2>

    <div class="row">
        <!-- Total Files Card -->
        <div class="col-md-4 mb-4">
            <div class="card text-center h-100">
                <div class="card-body">
                    <i class="fas fa-file fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Total Files</h5>
                    <p class="card-text fs-4"><?php echo e($total_files); ?></p>
                </div>
            </div>
        </div>

        <!-- Total Downloads Card -->
        <div class="col-md-4 mb-4">
            <div class="card text-center h-100">
                <div class="card-body">
                    <i class="fas fa-download fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Total Downloads</h5>
                    <p class="card-text fs-4"><?php echo e($total_downloads); ?></p>
                </div>
            </div>
        </div>

        <!-- Used Storage Card -->
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title text-center">Storage Usage</h5>
                    <p class="text-center text-muted"><?php echo e($current_user['plan_name']); ?> Plan</p>
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar" role="progressbar" style="width: <?php echo round($storage_percentage, 2); ?>%;" aria-valuenow="<?php echo round($storage_percentage, 2); ?>" aria-valuemin="0" aria-valuemax="100">
                            <?php echo round($storage_percentage, 1); ?>%
                        </div>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span><?php echo format_bytes($storage_used); ?></span>
                        <span><?php echo e($current_user['storage_limit_gb']); ?> GB</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4">
        <h4>Quick Actions</h4>
        <a href="upload.php" class="btn btn-primary"><i class="fas fa-upload"></i> Upload a New File</a>
        <a href="files.php" class="btn btn-secondary"><i class="fas fa-folder-open"></i> Manage My Files</a>
    </div>

</div>

<?php include '../includes/footer.php'; ?>