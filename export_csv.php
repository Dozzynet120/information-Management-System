<?php
include 'db.php';

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename=inventory_export.csv');

$output = fopen("php://output", "w");
fputcsv($output, array('ID', 'Product', 'Qty', 'Price'));

$res = $conn->query("SELECT * FROM inventory");
while ($row = $res->fetch_assoc()) {
    fputcsv($output, $row);
}
fclose($output);
?>
