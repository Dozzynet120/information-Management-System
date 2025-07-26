<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

// Add Expense
if (isset($_POST['add_expense'])) {
  $expense_date = $_POST['expense_date'];
  $amount = $_POST['amount'];
  $category = $_POST['category'];
  $note = $_POST['note'];

  if ($amount > 0 && $category) {
    $stmt = $conn->prepare("INSERT INTO expenses (expense_date, amount, category, note) VALUES (?, ?, ?, ?)");
    if ($stmt) {
      $stmt->bind_param("sdss", $expense_date, $amount, $category, $note);
      $stmt->execute();
      $success = "Expense added!";
    } else {
      $error = "Insert error: " . $conn->error;
    }
  } else {
    $error = "Amount and category are required!";
  }
}

// Fetch Filters
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$where = "1";
if ($start && $end) {
  $where = "expense_date BETWEEN '$start' AND '$end'";
}

// Fetch Expenses
$result = $conn->query("SELECT * FROM expenses WHERE $where ORDER BY expense_date DESC");
if (!$result) die("Query failed: " . $conn->error);

// Category Summary
$categorySummary = $conn->query("SELECT category, SUM(amount) as total FROM expenses WHERE $where GROUP BY category");
if (!$categorySummary) die("Category summary error: " . $conn->error);

// Monthly Chart Data
$monthlyData = [];
$monthlyRes = $conn->query("SELECT DATE_FORMAT(expense_date, '%Y-%m') as month, SUM(amount) as total FROM expenses GROUP BY month");
if ($monthlyRes) {
  while ($row = $monthlyRes->fetch_assoc()) {
    $monthlyData[] = $row;
  }
} else {
  die("Monthly summary error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Expense Tracker</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="container mt-4">
  <h2>Expense Tracker</h2>
  <a href="index.php" class="btn btn-secondary mb-3">← Dashboard</a>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= $success ?></div>
  <?php elseif (!empty($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
  <?php endif; ?>

  <!-- Add Expense -->
  <form method="POST" class="row g-3 mb-4">
    <div class="col-md-2">
      <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
    </div>
    <div class="col-md-2">
      <input type="number" step="0.01" name="amount" class="form-control" placeholder="Amount" required>
    </div>
    <div class="col-md-3">
      <input type="text" name="category" class="form-control" placeholder="Category" required>
    </div>
    <div class="col-md-3">
      <input type="text" name="note" class="form-control" placeholder="Note (optional)">
    </div>
    <div class="col-md-2">
      <button type="submit" name="add_expense" class="btn btn-primary w-100">Add</button>
    </div>
  </form>

  <!-- Filter -->
  <form method="GET" class="row g-2 mb-4">
    <div class="col-md-2">
      <input type="date" name="start" value="<?= htmlspecialchars($start) ?>" class="form-control">
    </div>
    <div class="col-md-2">
      <input type="date" name="end" value="<?= htmlspecialchars($end) ?>" class="form-control">
    </div>
    <div class="col-md-2">
      <button class="btn btn-outline-secondary">Filter</button>
    </div>
  </form>

  <!-- Table -->
  <div class="table-responsive mb-4">
    <table class="table table-bordered table-striped">
      <thead class="table-dark">
        <tr>
          <th>Date</th>
          <th>Amount</th>
          <th>Category</th>
          <th>Note</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php $total = 0; ?>
        <?php if ($result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): $total += $row['amount']; ?>
            <tr>
              <td><?= htmlspecialchars($row['expense_date']) ?></td>
              <td>₦<?= number_format($row['amount'], 2) ?></td>
              <td><?= htmlspecialchars($row['category']) ?></td>
              <td><?= htmlspecialchars($row['notes']) ?></td>
              <td>
                <a href="edit_expense.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5" class="text-center text-muted">No expenses found.</td></tr>
        <?php endif; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="4" class="text-end">Total:</th>
          <th>₦<?= number_format($total, 2) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>

  <!-- Category Summary -->
  <h4>Expense by Category</h4>
  <table class="table table-bordered w-50 mb-5">
    <thead>
      <tr>
        <th>Category</th>
        <th>Total</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($cat = $categorySummary->fetch_assoc()): ?>
        <tr>
          <td><?= htmlspecialchars($cat['category']) ?></td>
          <td>₦<?= number_format($cat['total'], 2) ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Chart -->
  <div class="mb-5">
    <h4>Monthly Expense Chart</h4>
    <canvas id="expenseChart" height="100"></canvas>
  </div>

  <script>
    const ctx = document.getElementById('expenseChart').getContext('2d');
    const expenseChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode(array_column($monthlyData, 'month')) ?>,
        datasets: [{
          label: 'Total Expenses (₦)',
          data: <?= json_encode(array_map(fn($m) => round($m['total'], 2), $monthlyData)) ?>,
          backgroundColor: '#0d6efd'
        }]
      },
      options: {
        scales: {
          y: { beginAtZero: true }
        }
      }
    });
  </script>
</body>
</html>
