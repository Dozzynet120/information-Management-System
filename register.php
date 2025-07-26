<?php
include 'db.php';
session_start();

$msg = '';
$success = false;

// Function to send verification email
function sendVerificationEmail($email, $token) {
  $subject = "Verify your email - IMS";
  $message = "Click the link below to verify your email:\n\n";
  $message .= "http://yourdomain.com/verify.php?token=$token";

  // For localhost testing, just echo. For real use, use mail()
  mail($email, $subject, $message, "From: no-reply@yourdomain.com");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = mysqli_real_escape_string($conn, $_POST['username']);
  $email = mysqli_real_escape_string($conn, $_POST['email']);
  $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
  $role = $_POST['role'];

  $check = $conn->query("SELECT * FROM users WHERE email='$email'");
  if ($check->num_rows > 0) {
    $msg = "Email already exists!";
  } else {
    $token = bin2hex(random_bytes(32));
    $conn->query("INSERT INTO users (username, email, password, role, email_verified, verification_token) 
                  VALUES ('$username', '$email', '$password', '$role', 0, '$token')");
    
    sendVerificationEmail($email, $token);
    $msg = "Registration successful! Please check your email to verify your account.";
    $success = true;
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Zimizu IMS </title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: url('assets/biki.png') no-repeat center center fixed;
      background-size: cover;
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
    }
    .register-box {
      background: rgba(255,255,255,0.95);
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      width: 100%;
      max-width: 450px;
      animation: slideDown 1s ease-out;
    }
    @keyframes slideDown {
      0% { transform: translateY(-50px); opacity: 0; }
      100% { transform: translateY(0); opacity: 1; }
    }
    .register-title {
      font-weight: 700;
      font-size: 26px;
      margin-bottom: 20px;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="register-box">
    <div class="register-title">Register with Zimizu </div>

    <?php if (!empty($msg)): ?>
      <div class="alert <?= $success ? 'alert-success' : 'alert-danger' ?>"><?= $msg ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="mb-3">
        <input name="username" type="text" class="form-control" placeholder="Username" required>
      </div>
      <div class="mb-3">
        <input name="email" type="email" class="form-control" placeholder="Email" required>
      </div>
      <div class="mb-3">
        <input name="password" type="password" class="form-control" placeholder="Password" required>
      </div>
      <div class="mb-3">
        <select name="role" class="form-select" required>
          <option value="">Select Role</option>
          <option value="admin">Admin</option>
          <option value="staff">Staff</option>
        </select>
      </div>
      <button type="submit" class="btn btn-success w-100">Register</button>
    </form>

    <div class="text-center mt-3">
      <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to Login</a>
    </div>
  </div>
</body>
</html>
