<?php
include 'db.php';

$threshold = 5;
$adminEmail = "admin@example.com"; // change to your email

$res = $conn->query("SELECT * FROM inventory WHERE stock_qty < $threshold");

if ($res->num_rows > 0) {
  $body = "The following products are low in stock:\n\n";
  while ($row = $res->fetch_assoc()) {
    $body .= "- {$row['product_name']} ({$row['stock_qty']} in stock)\n";
  }

  $subject = "Low Stock Alert";
  $headers = "From: ims@example.com";

  mail($adminEmail, $subject, $body, $headers);
}
?>
