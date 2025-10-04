<?php
// Start the session
session_start();

// --- Database Configuration ---
define('DB_HOST', '127.0.0.1'); // Or your database host
define('DB_USERNAME', 'filehost_user');    // Your database username
define('DB_PASSWORD', 'password');    // Your database password
define('DB_NAME', 'filehost');      // Your database name

// --- Site Configuration ---
define('BASE_URL', 'http://localhost/project'); // The base URL of your site
define('UPLOADS_DIR', __DIR__ . '/uploads');      // The physical path to the uploads directory

// --- File Upload Configuration ---
define('MAX_FILE_SIZE', 1 * 1024 * 1024 * 1024); // 1 GB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'zip', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'mp4', 'mov', 'avi']);

// --- Establish Database Connection ---
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USERNAME, DB_PASSWORD);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e){
    die("ERROR: Could not connect. " . $e->getMessage());
}

// --- CSRF Protection ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Virus Scan Placeholder ---
/**
 * A placeholder function to simulate a virus scan on a file.
 * In a real application, this would integrate with an actual antivirus engine.
 *
 * @param string $filePath The path to the file to scan.
 * @return bool True if the file is clean, false otherwise.
 */
function virus_scan_placeholder($filePath) {
    // In a real implementation, you would use a command-line scanner like ClamAV:
    // $output = shell_exec("clamscan --stdout " . escapeshellarg($filePath));
    // if (strpos($output, "FOUND") !== false) {
    //     return false; // Virus found
    // }
    // For this stub, we'll just assume the file is clean.
    return true;
}

// --- Autoloader for Classes ---
spl_autoload_register(function ($class_name) {
    $class_file = __DIR__ . '/includes/classes/' . $class_name . '.php';
    if (file_exists($class_file)) {
        require_once $class_file;
    }
});
?>