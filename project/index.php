<?php
require_once 'config.php';
require_once 'includes/utils.php';

// If the user is already logged in, redirect them straight to their dashboard
if (is_logged_in()) {
    redirect('/dashboard/index.php');
}

$pageTitle = 'Welcome to FileHost';
include 'includes/header.php';
?>

<div class="container mt-5">
    <div class="p-5 mb-4 bg-light rounded-3">
        <div class="container-fluid py-5">
            <h1 class="display-5 fw-bold">Welcome to FileHost</h1>
            <p class="col-md-8 fs-4">Your secure and reliable solution for storing and sharing files. Upload documents, photos, and videos with ease and access them from anywhere.</p>
            <a href="<?php echo BASE_URL; ?>/auth/signup.php" class="btn btn-primary btn-lg" type="button">Get Started for Free</a>
            <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn btn-secondary btn-lg" type="button">Login to Your Account</a>
        </div>
    </div>

    <div class="row align-items-md-stretch">
        <div class="col-md-6 mb-4">
            <div class="h-100 p-5 text-white bg-dark rounded-3">
                <h2><i class="fas fa-shield-alt"></i> Secure & Private</h2>
                <p>We prioritize your privacy. All files are stored securely, and you have full control over who sees them. Our platform is built with security best practices in mind.</p>
            </div>
        </div>
        <div class="col-md-6 mb-4">
            <div class="h-100 p-5 bg-light border rounded-3">
                <h2><i class="fas fa-share-alt"></i> Easy Sharing</h2>
                <p>Share files with anyone using secure, expiring links. You can make files public or keep them private to your account with a single click.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>