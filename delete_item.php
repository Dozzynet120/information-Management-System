<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

if (!isset($_GET['id'])) {
  echo "❌ Invalid request.";
  exit();
}

$id = intval($_GET['id']);

// Optional: confirm item exists before deleting
$result = $conn->query("SELECT * FROM inventory WHERE id = $id");
if ($result->num_rows == 0) {
  echo "❌ Item not found.";
  exit();
}

// Delete item
$conn->query("DELETE FROM inventory WHERE id = $id");

// Redirect back to inventory page
header("Location: inventory.php");
exit();
?>
