<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

if (isset($_POST['add'])) {
    $name = $_POST['name'];
    $location = $_POST['location'];
    $stmt = $conn->prepare("INSERT INTO branches (name, location) VALUES (?, ?)");
    $stmt->bind_param("ss", $name, $location);
    $stmt->execute();
    $success = "Branch added!";
}

$result = $conn->query("SELECT * FROM branches");
?>

<!DOCTYPE html>
<html>
<head><title>Branch Management</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></head>
<body class="container mt-4">
  <h3>Manage Branches</h3>
  <form method="post" class="row g-3 mb-4">
    <div class="col-md-4"><input name="name" placeholder="Branch Name" class="form-control" required></div>
    <div class="col-md-4"><input name="location" placeholder="Location" class="form-control" required></div>
    <div class="col-md-2"><button name="add" class="btn btn-primary">Add Branch</button></div>
  </form>

  <table class="table table-bordered">
    <thead><tr><th>Name</th><th>Location</th></tr></thead>
    <tbody>
      <?php while($row = $result->fetch_assoc()): ?>
        <tr><td><?= htmlspecialchars($row['name']) ?></td><td><?= htmlspecialchars($row['location']) ?></td></tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</body>
</html>
