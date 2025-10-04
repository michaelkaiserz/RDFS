<?php
$pageTitle = 'Admin Dashboard';
require_once 'admin_header.php';

// --- Fetch Admin Dashboard Stats ---

// 1. Total Users
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

// 2. Total Files
$total_files = $pdo->query("SELECT COUNT(*) FROM files WHERE status != 'trash'")->fetchColumn();

// 3. Total Storage Used
$total_storage_used = $pdo->query("SELECT SUM(storage_used) FROM users")->fetchColumn();

// 4. Total Downloads
$total_downloads = $pdo->query("SELECT SUM(downloads) FROM shares")->fetchColumn();

?>

<div class="container mt-4">
    <h3>System Overview</h3>
    <div class="row mt-4">
        <!-- Total Users Card -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-primary h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Users</h5>
                            <p class="card-text fs-4"><?php echo e($total_users); ?></p>
                        </div>
                        <i class="fas fa-users fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Files Card -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-info h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Files</h5>
                            <p class="card-text fs-4"><?php echo e($total_files); ?></p>
                        </div>
                        <i class="fas fa-file-alt fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Storage Used Card -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-warning h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Storage Used</h5>
                            <p class="card-text fs-4"><?php echo format_bytes($total_storage_used); ?></p>
                        </div>
                        <i class="fas fa-hdd fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Downloads Card -->
        <div class="col-md-3 mb-4">
            <div class="card text-white bg-success h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title">Total Downloads</h5>
                            <p class="card-text fs-4"><?php echo e($total_downloads ?? 0); ?></p>
                        </div>
                        <i class="fas fa-download fa-3x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>