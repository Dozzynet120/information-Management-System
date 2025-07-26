<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

if (!isset($_GET['id'])) {
  echo "❌ Invalid request.";
  exit();
}

$id = intval($_GET['id']);
$item = $conn->query("SELECT * FROM inventory WHERE id = $id")->fetch_assoc();

if (!$item) {
  echo "❌ Item not found.";
  exit();
}

// Handle form submission
if (isset($_POST['update'])) {
  $product = $_POST['product'];
  $qty = intval($_POST['qty']);
  $price = floatval($_POST['price']);

  $conn->query("UPDATE inventory SET product_name='$product', stock_qty=$qty, price=$price WHERE id=$id");
  header("Location: inventory.php");
  exit();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Edit Inventory Item</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-5">
  <h3>Edit Item: <strong><?= htmlspecialchars($item['product_name']) ?></strong></h3>
  <form method="POST" class="row g-3">
    <div class="col-md-4">
      <label>Product Name</label>
      <input type="text" name="product" class="form-control" value="<?= htmlspecialchars($item['product_name']) ?>" required>
    </div>
    <div class="col-md-2">
      <label>Quantity</label>
      <input type="number" name="qty" class="form-control" value="<?= $item['stock_qty'] ?>" required>
    </div>
    <div class="col-md-2">
      <label>Price</label>
      <input type="number" name="price" class="form-control" value="<?= $item['price'] ?>" required>
    </div>
    <div class="col-md-2 mt-4">
      <button type="submit" name="update" class="btn btn-success w-100">Update</button>
    </div>
    <div class="col-md-2 mt-4">
      <a href="inventory.php" class="btn btn-secondary w-100">Cancel</a>
    </div>
  </form>
</div>
</body>
</html>
