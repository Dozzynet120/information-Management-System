<?php
include 'db.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = mysqli_real_escape_string($conn, $_POST['email']);
  $res = $conn->query("SELECT * FROM users WHERE email='$email'");
  if ($res->num_rows > 0) {
    // You would send a real email or reset link in production
    echo "<script>alert('Reset link would be sent to $email (mock)');</script>";
  } else {
    echo "<script>alert('Email not found');</script>";
  }
}
?>
<form method="POST">
  <input name="email" placeholder="Enter your email" required><br>
  <button type="submit">Send Reset Link</button>
</form>