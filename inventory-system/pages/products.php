<?php
// ============================================
// pages/products.php — Product Management
// ============================================
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle  = 'Products';
$activePage = 'products';
$assetPath  = '../';

// ---- Handle Add / Edit Form POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action'] ?? '';
    $name        = sanitize($_POST['product_name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $quantity    = (int)($_POST['quantity'] ?? 0);
    $price       = (float)($_POST['price'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');

    // Server-side validation
    if (empty($name) || $category_id <= 0 || $quantity < 0 || $price < 0) {
        $formError = 'Please fill in all required fields correctly.';
    } else {
        if ($action === 'add') {
            $stmt = mysqli_prepare($conn,
                "INSERT INTO products (product_name, category_id, quantity, price, description) VALUES (?,?,?,?,?)");
            mysqli_stmt_bind_param($stmt, 'siids', $name, $category_id, $quantity, $price, $description);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header('Location: products.php?success=' . urlencode("Product \"$name\" added successfully!"));
            exit();
        } elseif ($action === 'edit') {
            $id = (int)($_POST['product_id'] ?? 0);
            $stmt = mysqli_prepare($conn,
                "UPDATE products SET product_name=?, category_id=?, quantity=?, price=?, description=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'siidsi', $name, $category_id, $quantity, $price, $description, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header('Location: products.php?success=' . urlencode("Product \"$name\" updated successfully!"));
            exit();
        }
    }
}

// ---- Fetch categories for dropdowns ----
$catsQ = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name");
$categories = [];
while ($c = mysqli_fetch_assoc($catsQ)) $categories[] = $c;

// ---- Search / Filter ----
$search   = sanitize($_GET['search'] ?? '');
$filterCat = (int)($_GET['category'] ?? 0);
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;
$offset   = ($page - 1) * $perPage;

$where = "WHERE 1=1";
$params = [];
$types  = '';

if ($search) {
    $where .= " AND p.product_name LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}
if ($filterCat > 0) {
    $where .= " AND p.category_id = ?";
    $params[] = $filterCat;
    $types .= 'i';
}

// Count total for pagination
$countStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM products p $where");
if ($params) mysqli_stmt_bind_param($countStmt, $types, ...$params);
mysqli_stmt_execute($countStmt);
$totalRows = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['c'];
$totalPages = ceil($totalRows / $perPage);

// Fetch products
$sql = "SELECT p.*, c.category_name FROM products p
        JOIN categories c ON p.category_id = c.id
        $where ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
$params2 = array_merge($params, [$perPage, $offset]);
$types2  = $types . 'ii';
mysqli_stmt_bind_param($stmt, $types2, ...$params2);
mysqli_stmt_execute($stmt);
$products = mysqli_stmt_get_result($stmt);

include '../includes/header.php';
?>

<!-- Page Header -->
<div class="page-title-area d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h1>Products</h1>
        <p>Manage your inventory products — add, edit, and remove items.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetProductForm()">
        <i class="bi bi-plus-lg me-2"></i>Add Product
    </button>
</div>

<?php if (isset($formError)): ?>
<div class="alert alert-danger"><?= $formError ?></div>
<?php endif; ?>

<!-- Search & Filter -->
<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" action="products.php" class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-5">
                <label class="form-label">Search</label>
                <div class="search-wrapper">
                    <i class="bi bi-search search-icon"></i>
                    <input type="text" name="search" class="form-control" placeholder="Search product name..."
                           value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <div class="col-sm-4 col-md-3">
                <label class="form-label">Category</label>
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filterCat == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['category_name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-funnel me-1"></i>Filter
                </button>
                <a href="products.php" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Products Table -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span><i class="bi bi-box-seam-fill me-2 text-primary"></i>
            Product List
            <span class="badge bg-secondary ms-2"><?= $totalRows ?></span>
        </span>
        <a href="../ajax/export.php?type=products" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
        </a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover" id="productsTable">
            <thead>
                <tr>
                    <th data-sort>ID</th>
                    <th data-sort>Product Name</th>
                    <th data-sort>Category</th>
                    <th data-sort>Qty</th>
                    <th data-sort>Price</th>
                    <th data-sort>Added</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($products) > 0): ?>
                <?php while ($p = mysqli_fetch_assoc($products)): ?>
                <tr id="row-<?= $p['id'] ?>">
                    <td class="product-id">#<?= str_pad($p['id'], 3, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <div class="product-name"><?= htmlspecialchars($p['product_name']) ?></div>
                        <?php if ($p['description']): ?>
                        <div class="text-muted" style="font-size:0.75rem"><?= htmlspecialchars(substr($p['description'], 0, 50)) ?>...</div>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($p['category_name']) ?></span></td>
                    <td class="qty-cell"><?= $p['quantity'] ?></td>
                    <td class="price-cell"><?= formatPrice($p['price']) ?></td>
                    <td class="text-muted" style="font-size:0.8rem"><?= date('M d, Y', strtotime($p['created_at'])) ?></td>
                    <td><?= stockBadge($p['quantity']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <button class="btn-action btn-action-edit"
                                    title="Edit"
                                    onclick='editProduct(<?= json_encode($p) ?>)'>
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button class="btn-action btn-action-delete"
                                    title="Delete"
                                    onclick="deleteProduct(<?= $p['id'] ?>, '<?= addslashes($p['product_name']) ?>')">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php else: ?>
                <tr id="noResults">
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox d-block mb-2" style="font-size:2rem"></i>
                        <?= $search || $filterCat ? 'No products match your search.' : 'No products yet. Add your first product!' ?>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="card-body pt-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">
            Showing <?= $offset + 1 ?>–<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> products
        </small>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>&category=<?= $filterCat ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= $filterCat ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>&category=<?= $filterCat ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<!-- ==================== ADD/EDIT MODAL ==================== -->
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="products.php" onsubmit="return validateProductForm()">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="product_id" id="formProductId" value="">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="productModalLabel">
                        <i class="bi bi-box-seam-fill me-2 text-primary"></i>Add New Product
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="product_name" id="product_name"
                                   placeholder="e.g. Laptop ASUS VivoBook" required maxlength="150">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="category_id" id="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Quantity <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="quantity" id="quantity"
                                   placeholder="0" min="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Price (₱) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="price" id="price"
                                   placeholder="0.00" min="0" step="0.01" required>
                        </div>
                        <div class="col-md-4">
                            <!-- Stock preview -->
                            <label class="form-label">Stock Status Preview</label>
                            <div id="stockPreview" class="form-control d-flex align-items-center" style="height:42px">
                                <span class="text-muted">Enter quantity above</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" id="description"
                                      rows="3" placeholder="Optional product description..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="bi bi-plus-lg me-1"></i>Add Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==================== DELETE CONFIRM MODAL ==================== -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content text-center">
            <div class="modal-body p-4">
                <div class="mb-3" style="font-size:2.5rem">🗑️</div>
                <h5 class="fw-bold">Confirm Delete</h5>
                <p class="text-muted mb-0" id="deleteMessage">Are you sure?</p>
            </div>
            <div class="modal-footer justify-content-center gap-2 border-0 pt-0">
                <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>
</div>

<?php
$extraJs = '<script>
// Populate edit form
function editProduct(p) {
    document.getElementById("formAction").value = "edit";
    document.getElementById("formProductId").value = p.id;
    document.getElementById("product_name").value = p.product_name;
    document.getElementById("category_id").value = p.category_id;
    document.getElementById("quantity").value = p.quantity;
    document.getElementById("price").value = p.price;
    document.getElementById("description").value = p.description || "";
    document.getElementById("productModalLabel").innerHTML = \'<i class="bi bi-pencil-fill me-2 text-warning"></i>Edit Product\';
    document.getElementById("submitBtn").innerHTML = \'<i class="bi bi-check-lg me-1"></i>Update Product\';
    updateStockPreview(p.quantity);
    new bootstrap.Modal(document.getElementById("productModal")).show();
}

function resetProductForm() {
    document.getElementById("formAction").value = "add";
    document.getElementById("formProductId").value = "";
    document.getElementById("productModalLabel").innerHTML = \'<i class="bi bi-box-seam-fill me-2 text-primary"></i>Add New Product\';
    document.getElementById("submitBtn").innerHTML = \'<i class="bi bi-plus-lg me-1"></i>Add Product\';
    document.getElementById("stockPreview").innerHTML = \'<span class="text-muted">Enter quantity above</span>\';
    document.querySelector("#productModal form").reset();
}

function updateStockPreview(val) {
    const qty = parseInt(val);
    const el = document.getElementById("stockPreview");
    if (isNaN(qty)) { el.innerHTML = \'<span class="text-muted">Enter quantity above</span>\'; return; }
    if (qty <= 0) el.innerHTML = \'<span class="badge bg-danger">Out of Stock</span>\';
    else if (qty < 10) el.innerHTML = \'<span class="badge bg-warning text-dark">Low Stock (\' + qty + \' units)</span>\';
    else el.innerHTML = \'<span class="badge bg-success">In Stock (\' + qty + \' units)</span>\';
}

document.addEventListener("DOMContentLoaded", function() {
    const qtyInput = document.getElementById("quantity");
    if (qtyInput) qtyInput.addEventListener("input", function(){ updateStockPreview(this.value); });
    initTableSearch("searchInput", "productsTable");
});
</script>';

include '../includes/footer.php';
?>
