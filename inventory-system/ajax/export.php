<?php
// ajax/export.php — Export inventory to CSV
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php'); exit();
}

$type = $_GET['type'] ?? 'products';

if ($type === 'products') {
    $filename = 'inventory_products_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv');
    header("Content-Disposition: attachment; filename=\"$filename\"");

    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Product Name', 'Category', 'Quantity', 'Price (PHP)', 'Status', 'Description', 'Date Added']);

    $q = mysqli_query($conn, "
        SELECT p.id, p.product_name, c.category_name, p.quantity, p.price,
               CASE WHEN p.quantity=0 THEN 'Out of Stock' WHEN p.quantity<10 THEN 'Low Stock' ELSE 'In Stock' END AS status,
               p.description, p.created_at
        FROM products p JOIN categories c ON p.category_id = c.id
        ORDER BY p.id
    ");
    while ($row = mysqli_fetch_assoc($q)) {
        fputcsv($out, [
            '#' . str_pad($row['id'], 3, '0', STR_PAD_LEFT),
            $row['product_name'],
            $row['category_name'],
            $row['quantity'],
            number_format($row['price'], 2),
            $row['status'],
            $row['description'],
            date('Y-m-d', strtotime($row['created_at']))
        ]);
    }
    fclose($out);

} elseif ($type === 'report') {
    $filename = 'inventory_report_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv');
    header("Content-Disposition: attachment; filename=\"$filename\"");

    $out = fopen('php://output', 'w');
    fputcsv($out, ['=== InvenTrack Inventory Report ===', '', '', '', '']);
    fputcsv($out, ['Generated:', date('Y-m-d H:i:s'), '', '', '']);
    fputcsv($out, ['', '', '', '', '']);
    fputcsv($out, ['Category', 'Products', 'Total Units', 'Total Value (PHP)']);

    $q = mysqli_query($conn, "
        SELECT c.category_name, COUNT(p.id) AS cnt, SUM(p.quantity) AS units,
               SUM(p.quantity*p.price) AS val
        FROM categories c LEFT JOIN products p ON p.category_id=c.id
        GROUP BY c.id ORDER BY val DESC
    ");
    while ($r = mysqli_fetch_assoc($q)) {
        fputcsv($out, [
            $r['category_name'],
            $r['cnt'],
            $r['units'] ?? 0,
            number_format($r['val'] ?? 0, 2)
        ]);
    }
    fclose($out);
}
exit();
?>
