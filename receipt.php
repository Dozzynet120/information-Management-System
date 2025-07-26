<?php
include 'db.php';
session_start();

if (!isset($_GET['id'])) {
  die("No sale ID provided.");
}

$id = intval($_GET['id']);

// Fetch sale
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
  WHERE s.id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  die("Sale not found.");
}

$sale = $result->fetch_assoc();
$receipt_id = $sale['id'];

// Auto-calculate VAT & Discount
$subtotal = $sale['total'];
$vat_rate = 0.10; // 10%
$discount_rate = 0.05; // 5% discount
$vat = $subtotal * $vat_rate;
$discount = $subtotal * $discount_rate;
$grand_total = $subtotal + $vat - $discount;

// Generate QR code locally
$qr_data = "Receipt ID: " . $receipt_id . " | ₦" . number_format($grand_total, 2);
$qr_filename = "qrcodes/receipt_" . $receipt_id . ".png";

// Generate QR Code using PHP-GD
if (!file_exists($qr_filename)) {
    $url = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($qr_data) . "&size=100x100";
    $qr_image = file_get_contents($url);
    file_put_contents($qr_filename, $qr_image);
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Receipt #<?= $receipt_id ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-family: monospace;
      background: #f8f9fa;
    }

    .receipt-box {
      width: 80mm;
      margin: auto;
      padding: 5px;
      background: #fff;
      border: 1px dashed #aaa;
      font-size: 13px;
      line-height: 1.4;
    }

    .receipt-header {
      text-align: center;
      margin-bottom: 8px;
    }

    .receipt-header img {
      width: 50px;
      height: 50px;
    }

    .receipt-title {
      font-weight: bold;
      font-size: 15px;
      margin: 5px 0;
    }

    .receipt-line {
      border-top: 1px dashed #aaa;
      margin: 8px 0;
    }

    .qr-code {
      text-align: center;
      margin-top: 10px;
    }

    @media print {
      .no-print {
        display: none;
      }

      body {
        background: none;
        margin: 0;
      }

      .receipt-box {
        border: none;
      }

      .page-break {
        page-break-after: always;
      }
    }
  </style>
</head>
<body>

<div class="receipt-box">
  <div class="receipt-header">
    <img src="assets/logo.png" alt="Logo" onerror="this.style.display='none';">
    <div class="receipt-title">MY COMPANY NAME</div>
    <div><small>123 Business Rd, Lagos</small></div>
    <div><small>Tel: 0800-123-4567</small></div>
  </div>

  <div class="receipt-line"></div>

  <p><strong>Date:</strong> <?= date("d M Y, h:i A", strtotime($sale['sold_at'])) ?></p>
  <p><strong>Receipt ID:</strong> <?= $receipt_id ?></p>
  <p><strong>Sold By:</strong> <?= htmlspecialchars($sale['sold_by']) ?></p>

  <div class="receipt-line"></div>

  <p><strong>Item:</strong> <?= htmlspecialchars($sale['product_name']) ?></p>
  <p><strong>Qty:</strong> <?= $sale['quantity'] ?></p>
  <p><strong>Unit Price:</strong> ₦<?= number_format($sale['price'], 2) ?></p>
  <p><strong>Subtotal:</strong> ₦<?= number_format($subtotal, 2) ?></p>
  <p><strong>VAT (<?= $vat_rate * 100 ?>%):</strong> ₦<?= number_format($vat, 2) ?></p>
  <p><strong>Discount (<?= $discount_rate * 100 ?>%):</strong> ₦<?= number_format($discount, 2) ?></p>
  <p><strong>Total:</strong> <strong>₦<?= number_format($grand_total, 2) ?></strong></p>

  <div class="qr-code">
    <img src="<?= $qr_filename ?>" alt="QR Code">
  </div>

  <div class="receipt-line"></div>
  <p class="text-center">Thank you for your business!</p>
</div>

<div class="text-center mt-3 no-print">
  <button onclick="window.print()" class="btn btn-primary btn-sm">🖨️ Print</button>
  <a href="sales.php" class="btn btn-secondary btn-sm">🔙 Back</a>
</div>

<div class="page-break"></div>
</body>
</html>
