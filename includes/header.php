<?php
/**
 * Application HTML Header Component
 */
$pageTitle = isset($pageTitle) ? $pageTitle . ' — ' . APP_NAME : APP_NAME;
$baseUrl = get_base_url();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Customer & Sales Management Dashboard for Small Businesses">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?></title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <!-- Modular Stylesheets -->
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/forms.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/tables.css">
    <link rel="stylesheet" href="<?= $baseUrl ?>/assets/css/responsive.css">
</head>
<body class="app-body">
    <div class="app-layout" id="appLayout">
        <!-- Sidebar Navigation -->
        <?php include INCLUDES_PATH . '/sidebar.php'; ?>

        <div class="main-wrapper" id="mainWrapper">
            <!-- Topbar Navigation -->
            <?php include INCLUDES_PATH . '/topbar.php'; ?>

            <!-- Main Content Area -->
            <main class="content-area" id="contentArea">
                <div class="container-fluid">
                    <!-- Session Flash Notifications -->
                    <?php include INCLUDES_PATH . '/flash-messages.php'; ?>
