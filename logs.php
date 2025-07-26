<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Inventory Logs</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
  <h2>Inventory Logs</h2>
  <table class="table table-bordered">
    <thead class="table-dark">
      <tr>
        <th>Date</th>
        <th>User</th>
        <th>Action</th>
        <th>Product</th>
        <th>Details</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $res = $conn->query("SELECT l.*, u.username FROM inventory_logs l 
                           LEFT JOIN users u ON l.user_id = u.id 
                           ORDER BY l.timestamp DESC");
      while ($row = $res->fetch_assoc()) {
        echo "<tr>
                <td>{$row['timestamp']}</td>
                <td>{$row['username']}</td>
                <td>{$row['action']}</td>
                <td>{$row['product_name']}</td>
                <td>{$row['details']}</td>
              </tr>";
      }
      ?>
    </tbody>
  </table>
</div>
</body>
</html>
