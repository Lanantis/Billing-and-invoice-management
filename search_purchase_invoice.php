<?php
require 'config.php';

$q = $_GET['q'] ?? '';
$res = $conn->query("
SELECT id, invoice_no AS text
FROM purchase
WHERE invoice_no LIKE '%$q%'
ORDER BY id DESC
LIMIT 20
");

$data=[];
while($r=$res->fetch_assoc()) $data[]=$r;
echo json_encode($data);
