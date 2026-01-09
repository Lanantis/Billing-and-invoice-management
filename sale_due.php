<?php
require 'config.php';

$id = (int)$_GET['id'];

$tot = $conn->query("
SELECT total_amount FROM sales WHERE id=$id
")->fetch_assoc()['total_amount'];

$paid = $conn->query("
SELECT IFNULL(SUM(paid_amount),0) AS p
FROM sales_payment WHERE sale_id=$id
")->fetch_assoc()['p'];

echo json_encode([
 'total'=>$tot,
 'paid'=>$paid,
 'due'=>$tot-$paid
]);
