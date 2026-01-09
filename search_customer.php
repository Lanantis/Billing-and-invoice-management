<?php
require 'config.php';

header('Content-Type: application/json');

$q = $_GET['q'] ?? '';

$data = [];

$res = $conn->query("
    SELECT id, name 
    FROM customers 
    WHERE name LIKE '%".$conn->real_escape_string($q)."%'
    ORDER BY name
    LIMIT 20
");

while ($row = $res->fetch_assoc()) {
    $data[] = [
        'id' => $row['id'],
        'text' => $row['name']
    ];
}

echo json_encode($data);
