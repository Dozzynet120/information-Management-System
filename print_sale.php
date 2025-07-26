<?php
include 'db.php';
session_start();

$id = intval($_GET['id']);
$result = $conn->query("SELECT s.*, i.product_name, u.username 
                        FROM sales s 
                        LEFT JOIN inventory i ON s.product_id = i.id 
                        LEFT JOIN users u ON s.sold_by = u.id 
                        WHERE s.id = $id");

if (!$result->num_rows) {
  echo "Sale not found."; exit;
}

$row = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
  <title>Sale Receipt</title>
  <style>
    body { font-family: Arial; padding: 20px; }
    .receipt-box { border: 1px solid #333; padding: 20px; width: 300px; }
    .header { font-size: 20px; font-weight: bold; margin-bottom: 10px; }
  </style>
</head>
<body onload="window.print()">
  <div class="receipt-box">
    <div class="header">Sales Receipt</div>
    <p><strong>Date:</strong> <?= $row['sold_at'] ?></p>
    <p><strong>Product:</strong> <?= htmlspecialchars($row['product_name']) ?></p>
    <p><strong>Qty:</strong> <?= $row['quantity'] ?></p>
    <p><strong>Price:</strong> ₦<?= $row['price'] ?></p>
    <p><strong>Total:</strong> ₦<?= $row['total'] ?></p>
    <p><strong>Sold by:</strong> <?= htmlspecialchars($row['username']) ?></p>
  </div>
</body>
</html>