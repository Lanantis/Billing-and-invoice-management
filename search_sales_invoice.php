<?php
require 'config.php';
$q = $_GET['q'] ?? '';
$r = $conn->query("
SELECT id, invoice_no AS text
FROM sales
WHERE invoice_no LIKE '%$q%'
LIMIT 20
");
$data=[];
while($x=$r->fetch_assoc()) $data[]=$x;
echo json_encode($data);
