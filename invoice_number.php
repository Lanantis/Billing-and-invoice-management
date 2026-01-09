<?php
function getFinancialYearCode(DateTime $date): string {
    $y = (int)$date->format('Y');
    $m = (int)$date->format('m');

    if ($m >= 4) {
        $start = $y;
        $end   = $y + 1;
    } else {
        $start = $y - 1;
        $end   = $y;
    }
    return substr((string)$start, 2, 2) . substr((string)$end, 2, 2); // 2025-26 => 2526
}

function generateInvoiceNo(mysqli $conn, string $type, DateTime $date): string {
    $fyCode = getFinancialYearCode($date);  // e.g. 2526

    $type_q = $conn->real_escape_string($type);
    $fy_q   = $conn->real_escape_string($fyCode);

    // Insert or increment sequence row for this type+FY
    $sql = "INSERT INTO invoice_sequence (type, fy, last_no)
            VALUES ('{$type_q}','{$fy_q}',1)
            ON DUPLICATE KEY UPDATE last_no = last_no + 1";

    if (!$conn->query($sql)) {
        die('Invoice sequence error: '.$conn->error);
    }

    // Read new last_no
    $res = $conn->query(
        "SELECT last_no FROM invoice_sequence
         WHERE type='{$type_q}' AND fy='{$fy_q}'"
    );
    $row = $res->fetch_assoc();
    $next = (int)$row['last_no'];

    $running = sprintf('%03d', $next);      // 1 => 001
    $prefix  = ($type === 'SALE') ? 'MBE/SAL/' : 'MBE/PUR/';

    return $prefix . $fyCode . '/' . $running;
}