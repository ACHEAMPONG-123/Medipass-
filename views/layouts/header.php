<?php
/**
 * Shared Header Template
 * Included in all authenticated dashboard pages.
 */
require_once __DIR__ . '/../../includes/functions.php';
require_auth();

$user = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    
    <!-- Global CSS -->
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/app.css">
    
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<div class="app-shell">
    
    <!-- Sidebar -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <main class="app-content">
        
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="icon-btn" id="sidebar-toggle" aria-label="Toggle sidebar">
                    <i data-lucide="menu"></i>
                </button>
                <div class="topbar-search">
                    <i data-lucide="search" class="search-icon"></i>
                    <input type="text" placeholder="Search patients, records..." aria-label="Search">
                </div>
            </div>
            
            <div class="topbar-right">
                <button type="button" class="icon-btn" aria-label="Notifications">
                    <i data-lucide="bell"></i>
                    <span class="badge" id="notif-badge" style="display:none;"></span>
                </button>
                
                <a href="<?= e(BASE_URL) ?>/patient/profile.php" class="icon-btn" aria-label="Profile">
                    <i data-lucide="user"></i>
                </a>
            </div>
        </header>

        <!-- Page Body -->
        <div class="page-body">
            <!-- Flash Messages -->
            <?php render_flash(); ?>
