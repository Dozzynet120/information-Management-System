<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) die("Unauthorized");

$id = (int) $_GET['id'];
$res = $conn->query("SELECT * FROM expenses WHERE id = $id");
if (!$res || $res->num_rows === 0) die("Expense not found.");
$row = $res->fetch_assoc();
?>

<!DOCTYPE html>
<html>
<head>
  <title>Print Expense</title>
  <style>
    body { font-family: sans-serif; padding: 20px; }
    .receipt { border: 1px solid #ccc; padding: 20px; width: 300px; margin: auto; }
    h2 { text-align: center; }
    .row { margin-bottom: 10px; }
  </style>
</head>
<body onload="window.print()">
  <div class="receipt">
    <h2>Expense Receipt</h2>
    <div class="row"><strong>Title:</strong> <?= htmlspecialchars($row['title']) ?></div>
    <div class="row"><strong>Amount:</strong> ₦<?= number_format($row['amount'], 2) ?></div>
    <div class="row"><strong>Category:</strong> <?= htmlspecialchars($row['category']) ?></div>
    <div class="row"><strong>Date:</strong> <?= htmlspecialchars($row['date']) ?></div>
  </div>
</body>
</html>
