<?php
include 'db.php';
session_start();

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename=sales_export.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['ID', 'Product', 'Quantity', 'Price', 'Total', 'Sold By', 'Date']);

$query = "SELECT s.*, i.product_name, u.username 
          FROM sales s 
          LEFT JOIN inventory i ON s.product_id = i.id 
          LEFT JOIN users u ON s.sold_by = u.id";
$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['id'],
        $row['product_name'],
        $row['quantity'],
        $row['price'],
        $row['total'],
        $row['username'],
        $row['sold_at']
    ]);
}
fclose($output);
exit();