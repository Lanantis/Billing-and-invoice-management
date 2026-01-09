<?php
ob_start();
require 'config.php';
require __DIR__.'/fpdf/fpdf.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) die('Invalid Purchase ID');

/* HEADER */
$row = $conn->query("
SELECT 
    p.invoice_no, p.date,
    c.name AS company_name,
    c.address AS company_address,
    c.gstin AS company_gstin,
    c.state, c.state_code,
    s.name AS customer_name,
    s.address AS customer_address
FROM purchase p
LEFT JOIN companies c ON c.id = p.company_id
JOIN suppliers s ON s.id = p.supplier_id
WHERE p.id = $id
")->fetch_assoc();

if (!$row) die('Purchase not found');

/* ITEMS */
$itemRes = $conn->query("
SELECT pr.name AS product_name,
       pi.quantity, pi.rate, pi.amount, pi.gst_amount
FROM purchase_items pi
JOIN products pr ON pr.id = pi.product_id
WHERE pi.purchase_id = $id
");

$items = [];
$taxable = $cgst = $sgst = 0;

while ($r = $itemRes->fetch_assoc()) {
    $items[] = $r;
    $taxable += $r['amount'];
    $cgst += $r['gst_amount'] / 2;
    $sgst += $r['gst_amount'] / 2;
}

$grand_total = $taxable + $cgst + $sgst;

/* PDF – SAME LAYOUT AS SALES */
class CustomPDF extends FPDF {}
$pdf = new CustomPDF();
$pdf->AddPage();
$pdf->SetMargins(10,10,10);
$pdf->SetFont('Arial','',9);

/* HEADER */
$pdf->Cell(70,4,$row['company_name'],1,0);
$pdf->Cell(35,4,'Invoice No',1,0);
$pdf->Cell(0,4,$row['invoice_no'],1,1);

$pdf->Cell(70,4,$row['company_address'],1,0);
$pdf->Cell(35,4,'Dated',1,0);
$pdf->Cell(0,4,$row['date'],1,1);

$pdf->Cell(70,4,'GSTIN : '.$row['company_gstin'],1,0);
$pdf->Cell(35,4,'State',1,0);
$pdf->Cell(0,4,$row['state'].' ('.$row['state_code'].')',1,1);

/* SUPPLIER */
$pdf->Ln(1);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(95,4,'Supplier (Bill From)',1,1);
$pdf->SetFont('Arial','',9);
$pdf->Cell(95,4,$row['customer_name'],1,1);
$pdf->Cell(95,4,$row['customer_address'],1,1);

/* ITEMS + TOTALS */
$pdf->Ln(1);
$pdf->SetFont('Arial','B',8);
$pdf->SetFillColor(230,230,230);
$pdf->Cell(10,5,'Sl',1,0,'C',true);
$pdf->Cell(105,5,'Description of Goods',1,0,'L',true);
$pdf->Cell(18,5,'Qty',1,0,'R',true);
$pdf->Cell(25,5,'Rate',1,0,'R',true);
$pdf->Cell(30,5,'Amount',1,1,'R',true);

$pdf->SetFont('Arial','',8);
$sl = 1;
foreach ($items as $it) {
    $pdf->Cell(10,5,$sl++,1);
    $pdf->Cell(105,5,$it['product_name'],1);
    $pdf->Cell(18,5,$it['quantity'],1,0,'R');
    $pdf->Cell(25,5,number_format($it['rate'],2),1,0,'R');
    $pdf->Cell(30,5,number_format($it['amount'],2),1,1,'R');
}

$pdf->SetFont('Arial','B',8);
$pdf->Cell(128,5,'Grand Total',1,0,'R');
$pdf->Cell(30,5,number_format($grand_total,2),1,1,'R');

$pdf->Output('I','Purchase_'.$row['invoice_no'].'.pdf');
ob_end_flush();