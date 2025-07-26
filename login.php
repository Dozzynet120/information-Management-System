<?php
include 'db.php';
session_start();
if (isset($_SESSION['user'])) header("Location: dashboard.php");

// Handle login
$msg = '';
if (isset($_POST['login'])) {
  $username = $_POST['username'];
  $password = $_POST['password'];

  $res = $conn->query("SELECT * FROM users WHERE username = '$username' LIMIT 1");
  if ($res->num_rows > 0) {
    $user = $res->fetch_assoc();
    if (password_verify($password, $user['password'])) {
      $_SESSION['user'] = $user;
      header("Location: dashboard.php");
      exit();
    } else {
      $msg = "Invalid password.";
    }
  } else {
    $msg = "User not found.";
  }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Zimizu Inventory Management System </title>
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
    .login-box {
      background: rgba(255,255,255,0.95);
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      width: 100%;
      max-width: 400px;
      animation: slideDown 1s ease-out;
    }
    @keyframes slideDown {
      0% { transform: translateY(-50px); opacity: 0; }
      100% { transform: translateY(0); opacity: 1; }
    }
    .login-title {
      font-weight: 700;
      font-size: 26px;
      margin-bottom: 20px;
      text-align: center;
    }
    .register-link {
      margin-top: 15px;
      text-align: center;
    }
    .logo {
      display: block;
      margin: 0 auto 15px auto;
      max-width: 120px;
    }
    .forgot-password {
      text-align: right;
      font-size: 0.9em;
    }
    .forgot-password a {
      text-decoration: none;
      color: #0d6efd;
    }
  </style>
</head>
<body>
  <div class="login-box">
    <!-- ✅ Logo above form -->
    <img src="assets/logo.png" alt="IMS Logo" class="logo">

    <div class="login-title">Zimizu IMS </div>
    <?php if (!empty($msg)): ?>
      <div class="alert alert-danger"><?= $msg ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="mb-3">
        <input type="text" name="username" class="form-control" placeholder="Username" required>
      </div>
      <div class="mb-3">
        <input type="password" name="password" class="form-control" placeholder="Password" required>
      </div>

      <!-- ✅ Forgot Password -->
      <div class="forgot-password mb-3">
        <a href="forgot_password.php">Forgot Password?</a>
      </div>

      <button name="login" class="btn btn-primary w-100">Login</button>
    </form>
    
    <!-- Register Link -->
    <div class="register-link">
      <p class="mt-3 mb-0">Don't have an account?</p>
      <a href="register.php" class="btn btn-outline-secondary btn-sm mt-1">Register Here</a>
    </div>
  </div>
</body>
</html>
