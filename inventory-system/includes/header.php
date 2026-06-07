<?php
// includes/header.php
// Shared header and sidebar for all pages
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' | ' : '' ?>InvenTrack</title>

    <!-- Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= $assetPath ?? '../' ?>assets/css/style.css">
</head>
<body>

<!-- =================== SIDEBAR =================== -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-boxes"></i>
        </div>
        <div class="brand-text">
            <span class="brand-name">InvenTrack</span>
            <span class="brand-sub">Inventory System</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="<?= $assetPath ?? '../' ?>index.php" class="nav-link-item <?= ($activePage === 'dashboard') ? 'active' : '' ?>">
            <i class="bi bi-grid-fill"></i>
            <span>Dashboard</span>
        </a>
        <a href="<?= $assetPath ?? '../' ?>pages/products.php" class="nav-link-item <?= ($activePage === 'products') ? 'active' : '' ?>">
            <i class="bi bi-box-seam-fill"></i>
            <span>Products</span>
            <?php
            // Show low stock count badge in sidebar
            global $conn;
            if ($conn) {
                $ls = mysqli_query($conn, "SELECT COUNT(*) as c FROM products WHERE quantity < 10 AND quantity > 0");
                $lsRow = mysqli_fetch_assoc($ls);
                if ($lsRow['c'] > 0) echo '<span class="badge bg-warning text-dark ms-auto">' . $lsRow['c'] . '</span>';
            }
            ?>
        </a>
        <a href="<?= $assetPath ?? '../' ?>pages/categories.php" class="nav-link-item <?= ($activePage === 'categories') ? 'active' : '' ?>">
            <i class="bi bi-tags-fill"></i>
            <span>Categories</span>
        </a>
        <a href="<?= $assetPath ?? '../' ?>pages/reports.php" class="nav-link-item <?= ($activePage === 'reports') ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-fill"></i>
            <span>Reports</span>
        </a>

        <div class="nav-section-label mt-3">Account</div>
        <a href="<?= $assetPath ?? '../' ?>pages/settings.php" class="nav-link-item <?= ($activePage === 'settings') ? 'active' : '' ?>">
            <i class="bi bi-gear-fill"></i>
            <span>Settings</span>
        </a>
        <a href="<?= $assetPath ?? '../' ?>logout.php" class="nav-link-item text-danger">
            <i class="bi bi-box-arrow-left"></i>
            <span>Logout</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar">
                <?= strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)) ?>
            </div>
            <div>
                <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Admin') ?></div>
                <div class="user-role"><?= ucfirst($_SESSION['role'] ?? 'admin') ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Sidebar overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- =================== TOP NAVBAR =================== -->
<div class="main-content" id="mainContent">
    <nav class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <button class="btn-sidebar-toggle" onclick="toggleSidebar()" title="Toggle Sidebar">
                <i class="bi bi-list"></i>
            </button>
            <div class="page-breadcrumb">
                <span class="text-muted small">InvenTrack</span>
                <i class="bi bi-chevron-right text-muted small mx-1"></i>
                <span class="fw-semibold"><?= $pageTitle ?? 'Dashboard' ?></span>
            </div>
        </div>
        <div class="d-flex align-items-center gap-3">
            <!-- Dark Mode Toggle -->
            <button class="btn-icon" onclick="toggleDarkMode()" title="Toggle Dark Mode" id="darkModeBtn">
                <i class="bi bi-moon-fill" id="darkModeIcon"></i>
            </button>
            <!-- Notifications -->
            <button class="btn-icon position-relative" data-bs-toggle="dropdown" title="Alerts">
                <i class="bi bi-bell-fill"></i>
                <?php
                if ($conn) {
                    $alertQ = mysqli_query($conn, "SELECT COUNT(*) as c FROM products WHERE quantity < 10");
                    $alertRow = mysqli_fetch_assoc($alertQ);
                    if ($alertRow['c'] > 0) echo '<span class="notif-dot"></span>';
                }
                ?>
            </button>
            <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:280px">
                <h6 class="dropdown-header">Stock Alerts</h6>
                <?php
                if ($conn) {
                    $alertItems = mysqli_query($conn, "SELECT p.product_name, p.quantity FROM products p WHERE p.quantity < 10 LIMIT 5");
                    if (mysqli_num_rows($alertItems) > 0) {
                        while ($a = mysqli_fetch_assoc($alertItems)) {
                            echo '<div class="dropdown-item rounded-2 py-2">';
                            echo '<i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>';
                            echo '<strong>' . htmlspecialchars($a['product_name']) . '</strong>';
                            echo ' — <span class="badge ' . ($a['quantity'] <= 0 ? 'bg-danger' : 'bg-warning text-dark') . '">' . $a['quantity'] . ' left</span>';
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="dropdown-item text-muted">No alerts right now 🎉</div>';
                    }
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Page content starts here -->
    <div class="page-wrapper">
