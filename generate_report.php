<?php
require_once 'core/dbConfig.php';
require_once __DIR__ . '/libraries/fpdf.php';

// Only admins or super can generate reports
if (!isset($_SESSION['user']) || (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super'])) {
    die('Unauthorized');
}

// Initialize date start and end
$date_start = isset($_GET['date_start']) && $_GET['date_start'] ? $_GET['date_start'] . ' 00:00:00' : null;
$date_end = isset($_GET['date_end']) && $_GET['date_end'] ? $_GET['date_end'] . ' 23:59:59' : null;

$sql = "SELECT o.id, o.total, o.cashier_id, o.date_added, u.username as cashier_name FROM orders o LEFT JOIN users u ON o.cashier_id = u.id";
$params = [];
if ($date_start && $date_end) {
    $sql .= " WHERE o.date_added BETWEEN ? AND ?";
    $params = [$date_start, $date_end];
} elseif ($date_start) {
    $sql .= " WHERE o.date_added >= ?";
    $params = [$date_start];
} elseif ($date_end) {
    $sql .= " WHERE o.date_added <= ?";
    $params = [$date_end];
}
$sql .= " ORDER BY o.date_added ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Create PDF
$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,8,'Transaction Report: Tulin POS System',0,1,'C');
$pdf->SetFont('Arial','',10);
$rangeText = 'All dates';
if ($date_start || $date_end) {
    $rangeText = ($date_start?str_replace(' 00:00:00','',$date_start):'') . ' — ' . ($date_end?str_replace(' 23:59:59','',$date_end):'');
}
$pdf->Cell(0,6,'Date Range: ' . $rangeText,0,1,'C');
$pdf->Ln(4);

// Table header
$pdf->SetFont('Arial','B',10);
$pdf->Cell(25,7,'Order ID',1);
$pdf->Cell(50,7,'Date',1);
$pdf->Cell(60,7,'Cashier',1);
$pdf->Cell(40,7,'Total (PHP)',1,1,'R');

// Table body
$pdf->SetFont('Arial','',10);
$sum = 0;
foreach ($orders as $o) {
    $pdf->Cell(25,7,$o['id'],1);
    $pdf->Cell(50,7,$o['date_added'],1);
    $pdf->Cell(60,7,$o['cashier_name'] ?? 'N/A',1);
    $pdf->Cell(40,7,number_format($o['total'],2),1,1,'R');
    $sum += (float)$o['total'];
}

// last row (grand total)
$pdf->SetFont('Arial','B',11);
$pdf->Cell(135,8,'GRAND TOTAL',1);
$pdf->Cell(40,8,number_format($sum,2),1,1,'R');

$pdf->Output('I','transaction_report.pdf');
exit;
