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
            // Check if a valid share already exists
            $stmt = $pdo->prepare("SELECT token FROM shares WHERE file_id = ? AND (expires_at IS NULL OR expires_at > NOW())");
            $stmt->execute([$file_id]);
            $existing_token = $stmt->fetchColumn();

            if ($existing_token) {
                $token = $existing_token;
            } else {
                $token = bin2hex(random_bytes(16));
                // Set expiry for 7 days from now
                $expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));
                $stmt = $pdo->prepare("INSERT INTO shares (file_id, token, expires_at) VALUES (?, ?, ?)");
                $stmt->execute([$file_id, $token, $expires_at]);
            }

            $share_link = BASE_URL . '/download.php?token=' . $token;
            echo json_encode(['status' => 'success', 'message' => 'Shareable link created!', 'share_link' => $share_link]);
            break;

        case 'delete': // Soft delete
            if ($file['status'] === 'trash') {
                 throw new Exception('File is already in the trash.');
            }
            $stmt = $pdo->prepare("UPDATE files SET status = 'trash' WHERE id = ?");
            $stmt->execute([$file_id]);
            echo json_encode(['status' => 'success', 'message' => 'File moved to trash.']);
            break;

        case 'restore':
            if ($file['status'] !== 'trash') {
                throw new Exception('File is not in the trash.');
            }
            $stmt = $pdo->prepare("UPDATE files SET status = 'private' WHERE id = ?");
            $stmt->execute([$file_id]);
            echo json_encode(['status' => 'success', 'message' => 'File restored successfully.']);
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