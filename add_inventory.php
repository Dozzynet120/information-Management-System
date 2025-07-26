<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

if ($_SESSION['user']['role'] !== 'admin') {
  echo "Access denied. Only admins can add inventory.";
  exit();
}

$msg = '';
$suppliers = $conn->query("SELECT id, name FROM suppliers ORDER BY name ASC");

if (isset($_POST['add'])) {
  $name = $_POST['name'];
  $quantity = $_POST['quantity'];
  $price = $_POST['price'];
  $supplier_id = $_POST['supplier_id'];

  $stmt = $conn->prepare("INSERT INTO inventory (name, quantity, price, supplier_id) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("sidi", $name, $quantity, $price, $supplier_id);
  $stmt->execute();

  $msg = "Inventory item added successfully.";
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Add Inventory</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
  <h2>Add New Inventory Item</h2>

  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="mb-3">
      <label>Item Name</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Quantity</label>
      <input type="number" name="quantity" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Price</label>
      <input type="number" name="price" step="0.01" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Supplier</label>
      <select name="supplier_id" class="form-control" required>
        <option value="">-- Select Supplier --</option>
        <?php while ($supplier = $suppliers->fetch_assoc()): ?>
          <option value="<?= $supplier['id'] ?>"><?= htmlspecialchars($supplier['name']) ?></option>
        <?php endwhile; ?>
      </select>
    </div>
    <button type="submit" name="add" class="btn btn-primary">Add Item</button>
    <a href="inventory.php" class="btn btn-secondary">Back</a>
  </form>
</div>
</body>
</html>
