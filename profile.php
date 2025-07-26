<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: index.php");

$user = $_SESSION['user'];
$msg = '';
$isAdmin = $user['role'] === 'admin';

// Handle profile update
if (isset($_POST['update'])) {
  $id = intval($user['id']);
  $username = $conn->real_escape_string($_POST['username']);
  $email = $conn->real_escape_string($_POST['email']);

  $role = $user['role']; // default to current role
  if ($isAdmin && isset($_POST['role'])) {
    $allowedRoles = ['admin', 'staff'];
    if (in_array($_POST['role'], $allowedRoles)) {
      $role = $_POST['role'];
    }
  }

  if (!empty($_POST['password'])) {
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $conn->query("UPDATE users SET username='$username', email='$email', password='$pass', role='$role' WHERE id=$id");
  } else {
    $conn->query("UPDATE users SET username='$username', email='$email', role='$role' WHERE id=$id");
  }

  // Refresh session
  $res = $conn->query("SELECT * FROM users WHERE id = $id");
  $_SESSION['user'] = $res->fetch_assoc();

  $msg = "Profile updated successfully.";
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Profile</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: url('assets/biki.png') no-repeat center center fixed;
      background-size: cover;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      margin: 0;
    }
    .profile-box {
      background: rgba(255,255,255,0.96);
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      width: 100%;
      max-width: 500px;
      animation: slideFade 0.6s ease-out;
    }
    @keyframes slideFade {
      0% { transform: translateY(30px); opacity: 0; }
      100% { transform: translateY(0); opacity: 1; }
    }
    .title {
      text-align: center;
      font-size: 24px;
      font-weight: 600;
      margin-bottom: 20px;
    }
  </style>
</head>
<body>

<div class="profile-box">
  <div class="title">Edit Profile</div>
  <?php if ($msg): ?>
    <div class="alert alert-success"><?= $msg ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="mb-3">
      <label>Username</label>
      <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
    </div>

    <div class="mb-3">
      <label>Email</label>
      <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
    </div>

    <div class="mb-3">
      <label>New Password <small class="text-muted">(leave blank to keep current)</small></label>
      <input type="password" name="password" class="form-control">
    </div>

    <?php if ($isAdmin): ?>
    <div class="mb-3">
      <label>Role</label>
      <select name="role" class="form-select" required>
        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
        <option value="staff" <?= $user['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
      </select>
    </div>
    <?php else: ?>
      <input type="hidden" name="role" value="<?= htmlspecialchars($user['role']) ?>">
    <?php endif; ?>

    <div class="d-grid gap-2">
      <button type="submit" name="update" class="btn btn-primary">Update Profile</button>
      <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
  </form>
</div>

</body>
</html>
