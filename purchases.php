<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

// Handle add purchase
if (isset($_POST['add_purchase'])) {
  $product_id = $_POST['product_id'];
  $supplier_id = $_POST['supplier_id'];
  $quantity = $_POST['quantity'];
  $unit_price = $_POST['unit_price'];
  $purchase_date = $_POST['purchase_date'];
  $branch_id = $_POST['branch_id'];
  $notes = $_POST['notes'];

  if ($product_id && $quantity > 0 && $unit_price > 0) {
    $stmt = $conn->prepare("INSERT INTO purchases (product_id, supplier_id, quantity, unit_price, purchase_date, branch_id, notes)
                            VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiidsis", $product_id, $supplier_id, $quantity, $unit_price, $purchase_date, $branch_id, $notes);
    $stmt->execute();

    // Optional: Update stock in inventory
    $conn->query("UPDATE products SET quantity = quantity + $quantity WHERE id = $product_id");

    $success = "Purchase recorded successfully.";
  } else {
    $error = "All fields are required.";
  }
}

// Fetch data for dropdowns
$products = $conn->query("SELECT id, name FROM products ORDER BY name");
$suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name");
$branches = $conn->query("SELECT id, name FROM branches ORDER BY name");

// Fetch purchases
$purchases = $conn->query("SELECT p.*, pr.name AS product, s.name AS supplier, b.name AS branch 
                           FROM purchases p 
                           LEFT JOIN products pr ON p.product_id = pr.id 
                           LEFT JOIN suppliers s ON p.supplier_id = s.id 
                           LEFT JOIN branches b ON p.branch_id = b.id 
                           ORDER BY p.purchase_date DESC");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Purchases</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">
  <h2>Purchase Management</h2>
  <a href="index.php" class="btn btn-secondary mb-3">← Dashboard</a>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= $success ?></div>
  <?php elseif (!empty($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
  <?php endif; ?>

  <!-- Add Purchase Form -->
  <form method="POST" class="row g-3 mb-4">
    <div class="col-md-3">
      <label>Product</label>
      <select name="product_id" class="form-select" required>
        <option value="">Select Product</option>
        <?php while ($p = $products->fetch_assoc()): ?>
          <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label>Supplier</label>
      <select name="supplier_id" class="form-select">
        <option value="">Select Supplier</option>
        <?php while ($s = $suppliers->fetch_assoc()): ?>
          <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-2">
      <label>Quantity</label>
      <input type="number" name="quantity" class="form-control" required>
    </div>
    <div class="col-md-2">
      <label>Unit Price</label>
      <input type="number" step="0.01" name="unit_price" class="form-control" required>
    </div>
    <div class="col-md-2">
      <label>Date</label>
      <input type="date" name="purchase_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="col-md-3">
      <label>Branch</label>
      <select name="branch_id" class="form-select">
        <option value="">Select Branch</option>
        <?php while ($b = $branches->fetch_assoc()): ?>
          <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-5">
      <label>Notes (optional)</label>
      <input type="text" name="notes" class="form-control">
    </div>
    <div class="col-md-2 align-self-end">
      <button type="submit" name="add_purchase" class="btn btn-primary w-100">Add Purchase</button>
    </div>
  </form>

  <!-- Purchase History Table -->
  <h4>Purchase History</h4>
  <div class="table-responsive">
    <table class="table table-bordered table-striped">
      <thead class="table-dark">
        <tr>
          <th>Date</th>
          <th>Product</th>
          <th>Supplier</th>
          <th>Branch</th>
          <th>Qty</th>
          <th>Unit Price</th>
          <th>Total</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($purchases->num_rows > 0): ?>
          <?php while ($row = $purchases->fetch_assoc()): ?>
            <tr>
              <td><?= htmlspecialchars($row['purchase_date']) ?></td>
              <td><?= htmlspecialchars($row['product']) ?></td>
              <td><?= htmlspecialchars($row['supplier']) ?></td>
              <td><?= htmlspecialchars($row['branch']) ?></td>
              <td><?= $row['quantity'] ?></td>
              <td>₦<?= number_format($row['unit_price'], 2) ?></td>
              <td>₦<?= number_format($row['quantity'] * $row['unit_price'], 2) ?></td>
              <td><?= htmlspecialchars($row['notes']) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="8" class="text-center text-muted">No purchases recorded.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
