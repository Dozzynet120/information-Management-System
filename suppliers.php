<?php
include 'db.php';
session_start();
if (!isset($_SESSION['user'])) header("Location: login.php");

// Alerts
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

// Add Supplier
if (isset($_POST['add_supplier'])) {
  $name = trim($_POST['name']);
  $contact = trim($_POST['contact']);
  $email = trim($_POST['email']);
  $address = trim($_POST['address']);

  if ($name) {
    $stmt = $conn->prepare("INSERT INTO suppliers (name, contact, email, address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $contact, $email, $address);
    $stmt->execute();
    $success = "Supplier added successfully!";
  } else {
    $error = "Supplier name is required!";
  }
}

// Delete Supplier (via modal)
if (isset($_GET['delete'])) {
  $id = (int) $_GET['delete'];
  $conn->query("DELETE FROM suppliers WHERE id = $id");
  header("Location: suppliers.php?success=Supplier deleted successfully");
  exit();
}

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="suppliers.csv"');
  $output = fopen('php://output', 'w');
  fputcsv($output, ['ID', 'Name', 'Contact', 'Email', 'Address']);
  $res = $conn->query("SELECT * FROM suppliers");
  while ($row = $res->fetch_assoc()) {
    fputcsv($output, [$row['id'], $row['name'], $row['contact'], $row['email'], $row['address']]);
  }
  fclose($output);
  exit;
}

// Search & Pagination
$search = $_GET['search'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$query = "SELECT * FROM suppliers";
if (!empty($search)) {
  $searchEsc = $conn->real_escape_string($search);
  $query .= " WHERE name LIKE '%$searchEsc%' OR contact LIKE '%$searchEsc%' OR email LIKE '%$searchEsc%'";
}
$totalQuery = str_replace('SELECT *', 'SELECT COUNT(*) as count', $query);
$totalRes = $conn->query($totalQuery);
$totalSuppliers = $totalRes->fetch_assoc()['count'];
$totalPages = ceil($totalSuppliers / $perPage);

$query .= " LIMIT $offset, $perPage";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
  <title>Supplier Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script>
    function confirmDelete(id) {
      document.getElementById('confirmDeleteBtn').href = '?delete=' + id;
      var modal = new bootstrap.Modal(document.getElementById('deleteModal'));
      modal.show();
    }
  </script>
</head>
<body>
<div class="container mt-4">
  <h2>Supplier Management</h2>
  <div class="mb-3 d-flex justify-content-between">
    <div>
      <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
    </div>
    <div>
      <a href="?export=csv" class="btn btn-outline-success">⬇️ Export CSV</a>
    </div>
  </div>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php elseif (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <!-- Add Supplier Form -->
  <form method="POST" class="row g-3 mb-4">
    <div class="col-md-3">
      <input type="text" name="name" class="form-control" placeholder="Supplier Name" required>
    </div>
    <div class="col-md-2">
      <input type="text" name="contact" class="form-control" placeholder="Contact Number">
    </div>
    <div class="col-md-3">
      <input type="email" name="email" class="form-control" placeholder="Email Address">
    </div>
    <div class="col-md-3">
      <input type="text" name="address" class="form-control" placeholder="Address">
    </div>
    <div class="col-md-1">
      <button type="submit" name="add_supplier" class="btn btn-primary w-100">Add</button>
    </div>
  </form>

  <!-- Search -->
  <form method="GET" class="input-group mb-3">
    <input type="text" name="search" class="form-control" placeholder="Search suppliers..." value="<?= htmlspecialchars($search) ?>">
    <button class="btn btn-outline-secondary">Search</button>
  </form>

  <!-- Supplier Table -->
  <div class="table-responsive">
    <table class="table table-bordered table-striped">
      <thead class="table-dark">
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Contact</th>
          <th>Email</th>
          <th>Address</th>
          <th>Items Supplied</th>
          <th>Total Value</th>
          <th colspan="3">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <?php
              $sid = $row['id'];
              $stats = $conn->query("SELECT COUNT(*) as item_count, SUM(stock_qty * price) as total_value FROM inventory WHERE supplier_id = $sid")->fetch_assoc();
              $itemCount = $stats['item_count'] ?? 0;
              $totalValue = $stats['total_value'] ?? 0;
            ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td><?= htmlspecialchars($row['name']) ?></td>
              <td><?= htmlspecialchars($row['contact']) ?></td>
              <td><?= htmlspecialchars($row['email']) ?></td>
              <td><?= htmlspecialchars($row['address']) ?></td>
              <td><?= $itemCount ?> item(s)</td>
              <td>₦<?= number_format($totalValue, 2) ?></td>
              <td>
                <a href="edit_supplier.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">✏️ Edit</a>
              </td>
              <td>
                <button onclick="confirmDelete(<?= $row['id'] ?>)" class="btn btn-sm btn-danger">🗑 Delete</button>
              </td>
              <td>
                <a href="purchase_receipt.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-info">🧾 Print</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="10" class="text-center text-muted">No suppliers found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
    <nav>
      <ul class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <li class="page-item <?= $i === $page ? 'active' : '' ?>">
            <a class="page-link" href="?search=<?= urlencode($search) ?>&page=<?= $i ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
      </ul>
    </nav>
  <?php endif; ?>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Confirm Delete</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        Are you sure you want to delete this supplier?
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <a href="#" class="btn btn-danger" id="confirmDeleteBtn">Yes, Delete</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
