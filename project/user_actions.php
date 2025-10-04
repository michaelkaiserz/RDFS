<?php
require_once 'config.php';
require_once 'includes/utils.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

require_login();
verify_csrf_token();

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'update_theme') {
    $theme = $_POST['theme'] ?? 'light';
    if (!in_array($theme, ['light', 'dark'])) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid theme specified.']);
        exit();
    }

    try {
        $stmt = $pdo->prepare("UPDATE users SET theme = ? WHERE id = ?");
        $stmt->execute([$theme, $user_id]);
        echo json_encode(['status' => 'success', 'message' => 'Theme updated successfully.']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to update theme.']);
    }
    exit();
}

echo json_encode(['status' => 'error', 'message' => 'Unknown action.']);
exit();
?>