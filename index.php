<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';
requireLoginRoot();

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
$assetPath  = './';

$totalProducts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products"))['c'];
$totalCats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM categories"))['c'];
$lowStock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products WHERE quantity < 10 AND quantity > 0"))['c'];
$outOfStock = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products WHERE quantity = 0"))['c'];
$totalValue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(quantity * price) AS v FROM products"))['v'] ?? 0;

$recentQ = mysqli_query($conn, "
    SELECT p.*, c.category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    ORDER BY p.created_at DESC
    LIMIT 5
");

$lowStockQ = mysqli_query($conn, "
    SELECT p.*, c.category_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.quantity < 10
    ORDER BY p.quantity ASC
    LIMIT 5
");

$catBreakdownQ = mysqli_query($conn, "
    SELECT c.category_name, COUNT(p.id) AS product_count, SUM(p.quantity) AS total_qty
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY product_count DESC
");

include 'includes/header.php';
?>

<!-- Page Title -->
<div class="page-title-area">
    <h1>Dashboard</h1>
    <p>Welcome back, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?></strong>! Here's your inventory overview.</p>
</div>

<?php if ($lowStock > 0 || $outOfStock > 0): ?>
<div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-exclamation-triangle-fill flex-shrink-0"></i>
    <div>
        <?php if ($outOfStock > 0): ?>
            <strong><?= $outOfStock ?> product(s) are out of stock.</strong>
        <?php endif; ?>
        <?php if ($lowStock > 0): ?>
            <strong><?= $lowStock ?> product(s) have low stock (below 10 units).</strong>
        <?php endif; ?>
        <a href="pages/products.php" class="alert-link ms-1">View products →</a>
    </div>
</div>
<?php endif; ?>

<!-- ---- Stat Cards ---- -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(59,130,246,0.12);color:#3b82f6">
                <i class="bi bi-box-seam-fill"></i>
            </div>
            <div class="stat-label">Total Products</div>
            <div class="stat-value" style="color:#3b82f6"><?= $totalProducts ?></div>
            <div class="stat-sub"><a href="pages/products.php" class="text-decoration-none text-muted">View all products →</a></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(16,185,129,0.12);color:#10b981">
                <i class="bi bi-tags-fill"></i>
            </div>
            <div class="stat-label">Categories</div>
            <div class="stat-value" style="color:#10b981"><?= $totalCats ?></div>
            <div class="stat-sub"><a href="pages/categories.php" class="text-decoration-none text-muted">Manage categories →</a></div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div>
            <div class="stat-label">Low Stock</div>
            <div class="stat-value" style="color:#f59e0b"><?= $lowStock ?></div>
            <div class="stat-sub">
                <?= $outOfStock ?> out of stock
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-card-icon" style="background:rgba(139,92,246,0.12);color:#8b5cf6">
                <i class="bi bi-currency-dollar"></i>
            </div>
            <div class="stat-label">Inventory Value</div>
            <div class="stat-value" style="color:#8b5cf6;font-size:1.4rem"><?= formatPrice($totalValue) ?></div>
            <div class="stat-sub">Total stock value</div>
        </div>
    </div>
</div>

<!-- ---- Two Columns ---- -->
<div class="row g-4">

    <!-- Recent Products -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-clock-history me-2 text-primary"></i>Recently Added Products</span>
                <a href="pages/products.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Qty</th>
                            <th>Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($recentQ)): ?>
                        <tr>
                            <td class="product-name"><?= htmlspecialchars($row['product_name']) ?></td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($row['category_name']) ?></span></td>
                            <td class="qty-cell"><?= $row['quantity'] ?></td>
                            <td class="price-cell"><?= formatPrice($row['price']) ?></td>
                            <td><?= stockBadge($row['quantity']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($totalProducts == 0): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No products yet. <a href="pages/products.php">Add one →</a></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Low Stock & Category Breakdown -->
    <div class="col-lg-5">

        <!-- Low Stock Alert -->
        <?php if (mysqli_num_rows($lowStockQ) > 0): ?>
        <div class="card mb-4">
            <div class="card-header">
                <i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>Low Stock Alert
            </div>
            <div class="card-body p-0">
                <?php while ($ls = mysqli_fetch_assoc($lowStockQ)): ?>
                <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom border-color">
                    <div>
                        <div class="fw-semibold" style="font-size:0.875rem"><?= htmlspecialchars($ls['product_name']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem"><?= htmlspecialchars($ls['category_name']) ?></div>
                    </div>
                    <?= stockBadge($ls['quantity']) ?>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Category Breakdown -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pie-chart-fill text-success me-2"></i>Category Breakdown
            </div>
            <div class="card-body p-0">
                <?php while ($cat = mysqli_fetch_assoc($catBreakdownQ)): ?>
                <div class="d-flex align-items-center justify-content-between px-4 py-3 border-bottom border-color">
                    <span style="font-size:0.875rem"><?= htmlspecialchars($cat['category_name']) ?></span>
                    <div class="text-end">
                        <div class="fw-bold" style="font-size:0.875rem"><?= $cat['product_count'] ?> products</div>
                        <div class="text-muted" style="font-size:0.75rem"><?= $cat['total_qty'] ?? 0 ?> units</div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
