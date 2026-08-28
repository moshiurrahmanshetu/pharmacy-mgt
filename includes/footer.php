<?php
/**
 * Global Footer Component
 * Pharmacy Management System - Phase 1
 */

require_once __DIR__ . '/../config/constants.php';
?>
        </main>
        <!-- End of Content Body -->

        <!-- Minimal App Footer -->
        <footer class="app-footer text-center">
            <div class="container-fluid">
                <span class="text-muted small">
                    &copy; <?= date('Y') ?> <strong><?= APP_NAME ?></strong> (v<?= APP_VERSION ?>) &mdash; All Rights Reserved.
                </span>
            </div>
        </footer>
    </div>
    <!-- End of Main Wrapper -->
</div>
<!-- End of App Wrapper -->

<!-- Bootstrap 5 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom Application Script -->
<script src="<?= BASE_URL ?>assets/js/script.js"></script>
</body>
</html>
