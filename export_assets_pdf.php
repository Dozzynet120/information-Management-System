<?php
require_once('tcpdf/tcpdf.php'); // Make sure TCPDF is installed in /tcpdf folder
include 'db.php';

$pdf = new TCPDF();
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 10);

$pdf->Cell(0, 10, 'Asset Report', 0, 1, 'C');
$pdf->Ln(5);

$html = '<table border="1" cellpadding="4">
<thead>
  <tr style="background-color:#f0f0f0;">
    <th><b>Asset Name</b></th>
    <th><b>Category</b></th>
    <th><b>Value (₦)</b></th>
    <th><b>Status</b></th>
    <th><b>Added On</b></th>
  </tr>
</thead><tbody>';

$res = $conn->query("SELECT * FROM assets ORDER BY created_at DESC");
while ($row = $res->fetch_assoc()) {
  $html .= "<tr>
    <td>{$row['name']}</td>
    <td>{$row['category']}</td>
    <td>" . number_format($row['value'], 2) . "</td>
    <td>{$row['status']}</td>
    <td>{$row['created_at']}</td>
  </tr>";
}
$html .= '</tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output('assets_report.pdf', 'I');
