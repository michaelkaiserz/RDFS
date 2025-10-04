<?php
require_once '../config.php';
require_once '../includes/utils.php';

// This script is intended for AJAX requests
header('Content-Type: application/json');

// --- Pre-flight Checks ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

require_login();
verify_csrf_token();

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$file_id = $_POST['file_id'] ?? 0;

if (empty($action) || !is_numeric($file_id) || $file_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid action or file ID.']);
    exit();
}

try {
    // --- Verify file ownership ---
    $stmt = $pdo->prepare("SELECT * FROM files WHERE id = ? AND owner_id = ?");
    $stmt->execute([$file_id, $user_id]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$file) {
        echo json_encode(['status' => 'error', 'message' => 'File not found or you do not have permission to access it.']);
        exit();
    }

    // --- Perform Action ---
    switch ($action) {
        case 'toggle_status':
            $new_status = ($file['status'] === 'public') ? 'private' : 'public';
            $stmt = $pdo->prepare("UPDATE files SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $file_id]);
            echo json_encode(['status' => 'success', 'message' => 'File status updated to ' . $new_status . '.', 'new_status' => $new_status]);
            break;

        case 'share':
            if ($file['status'] !== 'public') {
                throw new Exception('Only public files can be shared. Please change the file status to public first.');
            }

            $password = $_POST['password'] ?? '';
            $max_downloads = (int)($_POST['max_downloads'] ?? 0);
            $password_hash = !empty($password) ? password_hash($password, PASSWORD_BCRYPT) : null;

            // Check if a valid share already exists
            $stmt = $pdo->prepare("SELECT * FROM shares WHERE file_id = ? AND (expires_at IS NULL OR expires_at > NOW())");
            $stmt->execute([$file_id]);
            $existing_share = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing_share) {
                // Update existing share with new options
                $token = $existing_share['token'];
                $stmt = $pdo->prepare("UPDATE shares SET password_hash = ?, max_downloads = ? WHERE id = ?");
                $stmt->execute([$password_hash, $max_downloads, $existing_share['id']]);
                $message = 'Share link updated successfully.';
            } else {
                // Create a new share
                $token = bin2hex(random_bytes(16));
                $expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));
                $stmt = $pdo->prepare(
                    "INSERT INTO shares (file_id, token, password_hash, max_downloads, expires_at)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$file_id, $token, $password_hash, $max_downloads, $expires_at]);
                $message = 'New share link generated successfully.';
            }

            $share_link = BASE_URL . '/download.php?token=' . $token;
            echo json_encode(['status' => 'success', 'message' => $message, 'share_link' => $share_link]);
            break;

        case 'delete': // Soft delete
            if ($file['status'] === 'trash') {
                 throw new Exception('File is already in the trash.');
            }
            $stmt = $pdo->prepare("UPDATE files SET status = 'trash' WHERE id = ?");
            $stmt->execute([$file_id]);
            echo json_encode(['status' => 'success', 'message' => 'File moved to trash.']);
            break;

        case 'batch_delete':
            $file_ids_json = $_POST['file_ids'] ?? '[]';
            $file_ids = json_decode($file_ids_json, true);

            if (!is_array($file_ids) || empty($file_ids)) {
                throw new Exception('No files selected for deletion.');
            }

            $sanitized_ids = array_map('intval', $file_ids);
            $placeholders = implode(',', array_fill(0, count($sanitized_ids), '?'));

            $sql = "UPDATE files SET status = 'trash' WHERE owner_id = ? AND id IN ($placeholders)";
            $params = array_merge([$user_id], $sanitized_ids);

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $affected_rows = $stmt->rowCount();

            echo json_encode(['status' => 'success', 'message' => $affected_rows . ' items moved to trash.']);
            break;

        case 'toggle_favorite':
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE user_id = ? AND file_id = ?");
            $stmt->execute([$user_id, $file_id]);
            $is_favorited = $stmt->fetchColumn() > 0;

            if ($is_favorited) {
                $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND file_id = ?");
                $stmt->execute([$user_id, $file_id]);
                $new_status = 'unfavorited';
            } else {
                $stmt = $pdo->prepare("INSERT INTO favorites (user_id, file_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $file_id]);
                $new_status = 'favorited';
            }
            echo json_encode(['status' => 'success', 'new_status' => $new_status]);
            break;

        case 'restore':
            if ($file['status'] !== 'trash') {
                throw new Exception('File is not in the trash.');
            }
            $stmt = $pdo->prepare("UPDATE files SET status = 'private' WHERE id = ?");
            $stmt->execute([$file_id]);
            echo json_encode(['status' => 'success', 'message' => 'File restored successfully.']);
            break;

        case 'create_folder':
            $folder_name = trim($_POST['folder_name'] ?? '');
            $parent_id = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;

            if (empty($folder_name)) {
                throw new Exception('Folder name cannot be empty.');
            }
            if (preg_match('/[\/\\\\]/', $folder_name)) {
                throw new Exception('Folder name cannot contain slashes.');
            }

            // Check for duplicate folder/file name in the same directory
            $stmt = $pdo->prepare("SELECT id FROM files WHERE owner_id = ? AND filename = ? AND parent_id <=> ? AND status != 'trash'");
            $stmt->execute([$user_id, $folder_name, $parent_id]);
            if ($stmt->fetch()) {
                throw new Exception('A file or folder with that name already exists in this directory.');
            }

            // Insert the new folder into the database
            $stmt = $pdo->prepare(
                "INSERT INTO files (owner_id, is_folder, parent_id, filename, storage_path, mime_type, size, status)
                 VALUES (?, 1, ?, ?, '', '', 0, 'private')"
            );
            $stmt->execute([$user_id, $parent_id, $folder_name]);

            echo json_encode(['status' => 'success', 'message' => 'Folder "' . e($folder_name) . '" created successfully.']);
            break;

        case 'delete_permanent':
            if ($file['status'] !== 'trash') {
                throw new Exception('File must be in the trash to be deleted permanently.');
            }

            $pdo->beginTransaction();

            // 1. Delete physical file
            $file_path = UPLOADS_DIR . '/' . $file['storage_path'];
            if (file_exists($file_path)) {
                if (!unlink($file_path)) {
                    throw new Exception('Could not delete the physical file.');
                }
            }

            // 2. Delete file record from DB
            $stmt = $pdo->prepare("DELETE FROM files WHERE id = ?");
            $stmt->execute([$file_id]);

            // 3. Update user's storage usage
            $user = get_user_by_id($pdo, $user_id);
            $new_storage_used = max(0, $user['storage_used'] - $file['size']);
            $stmt = $pdo->prepare("UPDATE users SET storage_used = ? WHERE id = ?");
            $stmt->execute([$new_storage_used, $user_id]);

            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'File permanently deleted.']);
            break;

        default:
            echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
            break;
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

exit();
?>