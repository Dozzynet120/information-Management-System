<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

// Enable error reporting for debugging
ini_set('display_errors', 1);
error_reporting(E_ALL);

$msg = '';

// Fetch all products
$products = $conn->query("SELECT id, product_name, price, stock_qty FROM inventory");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $product_id = (int)$_POST['product_id'];
    $quantity = (int)$_POST['quantity'];

    // Fetch product info
    $stmt = $conn->prepare("SELECT price, stock_qty FROM inventory WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();

    if (!$product) {
        $msg = "<div class='alert alert-danger'>❌ Invalid product selected.</div>";
    } elseif ($quantity > $product['stock_qty']) {
        $msg = "<div class='alert alert-danger'>❌ Not enough stock. Only {$product['stock_qty']} left.</div>";
    } else {
        $price = $product['price'];
        $total = $price * $quantity;
        $sold_by = $_SESSION['user']['id'];

        // Insert into sales table
        $stmt = $conn->prepare("INSERT INTO sales (product_id, quantity, price, total, sold_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiddi", $product_id, $quantity, $price, $total, $sold_by);

        if ($stmt->execute()) {
            // Update inventory
            $update = $conn->prepare("UPDATE inventory SET stock_qty = stock_qty - ? WHERE id = ?");
            $update->bind_param("ii", $quantity, $product_id);
            $update->execute();

            $msg = "<div class='alert alert-success'>✅ Sale recorded successfully!</div>";
        } else {
            $msg = "<div class='alert alert-danger'>❌ Failed to save sale: " . $stmt->error . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Add Sale</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
  <h2>Add New Sale</h2>
  <?= $msg ?>
  <form method="POST">
    <div class="mb-3">
      <label>Product</label>
      <select name="product_id" class="form-control" required>
        <option value="">-- Select Product --</option>
        <?php if ($products && $products->num_rows > 0): ?>
          <?php while ($row = $products->fetch_assoc()): ?>
            <option value="<?= $row['id'] ?>">
              <?= htmlspecialchars($row['product_name']) ?> — ₦<?= number_format($row['price'], 2) ?> (Stock: <?= $row['stock_qty'] ?>)
            </option>
          <?php endwhile; ?>
        <?php else: ?>
          <option disabled>No products found</option>
        <?php endif; ?>
      </select>
    </div>
    <div class="mb-3">
      <label>Quantity</label>
      <input type="number" name="quantity" min="1" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary">Record Sale</button>
    <a href="index.php" class="btn btn-secondary">Back</a>
  </form>
</div>
</body>
</html>
