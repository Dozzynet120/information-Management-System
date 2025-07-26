<?php
$inputPassword = 'admin123';
$storedHash = '$2y$10$MULBgVOU6mP/c9bMWKrcsuvHZCQypUbyORsKZfpIXeZ.JfzzW96m6';

if (password_verify($inputPassword, $storedHash)) {
  echo "✅ Password is correct.";
} else {
  echo "❌ Password is incorrect.";
}
?>
