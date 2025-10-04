<?php
require_once 'config.php';
require_once 'includes/utils.php';

$token = $_GET['token'] ?? '';
$error = '';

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
        "SELECT s.*, f.filename, f.storage_path, f.mime_type, f.size, f.status as file_status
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
    if ($share_data['file_status'] !== 'public') {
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
    if ($share_data['max_downloads'] > 0 && $share_data['downloads'] >= $share_data['max_downloads']) {
        http_response_code(403);
        $pageTitle = 'Download Limit Reached';
        include 'includes/header.php';
        echo '<div class="alert alert-warning text-center">This file has reached its maximum download limit.</div>';
        include 'includes/footer.php';
        exit();
    }

    // --- Password Protection Logic ---
    if ($share_data['password_hash']) {
        // Check if user has already authenticated for this token
        if (empty($_SESSION['share_auth'][$token])) {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                verify_csrf_token();
                $password = $_POST['password'] ?? '';
                if (password_verify($password, $share_data['password_hash'])) {
                    // Password correct, grant access for this session
                    $_SESSION['share_auth'][$token] = true;
                    redirect('/download.php?token=' . $token);
                } else {
                    $error = 'Invalid password.';
                }
            }
            // If not authenticated, show the password form
            $pageTitle = 'Password Required';
            include 'includes/header.php';
            ?>
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><h4>Password Required</h4></div>
                            <div class="card-body">
                                <p>This file is password protected. Please enter the password to proceed.</p>
                                <?php if($error): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
                                <form method="POST" action="">
                                    <?php echo csrf_input(); ?>
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" name="password" id="password" class="form-control" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Unlock</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
            include 'includes/footer.php';
            exit();
        }
    }

    // --- All checks passed, proceed to download ---
    $file_path = UPLOADS_DIR . '/' . $share_data['storage_path'];
    if (!file_exists($file_path)) {
        throw new Exception("The file could not be found on the server despite a valid share link.");
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE shares SET downloads = downloads + 1 WHERE id = ?");
    $stmt->execute([$share_data['id']]);
    $stmt = $pdo->prepare("INSERT INTO downloads (file_id, share_id, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$share_data['file_id'], $share_data['id'], $_SERVER['REMOTE_ADDR']]);
    $pdo->commit();

    header('Content-Description: File Transfer');
    header('Content-Type: ' . $share_data['mime_type']);
    header('Content-Disposition: attachment; filename="' . basename($share_data['filename']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . $share_data['size']);

    ob_clean();
    flush();
    readfile($file_path);
    exit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage()); // Log the real error for the admin
    http_response_code(500);
    $pageTitle = 'Server Error';
    include 'includes/header.php';
    echo '<div class="alert alert-danger text-center">An unexpected error occurred. Please try again later.</div>';
    include 'includes/footer.php';
    exit();
}
?>