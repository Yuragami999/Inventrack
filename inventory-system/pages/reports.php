<?php
// ============================================
// pages/reports.php — Inventory Reports
// ============================================
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle  = 'Reports';
$activePage = 'reports';
$assetPath  = '../';

// ---- Summary Stats ----
$totalProducts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products"))['c'];
$totalValue    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(quantity * price) AS v FROM products"))['v'] ?? 0;
$totalUnits    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(quantity) AS c FROM products"))['c'] ?? 0;
$lowStock      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products WHERE quantity < 10 AND quantity > 0"))['c'];
$outOfStock    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products WHERE quantity = 0"))['c'];

// ---- Products by category (for chart data) ----
$catReport = mysqli_query($conn, "
    SELECT c.category_name,
           COUNT(p.id) AS product_count,
           SUM(p.quantity) AS total_units,
           SUM(p.quantity * p.price) AS total_value
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id ORDER BY total_value DESC
");
$catData = [];
while ($r = mysqli_fetch_assoc($catReport)) $catData[] = $r;

// ---- Most Valuable Products ----
$topValueQ = mysqli_query($conn, "
    SELECT p.product_name, c.category_name,
           p.quantity, p.price,
           (p.quantity * p.price) AS total_value
    FROM products p JOIN categories c ON p.category_id = c.id
    ORDER BY total_value DESC LIMIT 10
");

// ---- Low Stock Items ----
$lowStockQ = mysqli_query($conn, "
    SELECT p.*, c.category_name
    FROM products p JOIN categories c ON p.category_id = c.id
    WHERE p.quantity < 10
    ORDER BY p.quantity ASC
");

include '../includes/header.php';
?>

<div class="page-title-area d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h1>Reports</h1>
        <p>Inventory analytics and stock overview.</p>
    </div>
    <a href="../ajax/export.php?type=report" class="btn btn-success">
        <i class="bi bi-file-earmark-excel me-2"></i>Export Report CSV
    </a>
</div>

<!-- Summary Row -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(59,130,246,0.12);color:#3b82f6"><i class="bi bi-boxes"></i></div>
            <div class="stat-label">Total Products</div>
            <div class="stat-value" style="color:#3b82f6"><?= $totalProducts ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(139,92,246,0.12);color:#8b5cf6"><i class="bi bi-currency-exchange"></i></div>
            <div class="stat-label">Total Value</div>
            <div class="stat-value" style="color:#8b5cf6;font-size:1.3rem"><?= formatPrice($totalValue) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(16,185,129,0.12);color:#10b981"><i class="bi bi-stack"></i></div>
            <div class="stat-label">Total Units</div>
            <div class="stat-value" style="color:#10b981"><?= number_format($totalUnits) ?></div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(239,68,68,0.12);color:#ef4444"><i class="bi bi-exclamation-circle-fill"></i></div>
            <div class="stat-label">Stock Issues</div>
            <div class="stat-value" style="color:#ef4444"><?= $lowStock + $outOfStock ?></div>
            <div class="stat-sub"><?= $outOfStock ?> out of stock, <?= $lowStock ?> low</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Category Breakdown -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-bar-chart-fill me-2 text-primary"></i>Category Breakdown
            </div>
            <div class="card-body">
                <?php foreach ($catData as $cat):
                    $pct = $totalValue > 0 ? ($cat['total_value'] / $totalValue) * 100 : 0;
                ?>
                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fw-semibold" style="font-size:0.875rem"><?= htmlspecialchars($cat['category_name']) ?></span>
                        <span class="text-muted" style="font-size:0.8rem"><?= formatPrice($cat['total_value'] ?? 0) ?></span>
                    </div>
                    <div class="progress" style="height:8px;border-radius:4px;background:var(--border-color)">
                        <div class="progress-bar" style="width:<?= round($pct, 1) ?>%;background:linear-gradient(90deg,#3b82f6,#06b6d4)"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <small class="text-muted"><?= $cat['product_count'] ?> products</small>
                        <small class="text-muted"><?= number_format($cat['total_units'] ?? 0) ?> units</small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Top Value Products -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-trophy-fill me-2 text-warning"></i>Top Products by Value
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Qty</th>
                            <th>Unit Price</th>
                            <th>Total Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rank = 0; while ($p = mysqli_fetch_assoc($topValueQ)): $rank++; ?>
                        <tr>
                            <td>
                                <?php if ($rank <= 3): ?>
                                    <span class="fw-bold" style="color:<?= ['#f59e0b','#94a3b8','#b45309'][$rank-1] ?>"><?= $rank ?></span>
                                <?php else: ?>
                                    <span class="text-muted"><?= $rank ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="product-name"><?= htmlspecialchars($p['product_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($p['category_name']) ?></small>
                            </td>
                            <td class="qty-cell"><?= $p['quantity'] ?></td>
                            <td class="price-cell" style="font-size:0.85rem"><?= formatPrice($p['price']) ?></td>
                            <td class="price-cell fw-bold"><?= formatPrice($p['total_value']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock Table -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-exclamation-triangle-fill me-2 text-warning"></i>Low Stock & Out of Stock Items
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $lsCount = 0; while ($ls = mysqli_fetch_assoc($lowStockQ)): $lsCount++; ?>
                        <tr>
                            <td class="product-name"><?= htmlspecialchars($ls['product_name']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($ls['category_name']) ?></span></td>
                            <td class="qty-cell fw-bold"><?= $ls['quantity'] ?></td>
                            <td class="price-cell"><?= formatPrice($ls['price']) ?></td>
                            <td><?= stockBadge($ls['quantity']) ?></td>
                            <td>
                                <a href="products.php" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil me-1"></i>Restock
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($lsCount === 0): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>All products have sufficient stock!
                        </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
