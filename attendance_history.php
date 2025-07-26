<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

$user = $_SESSION['user'];
$isAdmin = ($user['role'] === 'admin');

// Fetch logs based on role
if ($isAdmin) {
  $query = "SELECT al.*, u.username FROM attendance_logs al 
            JOIN users u ON al.user_id = u.id 
            ORDER BY al.timestamp DESC";
  $stmt = $conn->prepare($query);
} else {
  $query = "SELECT al.*, u.username FROM attendance_logs al 
            JOIN users u ON al.user_id = u.id 
            WHERE al.user_id = ? 
            ORDER BY al.timestamp DESC";
  $stmt = $conn->prepare($query);
  $stmt->bind_param("i", $user['id']);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Attendance History</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f7f9fc;
      font-family: 'Segoe UI', sans-serif;
    }
    .container {
      margin-top: 50px;
    }
    .snapshot {
      width: 80px;
      height: 60px;
      object-fit: cover;
      border-radius: 5px;
    }
    .table-responsive {
      box-shadow: 0 0 20px rgba(0,0,0,0.05);
      background: white;
      padding: 20px;
      border-radius: 10px;
    }
    .export-buttons form {
      display: inline-block;
      margin-right: 10px;
    }
    @media (max-width: 576px) {
      .snapshot {
        width: 60px;
        height: 45px;
      }
    }
  </style>
</head>
<body>
<div class="container">
  <h3 class="mb-4 text-center">Attendance History</h3>

  <!-- Export Buttons -->
  <div class="export-buttons mb-3 text-end">
    <form action="export_attendance.php" method="POST">
      <input type="hidden" name="format" value="csv">
      <button type="submit" class="btn btn-outline-primary btn-sm">Export to CSV</button>
    </form>
    <form action="export_attendance.php" method="POST">
      <input type="hidden" name="format" value="pdf">
      <button type="submit" class="btn btn-outline-danger btn-sm">Export to PDF</button>
    </form>
  </div>

  <!-- Attendance Table -->
  <div class="table-responsive">
    <table class="table table-striped table-hover align-middle">
      <thead class="table-dark">
        <tr>
          <th>#</th>
          <th>User</th>
          <th>Snapshot</th>
          <th>Clock In</th>
          <th>Clock Out</th>
        </tr>
      </thead>
      <tbody>
        <?php 
        if ($result && $result->num_rows > 0) {
          $count = 1;
          while ($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>" . $count++ . "</td>
                    <td>" . htmlspecialchars($row['username']) . "</td>
                    <td><img src='" . htmlspecialchars($row['photo']) . "' class='snapshot'></td>
                    <td>" . date("F j, Y, g:i A", strtotime($row['timestamp'])) . "</td>
                    <td>" . 
                      ($row['clock_out'] ? date("F j, Y, g:i A", strtotime($row['clock_out'])) : '<span class="text-muted">Pending</span>') . 
                    "</td>
                  </tr>";
          }
        } else {
          echo "<tr><td colspan='5' class='text-center'>No attendance records found.</td></tr>";
        }
        ?>
      </tbody>
    </table>
  </div>

  <div class="text-center mt-4">
    <a href="attendance.php" class="btn btn-secondary">Back to Attendance</a>
  </div>
</div>
</body>
</html>
