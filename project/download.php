<?php
require_once 'config.php';
require_once 'includes/utils.php';

$token = $_GET['token'] ?? '';

if (empty($token)) {
    http_response_code(400);
    $pageTitle = 'Invalid Link';
    include 'includes/header.php';
    echo '<div class="alert alert-danger text-center">No share token provided.</div>';
    include 'includes/footer.php';
    exit();
}

try {
    // Fetch the share and file information
    $stmt = $pdo->prepare(
        "SELECT s.id as share_id, s.expires_at, s.downloads,
                f.id as file_id, f.filename, f.storage_path, f.mime_type, f.size, f.status
         FROM shares s
         JOIN files f ON s.file_id = f.id
         WHERE s.token = ?"
    );
    $stmt->execute([$token]);
    $share_data = $stmt->fetch(PDO::FETCH_ASSOC);

    // --- Validation ---
    if (!$share_data) {
        http_response_code(404);
        $pageTitle = 'Not Found';
        include 'includes/header.php';
        echo '<div class="alert alert-danger text-center">The requested file does not exist or the link is invalid.</div>';
        include 'includes/footer.php';
        exit();
    }

    if ($share_data['status'] !== 'public') {
        http_response_code(403);
        $pageTitle = 'Forbidden';
        include 'includes/header.php';
        echo '<div class="alert alert-warning text-center">This file is no longer shared publicly.</div>';
        include 'includes/footer.php';
        exit();
    }

    if ($share_data['expires_at'] !== null && strtotime($share_data['expires_at']) < time()) {
        http_response_code(410);
        $pageTitle = 'Link Expired';
        include 'includes/header.php';
        echo '<div class="alert alert-warning text-center">This share link has expired.</div>';
        include 'includes/footer.php';
        exit();
    }

    $file_path = UPLOADS_DIR . '/' . $share_data['storage_path'];

    if (!file_exists($file_path)) {
        http_response_code(500);
        $pageTitle = 'File Error';
        include 'includes/header.php';
        echo '<div class="alert alert-danger text-center">The file could not be found on the server. Please contact support.</div>';
        include 'includes/footer.php';
        exit();
    }

    // --- Update stats and serve file ---
    $pdo->beginTransaction();

    // 1. Increment download count on the share
    $stmt = $pdo->prepare("UPDATE shares SET downloads = downloads + 1 WHERE id = ?");
    $stmt->execute([$share_data['share_id']]);

    // 2. Log the download
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("INSERT INTO downloads (file_id, share_id, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$share_data['file_id'], $share_data['share_id'], $ip_address]);

    $pdo->commit();

    // --- Force Download ---
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $share_data['mime_type']);
    header('Content-Disposition: attachment; filename="' . basename($share_data['filename']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . $share_data['size']);

    // Clear output buffer
    ob_clean();
    flush();

    readfile($file_path);
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Generic error for the public
    http_response_code(500);
    $pageTitle = 'Server Error';
    include 'includes/header.php';
    echo '<div class="alert alert-danger text-center">An unexpected error occurred. Please try again later.</div>';
    include 'includes/footer.php';
    exit();
}
?>