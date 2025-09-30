<?php
require_once '../config.php';
require_once '../includes/utils.php';

// Step 1: Ensure user is logged in
require_login();

// Step 2: Get the current user's data
$user_id = $_SESSION['user_id'];
$current_user = get_user_by_id($pdo, $user_id);

// Step 3: Check if the user is an admin
if (!$current_user || !$current_user['is_admin']) {
    // If not an admin, set an error message and redirect to the user dashboard
    $_SESSION['error_message'] = 'You do not have permission to access the admin area.';
    redirect('/dashboard/index.php');
}

// If the check passes, we can proceed to include the standard site header.
// The page that includes this file will be responsible for setting $pageTitle.
include '../includes/header.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="mb-4">Admin Panel</h1>
        <nav class="nav nav-pills">
            <a class="nav-link" href="index.php">Dashboard</a>
            <a class="nav-link" href="users.php">Users</a>
            <a class="nav-link" href="files.php">Files</a>
        </nav>
    </div>
    <hr>
</div>