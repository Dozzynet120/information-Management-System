<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

// Handle new asset addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_asset'])) {
  $name = $_POST['name'];
  $category = $_POST['category'];
  $value = $_POST['value'];
  $status = $_POST['status'];
  $purchase_date = $_POST['purchase_date'];

  $stmt = $conn->prepare("INSERT INTO assets (name, category, value, status, purchase_date) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("ssdss", $name, $category, $value, $status, $purchase_date);
  $stmt->execute();
  header("Location: assets.php");
  exit();
}

// Handle asset edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
  $id = $_POST['edit_id'];
  $name = $_POST['edit_name'];
  $category = $_POST['edit_category'];
  $value = $_POST['edit_value'];
  $status = $_POST['edit_status'];
  $purchase_date = $_POST['edit_purchase_date'];

  $stmt = $conn->prepare("UPDATE assets SET name=?, category=?, value=?, status=?, purchase_date=? WHERE id=?");
  $stmt->bind_param("ssdssi", $name, $category, $value, $status, $purchase_date, $id);
  $stmt->execute();
  header("Location: assets.php");
  exit();
}

// Filters
$filter_start = $_GET['start'] ?? '';
$filter_end = $_GET['end'] ?? '';
$filter_category = $_GET['category'] ?? '';
$filter_status = $_GET['status'] ?? '';

$query = "SELECT * FROM assets WHERE 1=1";
$params = [];
$types = "";

if ($filter_start && $filter_end) {
  $query .= " AND DATE(purchase_date) BETWEEN ? AND ?";
  $params[] = $filter_start;
  $params[] = $filter_end;
  $types .= "ss";
}

if ($filter_category) {
  $query .= " AND category = ?";
  $params[] = $filter_category;
  $types .= "s";
}

if ($filter_status) {
  $query .= " AND status = ?";
  $params[] = $filter_status;
  $types .= "s";
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$assets = $stmt->get_result();

// Asset stats
$stats = $conn->query("SELECT COUNT(*) as count, SUM(value) as total_value FROM assets")->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
  <title>Asset Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>@media print {.no-print { display: none; }}</style>
</head>
<body>
<div class="container mt-5">
  <h2>Asset Management</h2>

  <!-- Summary -->
  <div class="row row-cols-1 row-cols-md-3 g-3 my-3">
    <div class="col">
      <div class="card bg-primary text-white text-center">
        <div class="card-body">
          <h5>Total Assets</h5>
          <h2><?= $stats['count'] ?></h2>
        </div>
      </div>
    </div>
    <div class="col">
      <div class="card bg-success text-white text-center">
        <div class="card-body">
          <h5>Total Value</h5>
          <h2>₦<?= number_format($stats['total_value'], 2) ?></h2>
        </div>
      </div>
    </div>
  </div>

  <!-- Add Asset Form -->
  <form method="POST" class="card p-4 mb-4">
    <h5>Add New Asset</h5>
    <div class="row g-2">
      <div class="col-md-3"><input type="text" name="name" class="form-control" placeholder="Asset Name" required></div>
      <div class="col-md-2"><input type="text" name="category" class="form-control" placeholder="Category" required></div>
      <div class="col-md-2"><input type="number" step="0.01" name="value" class="form-control" placeholder="Value" required></div>
      <div class="col-md-2">
        <select name="status" class="form-control" required>
          <option value="">Status</option>
          <option value="Active">Active</option>
          <option value="Maintenance">Maintenance</option>
          <option value="Retired">Retired</option>
        </select>
      </div>
      <div class="col-md-2"><input type="date" name="purchase_date" class="form-control" required></div>
      <div class="col-md-1"><button type="submit" name="add_asset" class="btn btn-success w-100">Add</button></div>
    </div>
  </form>

  <!-- Filters -->
  <form class="row g-2 mb-4" method="GET">
    <div class="col-md-2"><input type="date" name="start" class="form-control" value="<?= $filter_start ?>"></div>
    <div class="col-md-2"><input type="date" name="end" class="form-control" value="<?= $filter_end ?>"></div>
    <div class="col-md-2"><input type="text" name="category" class="form-control" placeholder="Category" value="<?= $filter_category ?>"></div>
    <div class="col-md-2">
      <select name="status" class="form-control">
        <option value="">All Status</option>
        <option <?= $filter_status === 'Active' ? 'selected' : '' ?>>Active</option>
        <option <?= $filter_status === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
        <option <?= $filter_status === 'Retired' ? 'selected' : '' ?>>Retired</option>
      </select>
    </div>
    <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Filter</button></div>
    <div class="col-md-2"><a href="export_assets_csv.php" class="btn btn-outline-success w-100">Export CSV</a></div>
  </form>

  <!-- Assets Table -->
  <div class="table-responsive">
    <table class="table table-bordered table-striped table-sm">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Category</th>
          <th>Value</th>
          <th>Status</th>
          <th>Purchase Date</th>
          <th>Edit</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($a = $assets->fetch_assoc()): ?>
          <tr>
            <td><?= $a['id'] ?></td>
            <td><?= htmlspecialchars($a['name']) ?></td>
            <td><?= htmlspecialchars($a['category']) ?></td>
            <td>₦<?= number_format($a['value'], 2) ?></td>
            <td><?= $a['status'] ?></td>
            <td><?= $a['purchase_date'] ?></td>
            <td>
              <form method="POST" class="d-flex gap-1">
                <input type="hidden" name="edit_id" value="<?= $a['id'] ?>">
                <input type="text" name="edit_name" value="<?= htmlspecialchars($a['name']) ?>" class="form-control form-control-sm" required>
                <input type="text" name="edit_category" value="<?= $a['category'] ?>" class="form-control form-control-sm" required>
                <input type="number" step="0.01" name="edit_value" value="<?= $a['value'] ?>" class="form-control form-control-sm" required>
                <select name="edit_status" class="form-control form-control-sm" required>
                  <option <?= $a['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                  <option <?= $a['status'] === 'Maintenance' ? 'selected' : '' ?>>Maintenance</option>
                  <option <?= $a['status'] === 'Retired' ? 'selected' : '' ?>>Retired</option>
                </select>
                <input type="date" name="edit_purchase_date" value="<?= $a['purchase_date'] ?>" class="form-control form-control-sm" required>
                <button type="submit" class="btn btn-sm btn-warning">Save</button>
              </form>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
