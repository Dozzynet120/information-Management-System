<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

$supplierId = (int)($_GET['id'] ?? 0);
$res = $conn->query("SELECT * FROM suppliers WHERE id = $supplierId");
$supplier = $res->fetch_assoc();

if (!$supplier) {
  echo "Invalid supplier.";
  exit;
}

$items = $conn->query("SELECT * FROM inventory WHERE supplier_id = $supplierId");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Purchase Receipt</title>
  <style>
    body { font-family: Arial; }
    .receipt { width: 300px; margin: auto; padding: 10px; border: 1px dashed #000; }
    .title { text-align: center; font-weight: bold; margin-bottom: 10px; }
    .footer { text-align: center; font-size: small; margin-top: 10px; }
    table { width: 100%; font-size: small; }
    table, th, td { border-collapse: collapse; }
  </style>
</head>
<body>
<div class="receipt">
  <div class="title">Supplier Purchase Receipt</div>
  <strong>Supplier:</strong> <?= htmlspecialchars($supplier['name']) ?><br>
  <strong>Contact:</strong> <?= $supplier['contact'] ?><br>
  <strong>Date:</strong> <?= date("Y-m-d H:i") ?><br>
  <hr>
  <table>
    <thead>
      <tr><th>Item</th><th>Qty</th><th>Price</th></tr>
    </thead>
    <tbody>
      <?php
      $total = 0;
      while ($item = $items->fetch_assoc()):
        $line = $item['stock_qty'] * $item['price'];
        $total += $line;
      ?>
        <tr>
          <td><?= htmlspecialchars($item['product_name']) ?></td>
          <td><?= $item['stock_qty'] ?></td>
          <td>₦<?= number_format($item['price'] * $item['stock_qty'], 2) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
  <hr>
  <strong>Total: ₦<?= number_format($total, 2) ?></strong>
  <div class="footer">Thank you!</div>
</div>
<script>window.print();</script>
</body>
</html>
