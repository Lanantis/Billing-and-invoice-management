<?php
require 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM purchase WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header("Location: purchase_list.php");
exit;