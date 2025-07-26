<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

// Fetch all sales with product and user info
$sql = "
  SELECT 
    s.id, 
    i.product_name, 
    s.quantity, 
    s.price, 
    s.total, 
    u.username AS sold_by, 
    s.sold_at
  FROM sales s
  JOIN inventory i ON s.product_id = i.id
  JOIN users u ON s.sold_by = u.id
  ORDER BY s.sold_at DESC
";
$sales = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Sales Report</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    @media print {
      .no-print {
        display: none;
      }
    }
  </style>
</head>
<body>
<div class="container mt-5">
  <h2>Sales Report</h2>
  <div class="mb-3 no-print">
    <a href="add_sale.php" class="btn btn-success">➕ Add Sale</a>
    <a href="index.php" class="btn btn-secondary">🏠 Back to Dashboard</a>
    <button onclick="window.print()" class="btn btn-outline-primary">🖨️ Print</button>
  </div>

  <?php if ($sales && $sales->num_rows > 0): ?>
    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead class="table-dark">
          <tr>
            <th>ID</th>
            <th>Product</th>
            <th>Qty</th>
            <th>Price (₦)</th>
            <th>Total (₦)</th>
            <th>Sold By</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $sales->fetch_assoc()): ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td><?= htmlspecialchars($row['product_name']) ?></td>
              <td><?= $row['quantity'] ?></td>
              <td><?= number_format($row['price'], 2) ?></td>
              <td><?= number_format($row['total'], 2) ?></td>
              <td><?= htmlspecialchars($row['sold_by']) ?></td>
              <td><?= date("d M Y, h:i A", strtotime($row['sold_at'])) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="alert alert-info">No sales recorded yet.</div>
  <?php endif; ?>
</div>
</body>
</html>
