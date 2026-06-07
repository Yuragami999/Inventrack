<?php
// ============================================
// pages/categories.php — Category Management
// ============================================
require_once '../includes/config.php';
require_once '../includes/functions.php';
requireLogin();

$pageTitle  = 'Categories';
$activePage = 'categories';
$assetPath  = '../';

// ---- Handle Add / Edit POST ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = $_POST['action'] ?? '';
    $name        = sanitize($_POST['category_name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');

    if (empty($name)) {
        $formError = 'Category name is required.';
    } else {
        if ($action === 'add') {
            $stmt = mysqli_prepare($conn, "INSERT INTO categories (category_name, description) VALUES (?,?)");
            mysqli_stmt_bind_param($stmt, 'ss', $name, $description);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header('Location: categories.php?success=' . urlencode("Category \"$name\" added!"));
            exit();
        } elseif ($action === 'edit') {
            $id = (int)($_POST['category_id'] ?? 0);
            $stmt = mysqli_prepare($conn, "UPDATE categories SET category_name=?, description=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, 'ssi', $name, $description, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            header('Location: categories.php?success=' . urlencode("Category updated!"));
            exit();
        }
    }
}

// ---- Fetch categories with product count ----
$catsQ = mysqli_query($conn, "
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.category_name
");

include '../includes/header.php';
?>

<div class="page-title-area d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h1>Categories</h1>
        <p>Organize your products by managing inventory categories.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal" onclick="resetCategoryForm()">
        <i class="bi bi-plus-lg me-2"></i>Add Category
    </button>
</div>

<?php if (isset($formError)): ?>
<div class="alert alert-danger"><?= $formError ?></div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <i class="bi bi-tags-fill me-2 text-success"></i>Category List
    </div>
    <div class="table-responsive">
        <table class="table table-hover" id="categoryTable">
            <thead>
                <tr>
                    <th data-sort>ID</th>
                    <th data-sort>Category Name</th>
                    <th data-sort>Description</th>
                    <th data-sort>Products</th>
                    <th data-sort>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $count = 0; while ($cat = mysqli_fetch_assoc($catsQ)): $count++; ?>
                <tr id="cat-row-<?= $cat['id'] ?>">
                    <td class="product-id">#<?= str_pad($cat['id'], 3, '0', STR_PAD_LEFT) ?></td>
                    <td class="product-name">
                        <i class="bi bi-tag-fill me-2 text-success"></i>
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </td>
                    <td class="text-muted" style="font-size:0.85rem">
                        <?= $cat['description'] ? htmlspecialchars($cat['description']) : '<em>No description</em>' ?>
                    </td>
                    <td>
                        <span class="badge bg-primary"><?= $cat['product_count'] ?> items</span>
                    </td>
                    <td class="text-muted" style="font-size:0.8rem">
                        <?= date('M d, Y', strtotime($cat['created_at'])) ?>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <button class="btn-action btn-action-edit" title="Edit"
                                    onclick='editCategory(<?= json_encode($cat) ?>)'>
                                <i class="bi bi-pencil-fill"></i>
                            </button>
                            <button class="btn-action btn-action-delete" title="Delete"
                                    onclick="deleteCategory(<?= $cat['id'] ?>, '<?= addslashes($cat['category_name']) ?>')">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($count === 0): ?>
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-tags d-block mb-2" style="font-size:2rem"></i>
                        No categories yet. Add your first category!
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD/EDIT MODAL -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="categories.php" onsubmit="return validateCategoryForm()">
                <input type="hidden" name="action" id="catFormAction" value="add">
                <input type="hidden" name="category_id" id="catFormId" value="">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="catModalLabel">
                        <i class="bi bi-tag-fill me-2 text-success"></i>Add Category
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="category_name" id="category_name"
                               placeholder="e.g. Electronics" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" id="cat_description" rows="3"
                                  placeholder="Optional description..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="catSubmitBtn">
                        <i class="bi bi-plus-lg me-1"></i>Add Category
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DELETE MODAL -->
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
function editCategory(cat) {
    document.getElementById("catFormAction").value = "edit";
    document.getElementById("catFormId").value = cat.id;
    document.getElementById("category_name").value = cat.category_name;
    document.getElementById("cat_description").value = cat.description || "";
    document.getElementById("catModalLabel").innerHTML = \'<i class="bi bi-pencil-fill me-2 text-warning"></i>Edit Category\';
    document.getElementById("catSubmitBtn").innerHTML = \'<i class="bi bi-check-lg me-1"></i>Update Category\';
    new bootstrap.Modal(document.getElementById("categoryModal")).show();
}

function resetCategoryForm() {
    document.getElementById("catFormAction").value = "add";
    document.getElementById("catFormId").value = "";
    document.getElementById("catModalLabel").innerHTML = \'<i class="bi bi-tag-fill me-2 text-success"></i>Add Category\';
    document.getElementById("catSubmitBtn").innerHTML = \'<i class="bi bi-plus-lg me-1"></i>Add Category\';
    document.querySelector("#categoryModal form").reset();
}
</script>';

include '../includes/footer.php';
?>
