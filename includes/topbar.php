<?php
/**
 * Topbar Component
 */
$baseUrl = get_base_url();
$user = current_user();
$headingTitle = $pageHeading ?? 'Dashboard';
?>
<header class="app-topbar" id="appTopbar">
    <div class="topbar-left">
        <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="Toggle navigation menu">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <div class="topbar-title-wrap">
            <h1 class="page-title"><?= e($headingTitle) ?></h1>
            <?php if (isset($pageSubtitle)): ?>
                <span class="page-subtitle"><?= e($pageSubtitle) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="topbar-right">
        <!-- Global Quick Search Form -->
        <form action="<?= $baseUrl ?>/pages/records.php" method="GET" class="topbar-search-form">
            <div class="search-input-group">
                <span class="search-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </span>
                <input type="text" name="search" class="search-input" placeholder="Search transactions, customers..." autocomplete="off">
            </div>
        </form>

        <a href="<?= $baseUrl ?>/pages/add-record.php" class="btn btn-sm btn-primary d-none-sm">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            <span>Add Record</span>
        </a>

        <!-- User Dropdown Menu -->
        <div class="user-menu-dropdown" id="userMenuDropdown">
            <button type="button" class="user-menu-trigger" id="userMenuBtn" aria-expanded="false" aria-haspopup="true">
                <div class="user-avatar-sm"><?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?></div>
                <span class="user-menu-name d-none-sm"><?= e($user['name'] ?? 'User') ?></span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="dropdown-menu dropdown-menu-right" id="userDropdownContent">
                <div class="dropdown-header">
                    <strong><?= e($user['name'] ?? 'User') ?></strong>
                    <small><?= e($user['email'] ?? '') ?></small>
                </div>
                <div class="dropdown-divider"></div>
                <a href="<?= $baseUrl ?>/pages/profile.php" class="dropdown-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>My Profile</span>
                </a>
                <a href="<?= $baseUrl ?>/pages/settings.php" class="dropdown-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    <span>System Settings</span>
                </a>
                <div class="dropdown-divider"></div>
                <a href="<?= $baseUrl ?>/logout.php" class="dropdown-item text-danger">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Sign Out</span>
                </a>
            </div>
        </div>
    </div>
</header>
