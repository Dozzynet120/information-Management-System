<?php
include 'db.php';
session_start();

// Redirect if not logged in
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

$user = $_SESSION['user'];
$isAdmin = $user['role'] === 'admin';
?>

<!DOCTYPE html>
<html>
<head>
  <title>Inventory</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <style>
    .toast-container {
      position: fixed;
      top: 1rem;
      right: 1rem;
      z-index: 9999;
    }
  </style>
</head>
<body>

<div class="toast-container">
  <?php if (isset($_SESSION['message'])): ?>
    <div class="toast align-items-center text-white bg-success show" role="alert">
      <div class="d-flex">
        <div class="toast-body"><?= $_SESSION['message']; unset($_SESSION['message']); ?></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>
  <?php endif; ?>
</div>

<div class="container mt-4">
  <h2>Inventory Management</h2>

  <!-- Add Inventory Form (Admins only) -->
  <?php if ($isAdmin): ?>
  <form method="POST" action="inventory.php" class="row g-2">
    <div class="col-md-3">
      <input type="text" name="product" placeholder="Product Name" class="form-control" required>
    </div>
    <div class="col-md-2">
      <input type="number" name="qty" placeholder="Quantity" class="form-control" required>
    </div>
    <div class="col-md-2">
      <input type="number" name="price" placeholder="Price" class="form-control" required>
    </div>
    <div class="col-md-3">
      <div class="d-flex gap-2">
        <select name="supplier_id" class="form-control" required>
          <option value="">Select Supplier</option>
          <?php
            $suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
            while ($s = $suppliers->fetch_assoc()) {
              echo "<option value='{$s['id']}'>" . htmlspecialchars($s['name']) . "</option>";
            }
          ?>
        </select>
        <a href="add_supplier.php" class="btn btn-outline-secondary" title="Add New Supplier">+</a>
      </div>
    </div>
    <div class="col-md-2">
      <button name="add" class="btn btn-primary w-100">Add</button>
    </div>
  </form>
  <?php else: ?>
  <div class="alert alert-warning">Only admins can add inventory items.</div>
  <?php endif; ?>

  <hr>

  <!-- Search Bar -->
  <form method="GET" class="mb-3">
    <div class="row g-2">
      <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Search product..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-info w-100">Search</button>
      </div>
    </div>
  </form>

  <a href="export_csv.php" class="btn btn-success mb-3">Export to CSV</a>

  <!-- Inventory Table -->
  <table class="table table-bordered">
    <thead class="table-dark">
      <tr>
        <th>Product</th>
        <th>Qty</th>
        <th>Price</th>
        <th>Supplier</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php
    // Handle Add
    if (isset($_POST['add']) && $isAdmin) {
      $p = $conn->real_escape_string($_POST['product']);
      $q = intval($_POST['qty']);
      $pr = floatval($_POST['price']);
      $supplier_id = intval($_POST['supplier_id']);
      $conn->query("INSERT INTO inventory (product_name, stock_qty, price, supplier_id) VALUES ('$p', $q, $pr, $supplier_id)");

      // Log it
      $uid = $user['id'];
      $conn->query("INSERT INTO inventory_logs (user_id, action, product_name, quantity, price) VALUES ($uid, 'add', '$p', $q, $pr)");

      $_SESSION['message'] = "Item added successfully!";
      header("Location: inventory.php");
      exit();
    }

    // Handle Delete
    if (isset($_GET['delete']) && $isAdmin) {
      $id = intval($_GET['delete']);
      $item = $conn->query("SELECT * FROM inventory WHERE id = $id")->fetch_assoc();
      if ($item) {
        $conn->query("DELETE FROM inventory WHERE id = $id");

        // Log delete
        $uid = $user['id'];
        $conn->query("INSERT INTO inventory_logs (user_id, action, product_name, quantity, price) 
                      VALUES ($uid, 'delete', '{$item['product_name']}', {$item['stock_qty']}, {$item['price']})");

        $_SESSION['message'] = "Item deleted!";
      } else {
        $_SESSION['message'] = "Item not found.";
      }
      header("Location: inventory.php");
      exit();
    }

    // Search and Display
    $search = $conn->real_escape_string($_GET['search'] ?? '');
    $query = "SELECT inventory.*, suppliers.name AS supplier_name 
              FROM inventory 
              LEFT JOIN suppliers ON inventory.supplier_id = suppliers.id";
    if (!empty($search)) {
      $query .= " WHERE inventory.product_name LIKE '%$search%'";
    }

    $res = $conn->query($query);
    while ($row = $res->fetch_assoc()) {
      $status = $row['stock_qty'] < 5 ? '<span class="badge bg-danger">Low Stock</span>' : '<span class="badge bg-success">OK</span>';
      echo "<tr>
              <td>" . htmlspecialchars($row['product_name']) . "</td>
              <td>{$row['stock_qty']}</td>
              <td>{$row['price']}</td>
              <td>" . htmlspecialchars($row['supplier_name'] ?? 'N/A') . "</td>
              <td>$status</td>
              <td>";
      if ($isAdmin) {
        echo "<a href='edit_item.php?id={$row['id']}' class='btn btn-sm btn-warning'>Edit</a>
              <a href='inventory.php?delete={$row['id']}' class='btn btn-sm btn-danger' onclick='return confirm(\"Delete this item?\")'>Delete</a>";
      } else {
        echo "<span class='text-muted'>Restricted</span>";
      }
      echo "</td></tr>";
    }
    ?>
    </tbody>
  </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
