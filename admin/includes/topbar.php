<?php
/**
 * Admin Topbar
 * Header with title, user info, and shortcuts
 */
?>
<header class="topbar">
    <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="page-title">
            <?php echo isset($pageTitle) ? esc($pageTitle) : 'Dashboard'; ?>
        </h1>
    </div>

    <div class="topbar-right">
        <div class="user-info">
            <span>Welcome, <strong><?php echo esc($_SESSION['admin_username'] ?? 'Admin'); ?></strong></span>
            <?php if (isset($topbarAction)): ?>
                <a href="<?php echo esc($topbarAction['url']); ?>" class="btn btn-sm btn-primary">
                    <i class="<?php echo esc($topbarAction['icon']); ?>"></i>
                    <?php echo esc($topbarAction['label']); ?>
                </a>
            <?php else: ?>
                <a href="#" class="btn btn-sm btn-secondary" onclick="window.open(event.currentTarget.href = '/index.html'); return false;">
                    <i class="fas fa-external-link-alt"></i>
                    View Site
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="main-content">
