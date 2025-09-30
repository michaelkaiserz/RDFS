</main> <!-- Closing the main container from header.php -->

<footer class="bg-light text-center text-lg-start mt-auto">
    <div class="text-center p-3" style="background-color: rgba(0, 0, 0, 0.05);">
        © <?php echo date('Y'); ?> FileHost - All Rights Reserved
    </div>
</footer>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS (if any) -->
<script src="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>/assets/js/main.js"></script>

</body>
</html>