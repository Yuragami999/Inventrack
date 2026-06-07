<?php
// ajax/delete_category.php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    echo json_encode(['success' => false, 'message' => 'Invalid method.']); exit();
}
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']); exit();
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid ID.']); exit();
}

// Check if category has products
$check = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM products WHERE category_id = ?");
mysqli_stmt_bind_param($check, 'i', $id);
mysqli_stmt_execute($check);
$count = mysqli_fetch_assoc(mysqli_stmt_get_result($check))['c'];

if ($count > 0) {
    echo json_encode(['success' => false, 'message' => "Cannot delete: category has $count product(s) assigned."]);
    exit();
}

$stmt = mysqli_prepare($conn, "DELETE FROM categories WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
$ok = mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

echo json_encode(['success' => $ok && $affected > 0, 'message' => $ok && $affected > 0 ? 'Deleted.' : 'Not found.']);
?>
