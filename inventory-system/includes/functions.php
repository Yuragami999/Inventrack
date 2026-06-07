<?php
// ============================================
// Authentication Helper Functions
// ============================================

/**
 * Check if user is logged in, redirect to login if not
 */
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
}

/**
 * Check login from root-level pages
 */
function requireLoginRoot() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Sanitize input to prevent XSS
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Return stock status badge HTML
 */
function stockBadge($qty) {
    if ($qty <= 0) {
        return '<span class="badge bg-danger">Out of Stock</span>';
    } elseif ($qty < 10) {
        return '<span class="badge bg-warning text-dark">Low Stock</span>';
    } else {
        return '<span class="badge bg-success">In Stock</span>';
    }
}

/**
 * Format price as Philippine Peso
 */
function formatPrice($price) {
    return '₱ ' . number_format($price, 2);
}
?>
