<?php
/**
 * Page: 404 Not Found
 */

require_once dirname(__DIR__) . '/includes/bootstrap.php';

http_response_code(404);

$pageTitle = 'Page Not Found';
$pageHeading = '404 Error';
$pageSubtitle = 'Resource could not be located';

include INCLUDES_PATH . '/header.php';
?>

<div class="card" style="max-width: 600px; margin: 40px auto; text-align: center; padding: 48px 24px;">
    <div style="font-size: 4rem; font-weight: 800; color: var(--primary); margin-bottom: 8px;">404</div>
    <h2 class="card-title" style="font-size: 1.5rem; margin-bottom: 12px;">Page or Resource Not Found</h2>
    <p style="color: var(--text-muted); font-size: 0.95rem; max-width: 440px; margin: 0 auto 24px;">
        The requested page does not exist, has been archived, or you may have followed an outdated link.
    </p>
    <div>
        <a href="<?= get_base_url() ?>/pages/dashboard.php" class="btn btn-primary">
            &larr; Return to Dashboard
        </a>
    </div>
</div>

<?php include INCLUDES_PATH . '/footer.php'; ?>
