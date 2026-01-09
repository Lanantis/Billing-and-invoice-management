<?php
require 'config.php';

$id = (int)$_GET['id'];

$total = $conn->query("
SELECT total_amount FROM purchase WHERE id=$id
")->fetch_assoc()['total_amount'];

$paid = $conn->query("
SELECT IFNULL(SUM(paid_amount),0) p
FROM purchase_payment WHERE purchase_id=$id
")->fetch_assoc()['p'];

echo json_encode([
  'total'=>$total,
  'paid'=>$paid,
  'due'=>$total-$paid
]);
