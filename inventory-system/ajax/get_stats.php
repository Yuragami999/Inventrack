<?php
// ajax/get_stats.php
require_once '../includes/config.php';
header('Content-Type: application/json');

$low = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products WHERE quantity < 10"))['c'];
$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM products"))['c'];

echo json_encode(['low_stock' => (int)$low, 'total' => (int)$total]);
?>
