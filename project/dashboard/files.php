<?php
require_once '../config.php';
require_once '../includes/utils.php';

require_login();

$user_id = $_SESSION['user_id'];

// --- Breadcrumb Logic ---
function get_breadcrumbs($pdo, $folder_id) {
    $breadcrumbs = [];
    $current_id = $folder_id;
    while ($current_id !== null) {
        $stmt = $pdo->prepare("SELECT id, filename, parent_id FROM files WHERE id = ? AND is_folder = 1");
        $stmt->execute([$current_id]);
        $folder = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($folder) {
            array_unshift($breadcrumbs, $folder);
            $current_id = $folder['parent_id'];
        } else {
            $current_id = null; // Break loop if folder not found
        }
    }
    return $breadcrumbs;
}

// --- Folder & View Logic ---
$folder_id = isset($_GET['folder_id']) ? (int)$_GET['folder_id'] : null;
$view = $_GET['view'] ?? 'all';

if ($folder_id) {
    $view = 'all'; // If browsing a folder, we are in the 'all' files view context
}

// Determine page title and fetch files based on view
if ($view === 'favorites') {
    $pageTitle = 'Favorites';
    $files = File::getFavorites($pdo, $user_id);
    $breadcrumbs = [];
} elseif ($view === 'trash') {
    $pageTitle = 'Trash';
    $sql_status_filter = "status = 'trash'";
    $files = File::getUserFiles($pdo, $user_id, null, $sql_status_filter); // Trash is a flat list for now
    $breadcrumbs = [];
} else { // 'all' view, which is the folder browser
    $pageTitle = 'My Files';
    $sql_status_filter = "status != 'trash'";
    $files = File::getUserFiles($pdo, $user_id, $folder_id, $sql_status_filter);
    $breadcrumbs = get_breadcrumbs($pdo, $folder_id);
}

function is_image($mime_type) {
    return str_starts_with($mime_type, 'image/');
}

include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-3">
            <!-- Sidebar Navigation -->
            <div class="list-group mb-4">
                <a href="files.php" class="list-group-item list-group-item-action <?php echo ($view === 'all') ? 'active' : ''; ?>">
                    <i class="fas fa-folder me-2"></i> My Files
                </a>
                <a href="files.php?view=favorites" class="list-group-item list-group-item-action <?php echo ($view === 'favorites') ? 'active' : ''; ?>">
                    <i class="fas fa-star me-2"></i> Favorites
                </a>
                <a href="files.php?view=trash" class="list-group-item list-group-item-action <?php echo ($view === 'trash') ? 'active' : ''; ?>">
                    <i class="fas fa-trash me-2"></i> Trash
                </a>
            </div>
        </div>

        <div class="col-md-9">
            <!-- Main Content -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="mb-0"><?php echo e($pageTitle); ?></h2>
                <div>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#createFolderModal">
                        <i class="fas fa-folder-plus"></i> Create Folder
                    </button>
                    <a href="upload.php" class="btn btn-primary"><i class="fas fa-upload"></i> Upload File</a>
                </div>
            </div>

            <!-- Breadcrumbs and View Switcher -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-light rounded-3 p-2 mb-0">
                        <li class="breadcrumb-item"><a href="files.php"><i class="fas fa-home"></i> Root</a></li>
                        <?php foreach ($breadcrumbs as $crumb): ?>
                            <?php if ($crumb['id'] != $folder_id): ?>
                                <li class="breadcrumb-item"><a href="files.php?folder_id=<?php echo $crumb['id']; ?>"><?php echo e($crumb['filename']); ?></a></li>
                            <?php else: ?>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo e($crumb['filename']); ?></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </nav>
                <div class="btn-group" role="group" aria-label="View switch">
                    <button type="button" class="btn btn-outline-secondary active" id="list-view-btn" title="List View"><i class="fas fa-list"></i></button>
                    <button type="button" class="btn btn-outline-secondary" id="grid-view-btn" title="Grid View"><i class="fas fa-th-large"></i></button>
                </div>
            </div>

            <!-- This will be used for action results -->
            <div id="action-status-message"></div>
            <form class="d-none"><?php echo csrf_input(); ?></form>

            <div class="card">
                <div class="card-body">
                    <?php if (empty($files)): ?>
                        <p class="text-center text-muted">This folder is empty.</p>
                    <?php else: ?>
                        <!-- List View -->
                        <div id="list-view" class="view-container">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th scope="col" style="width: 1%;"><input class="form-check-input" type="checkbox" id="selectAllCheckbox"></th>
                                            <th scope="col">Name</th>
                                            <th scope="col">Size</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Uploaded</th>
                                            <th scope="col">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($files as $file): ?>
                                            <tr class="file-item" data-file-id="<?php echo $file['id']; ?>">
                                                <td>
                                                    <input class="form-check-input file-checkbox" type="checkbox" value="<?php echo $file['id']; ?>">
                                                </td>
                                                <td class="text-break">
                                                    <a href="#" class="text-warning me-2 favorite-btn" data-file-id="<?php echo $file['id']; ?>" title="Toggle Favorite">
                                                        <i class="<?php echo $file['is_favorited'] ? 'fas' : 'far'; ?> fa-star"></i>
                                                    </a>
                                                    <?php if ($file['is_folder']): ?>
                                                        <a href="files.php?folder_id=<?php echo $file['id']; ?>" class="text-decoration-none">
                                                            <i class="fas fa-folder fa-lg text-warning me-2"></i><?php echo e($file['filename']); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <i class="fas fa-file fa-lg text-muted me-2"></i><?php echo e($file['filename']); ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $file['is_folder'] ? '—' : format_bytes($file['size']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $file['status'] === 'public' ? 'success' : 'secondary'; ?>">
                                                        <?php echo e(ucfirst($file['status'])); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($file['upload_date'])); ?></td>
                                                <td>
                                                    <div class="btn-group">
                                                         <button class="btn btn-sm btn-outline-secondary share-btn" data-bs-toggle="modal" data-bs-target="#shareModal" data-file-id="<?php echo $file['id']; ?>" title="Create Share Link" <?php echo $file['is_folder'] ? 'disabled' : ''; ?>>
                                                            <i class="fas fa-share-alt"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-info file-action-btn" data-action="toggle_status" data-file-id="<?php echo $file['id']; ?>" title="Toggle Private/Public" <?php echo $file['is_folder'] ? 'disabled' : ''; ?>>
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger file-action-btn" data-action="delete" data-file-id="<?php echo $file['id']; ?>" title="Move to Trash">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Grid View -->
                        <div id="grid-view" class="view-container" style="display: none;">
                            <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-6 g-3">
                                <?php foreach ($files as $file): ?>
                                    <div class="col">
                                        <div class="file-card file-item" data-file-id="<?php echo $file['id']; ?>">
                                            <div class="position-absolute top-0 start-0 p-2">
                                                <input class="form-check-input file-checkbox" type="checkbox" value="<?php echo $file['id']; ?>">
                                            </div>
                                            <div class="file-card-icon">
                                                <?php if ($file['is_folder']): ?>
                                                    <a href="files.php?folder_id=<?php echo $file['id']; ?>" class="text-decoration-none text-warning">
                                                        <i class="fas fa-folder"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <i class="fas fa-file text-muted"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="file-card-name text-truncate" title="<?php echo e($file['filename']); ?>">
                                                <a href="#" class="text-warning me-1 favorite-btn" data-file-id="<?php echo $file['id']; ?>" title="Toggle Favorite">
                                                    <i class="<?php echo $file['is_favorited'] ? 'fas' : 'far'; ?> fa-star"></i>
                                                </a>
                                                <?php if ($file['is_folder']): ?>
                                                    <a href="files.php?folder_id=<?php echo $file['id']; ?>" class="text-decoration-none"><?php echo e($file['filename']); ?></a>
                                                <?php else: ?>
                                                    <?php echo e($file['filename']); ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="file-card-actions">
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-secondary share-btn" data-bs-toggle="modal" data-bs-target="#shareModal" data-file-id="<?php echo $file['id']; ?>" title="Create Share Link" <?php echo $file['is_folder'] ? 'disabled' : ''; ?>>
                                                        <i class="fas fa-share-alt"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-danger file-action-btn" data-action="delete" data-file-id="<?php echo $file['id']; ?>" title="Move to Trash">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Floating Action Bar -->
<div id="batchActionBar" class="fixed-bottom bg-dark text-white p-2" style="display: none;">
    <div class="container d-flex justify-content-between align-items-center">
        <div>
            <span id="selectedCount">0</span> items selected
        </div>
        <div>
            <button class="btn btn-danger" id="batchDeleteBtn"><i class="fas fa-trash"></i> Delete Selected</button>
        </div>
    </div>
</div>

<!-- Create Folder Modal -->
<div class="modal fade" id="createFolderModal" tabindex="-1" aria-labelledby="createFolderModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="createFolderModalLabel">Create New Folder</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="createFolderForm">
          <div class="mb-3">
            <label for="folderName" class="form-label">Folder Name</label>
            <input type="text" class="form-control" id="folderName" name="folder_name" required>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" id="createFolderSubmit">Create Folder</button>
      </div>
    </div>
  </div>
</div>

<!-- Share File Modal -->
<div class="modal fade" id="shareModal" tabindex="-1" aria-labelledby="shareModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shareModalLabel">Share File</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Configure options for your shareable link.</p>
                <form id="shareForm">
                    <input type="hidden" id="shareFileId" name="file_id">
                    <div class="mb-3">
                        <label for="sharePassword" class="form-label">Set Password (optional)</label>
                        <input type="password" class="form-control" id="sharePassword" name="password">
                    </div>
                    <div class="mb-3">
                        <label for="maxDownloads" class="form-label">Max Downloads (0 for unlimited)</label>
                        <input type="number" class="form-control" id="maxDownloads" name="max_downloads" value="0" min="0">
                    </div>
                </form>
                <div id="shareLinkContainer" class="mt-3" style="display: none;">
                    <label class="form-label">Your Shareable Link:</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="shareLinkInput" readonly>
                        <button class="btn btn-outline-secondary" type="button" id="copyLinkBtn"><i class="fas fa-copy"></i></button>
                    </div>
                </div>
                <div id="share-status-message" class="mt-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" id="generateShareLinkBtn">Generate Link</button>
            </div>
        </div>
    </div>
</div>


<script src="../assets/js/files.js"></script>
<?php include '../includes/footer.php'; ?>