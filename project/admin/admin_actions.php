<?php
require_once '../config.php';
require_once '../includes/utils.php';

header('Content-Type: application/json');

// --- Security Checks ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

require_login();
verify_csrf_token();

$admin_user_id = $_SESSION['user_id'];
$admin_user = get_user_by_id($pdo, $admin_user_id);

if (!$admin_user || !$admin_user['is_admin']) {
    echo json_encode(['status' => 'error', 'message' => 'You do not have permission to perform this action.']);
    exit();
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'toggle_ban':
            $user_id_to_toggle = $_POST['user_id'] ?? 0;
            if (!is_numeric($user_id_to_toggle) || $user_id_to_toggle <= 0) {
                throw new Exception('Invalid user ID.');
            }
            if ($user_id_to_toggle == $admin_user_id) {
                throw new Exception('Admins cannot ban themselves.');
            }

            $current_status = $_POST['current_status'] ?? '';
            $new_status = ($current_status === 'active') ? 'banned' : 'active';

            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id_to_toggle]);

            echo json_encode([
                'status' => 'success',
                'message' => 'User status updated to ' . $new_status . '.',
                'new_status' => $new_status,
                'button_text' => ($new_status === 'active') ? 'Ban' : 'Unban'
            ]);
            break;

        case 'admin_delete_file':
            $file_id_to_delete = $_POST['file_id'] ?? 0;
            if (!is_numeric($file_id_to_delete) || $file_id_to_delete <= 0) {
                throw new Exception('Invalid file ID.');
            }

            // Get file details before deleting
            $stmt = $pdo->prepare("SELECT * FROM files WHERE id = ?");
            $stmt->execute([$file_id_to_delete]);
            $file = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$file) {
                throw new Exception('File not found.');
            }

            $pdo->beginTransaction();

            // 1. Delete physical file
            $file_path = UPLOADS_DIR . '/' . $file['storage_path'];
            if (file_exists($file_path) && !unlink($file_path)) {
                throw new Exception('Could not delete the physical file.');
            }

            // 2. Delete file record from DB
            $stmt = $pdo->prepare("DELETE FROM files WHERE id = ?");
            $stmt->execute([$file_id_to_delete]);

            // 3. Update the owner's storage usage
            $stmt = $pdo->prepare("UPDATE users SET storage_used = GREATEST(0, storage_used - ?) WHERE id = ?");
            $stmt->execute([$file['size'], $file['owner_id']]);

            $pdo->commit();
            echo json_encode(['status' => 'success', 'message' => 'File has been permanently deleted.']);
            break;

        default:
            throw new Exception('Unknown admin action.');
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

exit();
?>