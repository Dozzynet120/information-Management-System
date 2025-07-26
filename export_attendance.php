<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user'])) {
  die("Unauthorized");
}

$user = $_SESSION['user'];
$isAdmin = ($user['role'] === 'admin');
$format = $_POST['format'] ?? 'csv';

// Fetch logs
if ($isAdmin) {
  $query = "SELECT al.*, u.username FROM attendance_logs al JOIN users u ON al.user_id = u.id ORDER BY al.timestamp DESC";
  $stmt = $conn->prepare($query);
} else {
  $query = "SELECT al.*, u.username FROM attendance_logs al JOIN users u ON al.user_id = u.id WHERE al.user_id = ? ORDER BY al.timestamp DESC";
  $stmt = $conn->prepare($query);
  $stmt->bind_param("i", $user['id']);
}
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
  $data[] = [
    'Username' => $row['username'],
    'Timestamp' => $row['timestamp']
  ];
}

if ($format === 'csv') {
  header('Content-Type: text/csv');
  header('Content-Disposition: attachment; filename="attendance.csv"');
  $output = fopen("php://output", "w");
  fputcsv($output, array_keys($data[0]));
  foreach ($data as $row) {
    fputcsv($output, $row);
  }
  fclose($output);
  exit;
}

if ($format === 'pdf') {
  require_once('tcpdf/tcpdf.php'); // Path to TCPDF

  $pdf = new TCPDF();
  $pdf->AddPage();
  $pdf->SetFont('helvetica', '', 12);
  $html = '<h2>Attendance Report</h2><table border="1" cellpadding="5"><thead><tr><th>Username</th><th>Timestamp</th></tr></thead><tbody>';

  foreach ($data as $row) {
    $html .= "<tr><td>{$row['Username']}</td><td>{$row['Timestamp']}</td></tr>";
  }

  $html .= '</tbody></table>';
  $pdf->writeHTML($html, true, false, true, false, '');
  $pdf->Output('attendance.pdf', 'D');
  exit;
}
