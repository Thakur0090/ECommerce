<?php
// invoice.php

// 1) Clear any existing output buffers (to avoid stray whitespace)
while (ob_get_level()) {
    ob_end_clean();
}

// 2) Bootstrap: load config, your Order class, and FPDF
require 'includes/config.php';      // sets up $pdo
require 'classes/Order.php';        // must define getOrderById() & getOrderItems()
require 'lib/fpdf/fpdf.php';        // path to your FPDF library

// 3) Validate the incoming order_id
if (empty($_GET['order_id'])) {
    die("No order specified.");
}
$order_id = (int)$_GET['order_id'];

// 4) Fetch the order (including customer name)
$orderObj = new Order($pdo);
$order = $orderObj->getOrderById($order_id);
if (!$order) {
    die("Order not found.");
}

// 5) Fetch the items for that order
$items = $orderObj->getOrderItems($order_id);

// 6) Send PDF headers to force download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="invoice_' . $order_id . '.pdf"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

// 7) Build the PDF
$pdf = new FPDF();
$pdf->AddPage();

// --- Invoice Header ---
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,"Invoice for Order #{$order_id}",0,1,'C');
$pdf->Ln(5);

// --- Customer & Order Info ---
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,8,"Customer: " . $order['name'],0,1);
$pdf->Cell(0,8,"Order Date: " . $order['order_date'],0,1);
$pdf->Ln(10);

// --- Table Header ---
$pdf->SetFont('Arial','B',12);
$pdf->Cell(80,10,"Product",1,0,'C');
$pdf->Cell(30,10,"Qty",1,0,'C');
$pdf->Cell(40,10,"Unit Price",1,0,'C');
$pdf->Cell(40,10,"Subtotal",1,1,'C');

// --- Table Rows ---
$pdf->SetFont('Arial','',12);
foreach ($items as $it) {
    $subtotal = $it['quantity'] * $it['price'];
    $pdf->Cell(80,8, $it['product_name'],1);
    $pdf->Cell(30,8, $it['quantity'],1,0,'C');
    $pdf->Cell(40,8, '$'.number_format($it['price'],2),1,0,'R');
    $pdf->Cell(40,8, '$'.number_format($subtotal,2),1,1,'R');
}

// --- Grand Total ---
$pdf->Ln(5);
$pdf->SetFont('Arial','B',12);
$pdf->Cell(150,10,"Total",1);
$pdf->Cell(40,10,'$'.number_format($order['total'],2),1,1,'R');

// 8) Output the PDF and exit
$pdf->Output('D', 'invoice_' . $order_id . '.pdf');
exit;
