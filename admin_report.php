<?php include 'db.php'; session_start(); if (!isset($_SESSION['user'])) header("Location: login.php"); ?>
<!DOCTYPE html>
<html>
<head><title>Admin Reports</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></head>
<body>
<div class="container mt-4">
  <h2>Attendance Logs</h2>
  <table class="table table-striped">
    <tr><th>User ID</th><th>Date</th><th>In</th><th>Out</th></tr>
    <?php
    $res = $conn->query("SELECT * FROM attendance");
    while ($row = $res->fetch_assoc()) {
      echo "<tr><td>{$row['user_id']}</td><td>{$row['date']}</td><td>{$row['clock_in']}</td><td>{$row['clock_out']}</td></tr>";
    }
    ?>
  </table>
</div>
</body>
</html>