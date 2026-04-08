<?php
/**
 * Admin Sidebar Navigation
 * Reusable component for every admin page
 */
?>
<aside class="sidebar" id="adminSidebar">
    <div class="sidebar-header">
        <div class="sidebar-brand">
            <i class="fas fa-compass"></i>
            <span>Tourism Admin</span>
        </div>
        <button class="sidebar-close" id="sidebarClose">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li>
                <a href="/admin/index.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'index.php') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="/admin/view-bookings.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'booking') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span>Bookings</span>
                </a>
            </li>
            <li>
                <a href="/admin/view-packages.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'package') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-suitcase"></i>
                    <span>Packages</span>
                </a>
            </li>
            <li>
                <a href="/admin/add-package.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'add-package') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-plus"></i>
                    <span>Add Package</span>
                </a>
            </li>
            <li>
                <a href="/admin/view-messages.php" class="nav-link <?php echo strpos($_SERVER['REQUEST_URI'], 'message') !== false ? 'active' : ''; ?>">
                    <i class="fas fa-envelope"></i>
                    <span>Messages</span>
                </a>
            </li>
        </ul>

        <div class="sidebar-footer">
            <a href="/admin/logout.php" class="nav-link logout">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>
</aside>
