<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

// PURCHASE SUMMARY
$totalPurchases = 0;
$totalPurchaseValue = 0.00;
$monthlyPurchaseValue = 0.00;

if ($conn->query("SHOW TABLES LIKE 'purchases'")->num_rows > 0) {
  $totalPurchasesRes = $conn->query("SELECT COUNT(*) as total FROM purchases");
  if ($totalPurchasesRes) $totalPurchases = $totalPurchasesRes->fetch_assoc()['total'] ?? 0;

  $totalPurchaseValRes = $conn->query("SELECT SUM(quantity * unit_price) as total_value FROM purchases");
  if ($totalPurchaseValRes) $totalPurchaseValue = $totalPurchaseValRes->fetch_assoc()['total_value'] ?? 0.00;

  $currentMonth = date('Y-m');
  $monthlyPurchaseValRes = $conn->query("SELECT SUM(quantity * unit_price) as month_value FROM purchases WHERE DATE_FORMAT(purchase_date, '%Y-%m') = '$currentMonth'");
  if ($monthlyPurchaseValRes) $monthlyPurchaseValue = $monthlyPurchaseValRes->fetch_assoc()['month_value'] ?? 0.00;
}

// Inventory Summary
$totalItems = 0;
$lowStockCount = 0;
$outOfStockCount = 0;
$lowStockItems = [];

$res = $conn->query("SELECT * FROM inventory");
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $totalItems++;
    if ($row['stock_qty'] < 5 && $row['stock_qty'] > 0) {
      $lowStockCount++;
      $lowStockItems[] = $row['product_name'] . " ({$row['stock_qty']})";
    } elseif ($row['stock_qty'] == 0) {
      $outOfStockCount++;
      $lowStockItems[] = $row['product_name'] . " (Out of stock)";
    }
  }
}

// Supplier count
$supplierCount = 0;
$supplierRes = $conn->query("SELECT COUNT(*) AS total FROM suppliers");
if ($supplierRes) $supplierCount = $supplierRes->fetch_assoc()['total'];

// Total expenses
$totalExpense = 0;
$expenseRes = $conn->query("SELECT SUM(amount) AS total_expense FROM expenses");
if ($expenseRes) $totalExpense = $expenseRes->fetch_assoc()['total_expense'] ?? 0;

// Asset summary
$totalAssets = 0;
$totalAssetValue = 0;
$assetRes = $conn->query("SELECT COUNT(*) AS total_assets, SUM(value) AS total_value FROM assets");
if ($assetRes) {
  $assetData = $assetRes->fetch_assoc();
  $totalAssets = $assetData['total_assets'] ?? 0;
  $totalAssetValue = $assetData['total_value'] ?? 0;
}

// Task Summary
$task_total = $conn->query("SELECT COUNT(*) as count FROM tasks")->fetch_assoc()['count'] ?? 0;
$task_pending = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Pending'")->fetch_assoc()['count'] ?? 0;
$task_progress = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'In Progress'")->fetch_assoc()['count'] ?? 0;
$task_completed = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE status = 'Completed'")->fetch_assoc()['count'] ?? 0;

// Sales Report
$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
$stmt = $conn->prepare("SELECT s.*, i.product_name FROM sales s JOIN inventory i ON s.product_id = i.id WHERE DATE(s.sold_at) BETWEEN ? AND ?");
$stmt->bind_param("ss", $start, $end);
$stmt->execute();
$salesResult = $stmt->get_result();

$totalSales = 0;
$totalQtySold = 0;
$salesRows = [];
while ($s = $salesResult->fetch_assoc()) {
  $totalSales += $s['total'];
  $totalQtySold += $s['quantity'];
  $salesRows[] = $s;
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>IMS Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid d-flex justify-content-between align-items-center">
    <a class="navbar-brand d-flex align-items-center" href="#">
      <img src="assets/logo.png" alt="IMS Logo" width="30" height="30" class="me-2">
      IMS Dashboard
    </a>
    <div>
      <a href="profile.php" class="btn btn-outline-light btn-sm">Edit Profile</a>
      <a href="logout.php" class="btn btn-sm btn-light">Logout</a>
    </div>
  </div>
</nav>

<div class="container mt-4">

  <?php if (!empty($lowStockItems)): ?>
    <div class="alert alert-warning">
      <strong>⚠️ Low Stock Alert:</strong><br>
      <?= implode(', ', $lowStockItems); ?>
    </div>
  <?php endif; ?>

  <!-- Dashboard Cards -->
  <div class="row row-cols-1 row-cols-md-4 g-3 mb-4">
    <div class="col">
      <div class="card bg-primary text-white text-center">
        <div class="card-body">
          <h5>Total Items</h5>
          <h2><?= $totalItems ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-warning text-dark text-center">
        <div class="card-body">
          <h5>Low Stock</h5>
          <h2><?= $lowStockCount ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-danger text-white text-center">
        <div class="card-body">
          <h5>Out of Stock</h5>
          <h2><?= $outOfStockCount ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-success text-white text-center">
        <div class="card-body">
          <h5>Suppliers</h5>
          <h2><?= $supplierCount ?></h2>
        </div>
      </div>
    </div>
  </div>

  <div class="row row-cols-1 row-cols-md-4 g-3 mb-4">
    <div class="col">
      <div class="card bg-secondary text-white text-center">
        <div class="card-body">
          <h5>Expenses</h5>
          <h2>₦<?= number_format($totalExpense, 2) ?></h2>
          <a href="expenses.php" class="btn btn-outline-light btn-sm mt-2">View</a>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-info text-white text-center">
        <div class="card-body">
          <h5>Assets</h5>
          <h2><?= $totalAssets ?></h2>
          <p class="mt-2">₦<?= number_format($totalAssetValue, 2) ?></p>
          <a href="export_assets_pdf.php" class="btn btn-outline-light btn-sm mt-1">Export PDF</a>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card text-bg-secondary text-center">
        <div class="card-body">
          <h5>Purchases</h5>
          <h2><?= $totalPurchases ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card text-bg-light text-center">
        <div class="card-body">
          <h5>Purchase Value</h5>
          <h2>₦<?= number_format($totalPurchaseValue, 2) ?></h2>
          <small>This month: ₦<?= number_format($monthlyPurchaseValue, 2) ?></small>
        </div>
      </div>
    </div>
  </div>

  <!-- Task Summary Cards -->
  <div class="row row-cols-1 row-cols-md-4 g-3 mb-4">
    <div class="col">
      <div class="card bg-dark text-white text-center">
        <div class="card-body">
          <h5>Total Tasks</h5>
          <h2><?= $task_total ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-warning text-dark text-center">
        <div class="card-body">
          <h5>Pending Tasks</h5>
          <h2><?= $task_pending ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-info text-white text-center">
        <div class="card-body">
          <h5>In Progress</h5>
          <h2><?= $task_progress ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-success text-white text-center">
        <div class="card-body">
          <h5>Completed</h5>
          <h2><?= $task_completed ?></h2>
        </div>
      </div>
    </div>
  </div>

  <!-- Inventory Chart -->
  <div class="mb-4">
    <canvas id="stockChart" height="100"></canvas>
    <script>
      const ctx = document.getElementById('stockChart').getContext('2d');
      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: ['Total', 'Low Stock', 'Out of Stock'],
          datasets: [{
            label: 'Inventory Overview',
            data: [<?= $totalItems ?>, <?= $lowStockCount ?>, <?= $outOfStockCount ?>],
            backgroundColor: ['#0d6efd', '#ffc107', '#dc3545']
          }]
        },
        options: {
          scales: { y: { beginAtZero: true } }
        }
      });
    </script>
  </div>

  <!-- Quick Links -->
  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card p-3">
        <h4>Inventory</h4>
        <a href="inventory.php" class="btn btn-primary">Manage Inventory</a>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3">
        <h4>Attendance</h4>
        <a href="attendance.php" class="btn btn-success">Clock In / Out</a>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card p-3">
        <h4>Sales</h4>
        <a href="sales.php" class="btn btn-info">Sales Report</a>
      </div>
    </div>
  </div>

  <!-- Sales Summary -->
  <div class="card mb-4">
    <div class="card-header bg-light">
      <h5>Sales Summary</h5>
    </div>
    <div class="card-body">
      <form method="GET" class="row g-3">
        <div class="col-md-4">
          <input type="date" name="start" value="<?= $start ?>" class="form-control" required>
        </div>
        <div class="col-md-4">
          <input type="date" name="end" value="<?= $end ?>" class="form-control" required>
        </div>
        <div class="col-md-2">
          <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>
        <div class="col-md-2">
          <a href="export_sales_csv.php?start=<?= $start ?>&end=<?= $end ?>" class="btn btn-success w-100">Export CSV</a>
        </div>
      </form>
      <hr>
      <h6>Total Sales: ₦<?= number_format($totalSales, 2) ?> | Quantity Sold: <?= $totalQtySold ?></h6>
      <div class="table-responsive mt-3">
        <table class="table table-bordered table-sm">
          <thead class="table-secondary">
            <tr>
              <th>Product</th>
              <th>Qty</th>
              <th>Price</th>
              <th>Total</th>
              <th>Sold At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($salesRows as $s): ?>
              <tr>
                <td><?= htmlspecialchars($s['product_name']) ?></td>
                <td><?= $s['quantity'] ?></td>
                <td>₦<?= $s['price'] ?></td>
                <td>₦<?= $s['total'] ?></td>
                <td><?= $s['sold_at'] ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($salesRows)): ?>
              <tr><td colspan="5" class="text-center text-muted">No sales in this period.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>
</body>
</html>
