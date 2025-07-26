<?php
include 'db.php';
session_start();

if (!isset($_SESSION['user'])) {
  header("Location: login.php");
  exit();
}

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$whereClause = '';
$params = [];

// Build date filter
if (!empty($from) && !empty($to)) {
    $whereClause = "WHERE DATE(s.sold_at) BETWEEN ? AND ?";
    $params = [$from, $to];
}

$sql = "
  SELECT 
    s.id, 
    i.product_name, 
    s.quantity, 
    s.price, 
    s.total, 
    u.username AS sold_by, 
    s.sold_at
  FROM sales s
  JOIN inventory i ON s.product_id = i.id
  JOIN users u ON s.sold_by = u.id
  $whereClause
  ORDER BY s.sold_at DESC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param("ss", $params[0], $params[1]);
}

$stmt->execute();
$sales = $stmt->get_result();

// Export to CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=sales_report.csv");

    $output = fopen("php://output", "w");
    fputcsv($output, ['ID', 'Product', 'Qty', 'Price', 'Total', 'Sold By', 'Date']);

    while ($row = $sales->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['product_name'],
            $row['quantity'],
            $row['price'],
            $row['total'],
            $row['sold_by'],
            $row['sold_at']
        ]);
    }
    fclose($output);
    exit();
}

// Export to PDF (basic)
if (isset($_GET['export']) && $_GET['export'] === 'pdf') {
    require('fpdf/fpdf.php');

    class PDF extends FPDF {
        function Header() {
            $this->SetFont('Arial','B',14);
            $this->Cell(0,10,'Sales Report',0,1,'C');
        }
    }

    $pdf = new PDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',10);
    $pdf->Cell(20, 10, 'ID', 1);
    $pdf->Cell(40, 10, 'Product', 1);
    $pdf->Cell(15, 10, 'Qty', 1);
    $pdf->Cell(25, 10, 'Price', 1);
    $pdf->Cell(25, 10, 'Total', 1);
    $pdf->Cell(30, 10, 'Sold By', 1);
    $pdf->Cell(35, 10, 'Date', 1);
    $pdf->Ln();

    $stmt->execute(); // Re-execute for fresh PDF data
    $result = $stmt->get_result();
    $pdf->SetFont('Arial','',10);

    while ($row = $result->fetch_assoc()) {
        $pdf->Cell(20, 10, $row['id'], 1);
        $pdf->Cell(40, 10, $row['product_name'], 1);
        $pdf->Cell(15, 10, $row['quantity'], 1);
        $pdf->Cell(25, 10, number_format($row['price'],2), 1);
        $pdf->Cell(25, 10, number_format($row['total'],2), 1);
        $pdf->Cell(30, 10, $row['sold_by'], 1);
        $pdf->Cell(35, 10, date("d M Y", strtotime($row['sold_at'])), 1);
        $pdf->Ln();
    }

    $pdf->Output();
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Sales Report</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    @media print {
      .no-print {
        display: none;
      }
    }
  </style>
</head>
<body>
<div class="container mt-4">
  <h2>Sales Report</h2>

  <form method="GET" class="row g-3 no-print">
    <div class="col-md-3">
      <label>From</label>
      <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="form-control">
    </div>
    <div class="col-md-3">
      <label>To</label>
      <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="form-control">
    </div>
    <div class="col-md-6 d-flex align-items-end gap-2">
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="sales.php" class="btn btn-secondary">Clear</a>
      <a href="?export=csv&from=<?= $from ?>&to=<?= $to ?>" class="btn btn-success">Export CSV</a>
      <a href="?export=pdf&from=<?= $from ?>&to=<?= $to ?>" class="btn btn-danger">Export PDF</a>
      <button onclick="window.print()" class="btn btn-outline-dark">🖨 Print</button>
    </div>
  </form>

  <hr class="my-4 no-print">

  <?php if ($sales && $sales->num_rows > 0): ?>
    <div class="table-responsive">
      <table class="table table-bordered table-striped">
        <thead class="table-dark">
          <tr>
            <th>ID</th>
            <th>Product</th>
            <th>Qty</th>
            <th>Price (₦)</th>
            <th>Total (₦)</th>
            <th>Sold By</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $sales->fetch_assoc()): ?>
            <tr>
              <td><?= $row['id'] ?></td>
              <td><?= htmlspecialchars($row['product_name']) ?></td>
              <td><?= $row['quantity'] ?></td>
              <td><?= number_format($row['price'], 2) ?></td>
              <td><?= number_format($row['total'], 2) ?></td>
              <td><?= htmlspecialchars($row['sold_by']) ?></td>
              <td>
                <?= date("d M Y, h:i A", strtotime($row['sold_at'])) ?>
                <a href="receipt.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary mt-1 no-print" target="_blank">🧾 Receipt</a>
            </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="alert alert-info">No sales recorded<?= ($from && $to) ? " between $from and $to" : "" ?>.</div>
  <?php endif; ?>
</div>
</body>
</html>
