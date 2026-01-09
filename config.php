<?php
$host = 'localhost';
$db   = 'erp';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die('DB Error: ' . $conn->connect_error);
}
$conn->set_charset('utf8');

require_once 'invoice_number.php';
?>
