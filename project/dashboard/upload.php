<?php
require_once '../config.php';
require_once '../includes/utils.php';

require_login();

$user_id = $_SESSION['user_id'];
$current_user = get_user_by_id($pdo, $user_id);

$is_ajax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest');

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["fileToUpload"])) {
    // For AJAX, we don't verify CSRF this way, as the token is sent in the form data.
    // For non-AJAX, it's still good practice.
    if (!$is_ajax) {
        verify_csrf_token();
    }

    $errors = [];
    $file_name = basename($_FILES["fileToUpload"]["name"]);
    $file_size = $_FILES["fileToUpload"]["size"];
    $file_tmp_name = $_FILES["fileToUpload"]["tmp_name"];

    if ($_FILES["fileToUpload"]["error"] !== UPLOAD_ERR_OK) {
        $errors[] = "An error occurred during file upload. Error code: " . $_FILES["fileToUpload"]["error"];
    } else {
        $file_type = mime_content_type($file_tmp_name);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if ($file_size > MAX_FILE_SIZE) $errors[] = "File is too large. Maximum size is " . format_bytes(MAX_FILE_SIZE) . ".";
        if (!in_array($file_ext, ALLOWED_EXTENSIONS)) $errors[] = "Invalid file type. Allowed extensions are: " . implode(', ', ALLOWED_EXTENSIONS) . ".";

        $storage_limit_bytes = $current_user['storage_limit_gb'] * 1024 * 1024 * 1024;
        if (($current_user['storage_used'] + $file_size) > $storage_limit_bytes) {
            $errors[] = "Not enough storage space. You have " . format_bytes($storage_limit_bytes - $current_user['storage_used']) . " remaining.";
        }

        if (!virus_scan_placeholder($file_tmp_name)) {
            $errors[] = "Virus scan failed. The file could not be uploaded.";
        }
    }

    if (empty($errors)) {
        $user_upload_dir = UPLOADS_DIR . '/' . $user_id;
        $safe_filename = preg_replace("/[^a-zA-Z0-9._-]/", "_", $file_name);
        $storage_path = $user_id . '/' . $safe_filename;
        $destination = UPLOADS_DIR . '/' . $storage_path;

        $counter = 1;
        while (file_exists($destination)) {
            $filename_parts = pathinfo($safe_filename);
            $new_filename = $filename_parts['filename'] . '_' . $counter . '.' . $filename_parts['extension'];
            $destination = $user_upload_dir . '/' . $new_filename;
            $storage_path = $user_id . '/' . $new_filename;
            $counter++;
        }

        if (move_uploaded_file($file_tmp_name, $destination)) {
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO files (owner_id, filename, storage_path, mime_type, size, status) VALUES (?, ?, ?, ?, ?, 'private')");
                $stmt->execute([$user_id, basename($destination), $storage_path, $file_type, $file_size]);
                $new_storage_used = $current_user['storage_used'] + $file_size;
                $stmt = $pdo->prepare("UPDATE users SET storage_used = ? WHERE id = ?");
                $stmt->execute([$new_storage_used, $user_id]);
                $pdo->commit();

                $success_message = "The file " . e(basename($destination)) . " has been uploaded successfully.";
                if ($is_ajax) {
                    echo json_encode(['status' => 'success', 'message' => $success_message]);
                    exit();
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                if(file_exists($destination)) unlink($destination);
                $errors[] = "An error occurred while saving file information. Please try again.";
            }
        } else {
            $errors[] = "Sorry, there was an error moving your uploaded file.";
        }
    }

    if ($is_ajax && !empty($errors)) {
        echo json_encode(['status' => 'error', 'message' => implode('<br>', $errors)]);
        exit();
    }
}

$pageTitle = 'Upload File';
include '../includes/header.php';
?>

<div class="container mt-4">
    <h2>Upload a New File</h2>
    <p>Select a file from your computer to upload to your account.</p>

    <div class="card">
        <div class="card-body">
            <!-- This container is for AJAX status messages -->
            <div id="status-message"></div>

            <!-- This is for non-AJAX messages -->
            <?php if (!$is_ajax && !empty($errors)): ?>
                <div class="alert alert-danger">
                    <?php foreach ($errors as $error): ?><p class="mb-0"><?php echo e($error); ?></p><?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (!$is_ajax && !empty($success_message)): ?>
                <div class="alert alert-success"><?php echo e($success_message); ?></div>
            <?php endif; ?>

            <form id="uploadForm" action="upload.php" method="post" enctype="multipart/form-data">
                <?php echo csrf_input(); ?>
                <div class="mb-3">
                    <label for="fileToUpload" class="form-label">Select file to upload:</label>
                    <input type="file" class="form-control" name="fileToUpload" id="fileToUpload" required>
                </div>

                <!-- Progress Bar -->
                <div id="progress-container" class="progress mb-3" style="height: 25px; display: none;">
                    <div id="progress-bar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                        <span id="progress-text">0%</span>
                    </div>
                </div>

                <button type="submit" id="submit-button" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Upload File
                </button>
            </form>

            <div class="mt-4">
                <small class="text-muted">
                    Max file size: <?php echo format_bytes(MAX_FILE_SIZE); ?>.
                    Allowed types: <?php echo implode(', ', ALLOWED_EXTENSIONS); ?>.
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Include the upload script -->
<script src="../assets/js/upload.js"></script>

<?php include '../includes/footer.php'; ?>