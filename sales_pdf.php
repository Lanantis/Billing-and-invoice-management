<?php
ob_start();
require 'config.php';
require __DIR__ . '/fpdf/fpdf.php';

// Helper to convert numbers to words
function getIndianCurrency($number) {
    // Basic implementation - for production use a library like NumberFormatter
    return "Rupees " . number_format($number, 2) . " Only";
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die('Invalid Sale ID');

/* ================= 1. YOUR ORIGINAL DATA FETCHING ================= */
// Query exactly as you provided
$row = $conn->query("
SELECT 
    s.invoice_no,
    s.date,
    c.name AS company_name,
    c.address AS company_address,
    c.gstin AS company_gstin,
    c.state,
    c.state_code,
    cu.name AS customer_name,
    cu.address AS customer_address
FROM sales s
LEFT JOIN companies c ON c.id = s.company_id
JOIN customers cu ON cu.id = s.customer_id
WHERE s.id = $id
")->fetch_assoc();

if (!$row) die('Sale not found');

/* ================= 2. YOUR ORIGINAL ITEM FETCHING ================= */
$itemRes = $conn->query("
SELECT 
    pr.name AS product_name,
    si.quantity,
    si.rate,
    si.amount,
    si.gst_amount
FROM sale_items si
JOIN products pr ON pr.id = si.product_id
WHERE si.sale_id = $id
");

$items = [];
$taxable = 0;
$cgst_amt = 0;
$sgst_amt = 0;
$total_qty = 0;

while ($r = $itemRes->fetch_assoc()) {
    $items[] = $r;
    $taxable += $r['amount'];
    $total_qty += $r['quantity'];
    
    // Your tax logic: gst_amount split into CGST/SGST
    $half_tax = $r['gst_amount'] / 2;
    $cgst_amt += $half_tax;
    $sgst_amt += $half_tax;
}

$grand_total = $taxable + $cgst_amt + $sgst_amt;
$round_off = round($grand_total) - $grand_total;
$net_payable = round($grand_total);

/* ================= 3. PDF GENERATION (GRID LAYOUT) ================= */
$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
$pdf->SetMargins(10,10,10);
$pdf->SetAutoPageBreak(false); // Manual layout control

// Dimensions
$x = 10; 
$y = 10;
$w = 190; 

// --- TITLE ---
$pdf->SetFont('Arial','B',10);
$pdf->Cell($w, 6, 'TAX INVOICE', 0, 1, 'C');
$y = $pdf->GetY();

/* --- HEADER GRID --- */
$h_header = 40; 
$pdf->SetFont('Arial','',8);
$pdf->Rect($x, $y, $w, $h_header); // Main Outer Box

// 1. LEFT SIDE: Company Info
$pdf->SetXY($x+2, $y+2);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(90, 5, $row['company_name'], 0, 1);
$pdf->SetFont('Arial','',8);
$pdf->SetX($x+2);
$pdf->MultiCell(90, 4, $row['company_address'] . "\nGSTIN: " . $row['company_gstin'] . "\nState: " . $row['state'] . " (" . $row['state_code'] . ")", 0, 'L');

// 2. RIGHT SIDE: Invoice Details Grid
$mid_x = $x + 95;
$pdf->Line($mid_x, $y, $mid_x, $y+$h_header); // Vertical Divider

// --- Row 1: Invoice No & Date (Fixed Overlap) ---
$pdf->SetXY($mid_x, $y);
// Draw Borders
$pdf->Cell(47.5, 8, '', 'R,B'); 
$pdf->Cell(47.5, 8, '', 'B', 1);
// Draw Labels (Small)
$pdf->SetXY($mid_x + 1, $y + 1);
$pdf->SetFont('Arial','',6);
$pdf->Cell(47.5, 3, 'Invoice No.', 0, 0); 
$pdf->Cell(47.5, 3, 'Dated', 0, 1);
// Draw Values (Bold)
$pdf->SetXY($mid_x + 1, $y + 4); 
$pdf->SetFont('Arial','B',8);
$pdf->Cell(47.5, 4, $row['invoice_no'], 0, 0); 
$pdf->Cell(47.5, 4, $row['date'], 0, 1);

// --- Row 2 (Placeholders) ---
$pdf->SetXY($mid_x, $y+8);
$pdf->SetFont('Arial','',8);
$pdf->Cell(47.5, 8, 'Delivery Note', 'R,B'); 
$pdf->Cell(47.5, 8, 'Mode/Terms of Payment', 'B', 1);

// --- Row 3 (Placeholders) ---
$pdf->SetXY($mid_x, $y+16);
$pdf->Cell(47.5, 8, 'Reference No. & Date', 'R,B');
$pdf->Cell(47.5, 8, 'Other References', 'B', 1);

// --- Row 4 (Placeholders) ---
$pdf->SetXY($mid_x, $y+24);
$pdf->Cell(47.5, 8, 'Buyer\'s Order No.', 'R,B');
$pdf->Cell(47.5, 8, 'Dated', 'B', 1);

// --- Row 5 (Placeholders) ---
$pdf->SetXY($mid_x, $y+32);
$pdf->Cell(47.5, 8, 'Dispatch Doc No.', 'R'); 
$pdf->Cell(47.5, 8, 'Delivery Note Date', 0, 1);

$y += $h_header;

/* --- PARTIES SECTION --- */
$h_party = 30;
$pdf->Rect($x, $y, $w, $h_party);

// Consignee (Top Left)
$pdf->SetXY($x, $y);
$pdf->SetFont('Arial','',7);
$pdf->Cell(95, 4, ' Consignee (Ship to)', 'B,R', 1);
$pdf->SetX($x+2);
$pdf->SetFont('Arial','B',8);
$pdf->Cell(90, 4, $row['customer_name'], 0, 1);
$pdf->SetX($x+2);
$pdf->SetFont('Arial','',8);
$pdf->MultiCell(90, 4, $row['customer_address'], 0, 'L');

// Buyer (Bottom Left)
$mid_y_party = $y + ($h_party/2);
$pdf->Line($x, $mid_y_party, $mid_x, $mid_y_party); 

$pdf->SetXY($x, $mid_y_party);
$pdf->SetFont('Arial','',7);
$pdf->Cell(95, 4, ' Buyer (Bill to)', 'B,R', 1);
$pdf->SetX($x+2);
$pdf->SetFont('Arial','B',8);
$pdf->Cell(90, 4, $row['customer_name'], 0, 1);

// Right Side (Transport Placeholders)
$pdf->Line($mid_x, $y, $mid_x, $y+$h_party); 
$pdf->SetXY($mid_x, $y);
$pdf->Cell(47.5, 8, ' Dispatched Through', 'R,B');
$pdf->Cell(47.5, 8, ' Destination', 'B', 1);

$pdf->SetXY($mid_x, $y+8);
$pdf->Cell(47.5, 8, ' Bill of Lading/LR-RR No.', 'R,B');
$pdf->Cell(47.5, 8, ' Motor Vehicle No.', 'B', 1);

$pdf->SetXY($mid_x, $y+16);
$pdf->Cell(95, 4, ' Terms of Delivery', 0, 1);

$y += $h_party;

/* --- ITEM TABLE --- */
// Layout columns: Sl, Desc, HSN, Qty, Rate, Per, Amt
$cw = [10, 85, 20, 15, 20, 10, 30]; 

$pdf->SetXY($x, $y);
$pdf->SetFont('Arial','B',8);
$pdf->Cell($cw[0], 6, 'Sl', 1, 0, 'C');
$pdf->Cell($cw[1], 6, 'Description of Goods', 1, 0, 'C');
$pdf->Cell($cw[2], 6, 'HSN/SAC', 1, 0, 'C');
$pdf->Cell($cw[3], 6, 'Qty', 1, 0, 'C');
$pdf->Cell($cw[4], 6, 'Rate', 1, 0, 'C');
$pdf->Cell($cw[5], 6, 'Per', 1, 0, 'C');
$pdf->Cell($cw[6], 6, 'Amount', 1, 1, 'C');

$y_table_start = $pdf->GetY();
$h_table = 100; // Fixed height to ensure vertical lines go down
$y_table_end = $y_table_start + $h_table;

$pdf->SetFont('Arial','',8);

$sl = 1;
foreach ($items as $it) {
    $pdf->SetX($x);
    // Draw cells with 0 borders, we draw lines later
    $pdf->Cell($cw[0], 5, $sl++, 0, 0, 'C');
    $pdf->Cell($cw[1], 5, $it['product_name'], 0, 0, 'L');
    $pdf->Cell($cw[2], 5, '', 0, 0, 'C'); // HSN Placeholder
    $pdf->Cell($cw[3], 5, $it['quantity'], 0, 0, 'C');
    $pdf->Cell($cw[4], 5, number_format($it['rate'], 2), 0, 0, 'R');
    $pdf->Cell($cw[5], 5, 'Pcs', 0, 0, 'C');
    $pdf->Cell($cw[6], 5, number_format($it['amount'], 2), 0, 1, 'R');
}

// Draw Vertical Grid Lines from top of table to bottom of table
$curr_x = $x;
foreach ($cw as $width) {
    $pdf->Line($curr_x, $y_table_start, $curr_x, $y_table_end);
    $curr_x += $width;
}
$pdf->Line($curr_x, $y_table_start, $curr_x, $y_table_end); // Final Right Line
$pdf->Line($x, $y_table_end, $x+$w, $y_table_end); // Bottom Horizontal Line

/* --- TOTALS INSIDE GRID --- */
// Position just above the bottom line of the table
$pdf->SetY($y_table_end - 20); 

// CGST
$pdf->SetX($x + $cw[0] + $cw[1] + $cw[2] + $cw[3]); // Start at Rate/Per area
$pdf->Cell(40, 5, 'CGST', 0, 0, 'R');
$pdf->SetX($x + $w - $cw[6]);
$pdf->Cell($cw[6], 5, number_format($cgst_amt, 2), 0, 1, 'R');

// SGST
$pdf->SetX($x + $cw[0] + $cw[1] + $cw[2] + $cw[3]);
$pdf->Cell(40, 5, 'SGST', 0, 0, 'R');
$pdf->SetX($x + $w - $cw[6]);
$pdf->Cell($cw[6], 5, number_format($sgst_amt, 2), 0, 1, 'R');

// Round Off
$pdf->SetX($x + $cw[0] + $cw[1] + $cw[2] + $cw[3]);
$pdf->Cell(40, 5, 'Rounding Off', 0, 0, 'R');
$pdf->SetX($x + $w - $cw[6]);
$pdf->Cell($cw[6], 5, number_format($round_off, 2), 0, 1, 'R');

/* --- BOTTOM TOTAL BAR --- */
$pdf->SetY($y_table_end);
$pdf->SetFont('Arial','B',9);
$pdf->Cell($cw[0]+$cw[1]+$cw[2], 6, 'Total', 1, 0, 'R');
$pdf->Cell($cw[3], 6, $total_qty . ' pcs', 1, 0, 'C');
$pdf->Cell($cw[4]+$cw[5], 6, '', 1, 0); 
$pdf->Cell($cw[6], 6, number_format($net_payable, 2), 1, 1, 'R');

/* --- AMOUNT IN WORDS & SUMMARY --- */
$pdf->SetFont('Arial','',9);
$pdf->Cell(35, 6, 'Amount (in words): ', 'L,B', 0);
$pdf->Cell($w-35, 6, getIndianCurrency($net_payable), 'R,B', 1);

// Tax Summary Table
$pdf->Ln(2);
$pdf->SetFont('Arial','',7);
$pdf->Cell(60, 4, 'Taxable Value', 1, 0, 'R');
$pdf->Cell(40, 4, 'CGST Amount', 1, 0, 'R');
$pdf->Cell(40, 4, 'SGST Amount', 1, 0, 'R');
$pdf->Cell(50, 4, 'Total Tax', 1, 1, 'R');

$pdf->Cell(60, 4, number_format($taxable, 2), 1, 0, 'R');
$pdf->Cell(40, 4, number_format($cgst_amt, 2), 1, 0, 'R');
$pdf->Cell(40, 4, number_format($sgst_amt, 2), 1, 0, 'R');
$pdf->Cell(50, 4, number_format($cgst_amt+$sgst_amt, 2), 1, 1, 'R');

/* --- FOOTER --- */
$pdf->Ln(5);
$y_footer = $pdf->GetY();

// Declaration
$pdf->SetFont('Arial','',7);
$pdf->MultiCell(95, 4, "Declaration:\nWe declare that this invoice shows the actual price of the goods described and that all particulars are true and correct.", 0, 'L');

// Signature
$pdf->SetXY($x + 95, $y_footer);
$pdf->Cell(95, 4, 'For ' . $row['company_name'], 1, 1, 'R');
$pdf->SetX($x + 95);
$pdf->Cell(95, 15, '', 'L,R', 1); // Space for sign
$pdf->SetX($x + 95);
$pdf->Cell(95, 4, 'Authorised Signatory', 'L,B,R', 1, 'R');

$pdf->Output('I','invoice_'.$row['invoice_no'].'.pdf');
ob_end_flush();
?>