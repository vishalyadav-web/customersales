<?php
/**
 * Application HTML Footer Component
 */
$baseUrl = get_base_url();
?>
                </div> <!-- /.container-fluid -->
            </main> <!-- /#contentArea -->

            <footer class="app-footer">
                <div class="footer-container">
                    <p class="footer-copy">&copy; <?= date('Y') ?> <strong>SalesPulse</strong> &bull; Customer &amp; Sales Management System. All rights reserved.</p>
                    <div class="footer-meta">
                        <span class="badge-version">v<?= APP_VERSION ?></span>
                        <span class="system-time" id="systemClock"><?= date('H:i:s') ?></span>
                    </div>
                </div>
            </footer>
        </div> <!-- /#mainWrapper -->
    </div> <!-- /#appLayout -->

    <!-- Base Application JavaScript -->
    <script src="<?= $baseUrl ?>/assets/js/app.js"></script>

    <!-- Page Specific Script if defined -->
    <?php if (isset($pageScript) && !empty($pageScript)): ?>
        <script src="<?= $baseUrl ?>/assets/js/<?= e($pageScript) ?>.js"></script>
    <?php endif; ?>
</body>
</html>
