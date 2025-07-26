<?php
include 'db.php';
session_start();
if ($_SESSION['user']['role'] !== 'admin') {
  echo "Access denied.";
  exit();
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $name = $_POST['name'];
  $contact = $_POST['contact_person'];
  $phone = $_POST['phone'];
  $email = $_POST['email'];
  $address = $_POST['address'];

  $stmt = $conn->prepare("INSERT INTO suppliers (name, contact_person, phone, email, address) VALUES (?, ?, ?, ?, ?)");
  $stmt->bind_param("sssss", $name, $contact, $phone, $email, $address);
  $stmt->execute();
  $msg = "Supplier added successfully!";
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Add Supplier</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
  <h2>Add New Supplier</h2>
  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
  <?php endif; ?>
  <form method="POST">
    <div class="mb-3">
      <label>Supplier Name</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    <div class="mb-3">
      <label>Contact Person</label>
      <input type="text" name="contact_person" class="form-control">
    </div>
    <div class="mb-3">
      <label>Phone</label>
      <input type="text" name="phone" class="form-control">
    </div>
    <div class="mb-3">
      <label>Email</label>
      <input type="email" name="email" class="form-control">
    </div>
    <div class="mb-3">
      <label>Address</label>
      <textarea name="address" class="form-control"></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Add Supplier</button>
    <a href="dashboard.php" class="btn btn-secondary">Back</a>
  </form>
</div>
</body>
</html>
