<?php
include 'db.php';

if (isset($_GET['token'])) {
  $token = $_GET['token'];

  $stmt = $conn->prepare("SELECT * FROM users WHERE verification_token = ?");
  $stmt->bind_param("s", $token);
  $stmt->execute();
  $res = $stmt->get_result();

  if ($res->num_rows > 0) {
    $conn->query("UPDATE users SET email_verified = 1, verification_token = NULL WHERE verification_token = '$token'");
    echo "<script>alert('Email verified! You can now login.'); window.location='index.php';</script>";
  } else {
    echo "<script>alert('Invalid or expired token.'); window.location='index.php';</script>";
  }
}
?>
