<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

// Get supplier ID from URL
if (!isset($_GET['id'])) {
  die("Supplier ID is required.");
}

$id = intval($_GET['id']);

// Fetch supplier data
$stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$supplier = $result->fetch_assoc();

if (!$supplier) {
  die("Supplier not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name']);
  $contact = trim($_POST['contact']);
  $email = trim($_POST['email']);
  $address = trim($_POST['address']);

  if ($name) {
    $update = $conn->prepare("UPDATE suppliers SET name = ?, contact = ?, email = ?, address = ? WHERE id = ?");
    $update->bind_param("ssssi", $name, $contact, $email, $address, $id);
    if ($update->execute()) {
      header("Location: suppliers.php?success=1");
      exit();
    } else {
      $error = "Failed to update supplier.";
    }
  } else {
    $error = "Supplier name is required!";
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Edit Supplier</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
  <h2>Edit Supplier</h2>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
  <?php endif; ?>

  <form method="POST" class="row g-3">
    <div class="col-md-6">
      <label class="form-label">Supplier Name</label>
      <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($supplier['name']) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Contact Number</label>
      <input type="text" name="contact" class="form-control" value="<?= htmlspecialchars($supplier['contact']) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Email Address</label>
      <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($supplier['email']) ?>">
    </div>
    <div class="col-md-6">
      <label class="form-label">Address</label>
      <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($supplier['address']) ?>">
    </div>
    <div class="col-12">
      <button type="submit" class="btn btn-primary">💾 Save Changes</button>
      <a href="suppliers.php" class="btn btn-secondary">← Cancel</a>
    </div>
  </form>
</div>
</body>
</html>
