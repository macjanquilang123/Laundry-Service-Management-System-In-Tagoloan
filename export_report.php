<?php
// FILE: export_report.php

require_once "auth.php";

// Sinunod ko ang request mong path
require_once(__DIR__ . '/tcpdf/tcpdf.php');

check_authentication();
date_default_timezone_set('Asia/Manila');

// 1. Get Filters
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-t');

// 2. Fetch Data
try {
    $start_datetime = $start_date . " 00:00:00";
    $end_datetime = $end_date . " 23:59:59";

    // Summary - FIXED: Removed comments and 'amount_paid_recorded' column usage
    $stmt = $pdo->prepare("SELECT 
        SUM(total_amount) as total_revenue, 
        COUNT(order_id) as total_count, 
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed_count
        FROM laundry_orders 
        WHERE created_at BETWEEN ? AND ? AND status != 'Cancelled'");
    $stmt->execute([$start_datetime, $end_datetime]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // List - Uses SELECT *
    $stmt = $pdo->prepare("SELECT * FROM laundry_orders 
        WHERE created_at BETWEEN ? AND ? 
        ORDER BY created_at ASC");
    $stmt->execute([$start_datetime, $end_datetime]); 
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

// 3. Setup TCPDF
// 1. Landscape Orientation: 'L' instead of 'P'
$pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetTitle('Sales Report Preview');

// 4. Page Numbers: setPrintFooter(true)
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(true); // Enable Footer for page numbers
$pdf->AddPage();

// 5. Watermark: Custom Footer Class (Retained but using default TCPDF footer features)
class PDF_with_Watermark extends TCPDF {
    public function Footer() {
        // Set font
        $this->SetY(-10); // Position at 10 mm from bottom
        $this->SetFont('helvetica', 'B', 8);
        $this->SetTextColor(150, 150, 150); // Gray color for the watermark

        // Watermark text
        $this->Cell(0, 5, 'LAUNDRY SERVICE MANAGEMENT SYSTEM', 0, 0, 'L', 0, '', 0, false, 'T', 'M');
        
        // Page number
        $this->SetY(-10);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(0, 0, 0); // Black color for page number
        $this->Cell(0, 5, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'R', 0, '', 0, false, 'T', 'M');
    }
}

// 4. HTML Content
$html = '
<div style="text-align:center; background-color:#E0F7FA; padding: 10px;">
    <h1 style="color:#007BFF;">Thirdy\'s Labada Services</h1>
    <h3>Sales Report</h3>
    <p style="font-size:10px;">' . date('F d, Y', strtotime($start_date)) . ' to ' . date('F d, Y', strtotime($end_date)) . '</p>
</div>
<br>';

// Summary Table - UPDATED: Removed 'Collected' column
$html .= '
<table cellpadding="5" width="100%">
    <tr>
        <td width="50%"><b>Total Sales:</b><br>PHP ' . number_format($summary['total_revenue'] ?? 0, 2) . '</td> 
        <td width="50%"><b>Orders:</b><br>' . number_format($summary['total_count'] ?? 0) . ' (' . ($summary['completed_count'] ?? 0) . ' Completed)</td> 
    </tr>
</table><br><br>';

// Details Table - UPDATED: Removed 'Paid Amt. (₱)' column and adjusted widths
$html .= '<table border="1" cellpadding="4" style="font-size:9px; border-collapse:collapse;">
    <tr style="background-color:#007BFF; color:#FFFFFF; font-weight:bold;">
        <th width="8%">ID</th>
        <th width="10%">Date</th>
        <th width="35%">Customer</th>
        <th width="15%">Service</th>
        <th width="15%">Status</th>
        <th width="17%" align="right">Total Amt. (₱)</th>
    </tr>';

$grand_total_amount = 0;
// $grand_total_paid is removed

if (count($orders) > 0) {
    foreach ($orders as $row) {
        
        // Determine color based on status
        $status_text = htmlspecialchars($row['status']);
        $style = '';
        
        if (strtolower($status_text) == 'completed') {
            $style = 'color: #15803d; font-weight: bold;'; // Tailwind green-700 equivalent
        } elseif (strtolower($status_text) == 'pending') {
            $style = 'color: #b45309; font-weight: bold;'; // Tailwind orange-700 equivalent
        } elseif (strtolower($status_text) == 'cancelled') {
             $style = 'color: #4b5563;'; // Tailwind gray-600 equivalent
        }
        
        $html .= '<tr>
            <td>#' . $row['order_id'] . '</td>
            <td>' . date('M d', strtotime($row['created_at'])) . '</td>
            <td>' . htmlspecialchars($row['full_name']) . '</td>
            <td>' . htmlspecialchars($row['service_type']) . '</td>
            <td style="' . $style . '">' . $status_text . '</td>
            <td align="right">' . number_format($row['total_amount'], 2) . '</td>
        </tr>';
        
        $grand_total_amount += $row['total_amount'];
        // Removed accumulation for $grand_total_paid
    }
    
    // Total Row - colspan adjusted to 5 (4 data columns + 1 Grand Totals label)
    $html .= '<tr style="background-color:#F5F5F5; font-weight:bold;">
        <td colspan="5" align="right">GRAND TOTALS:</td>
        <td align="right">PHP ' . number_format($grand_total_amount, 2) . '</td>
    </tr>';
    
} else {
    // Empty row colspan adjusted to 6
    $html .= '<tr><td colspan="6" align="center">No records found.</td></tr>';
}
$html .= '</table>';

// 3. Watermark: Manual addition for simplicity in the last page
$html .= '<br><br><p style="font-size:8px; text-align:left; color: #969696; font-weight: bold;">THIRDY\'S LAUNDRY SERVICE MANAGEMENT SYSTEM</p>';


// Footer (Original content, which will be near the bottom)
$html .= '<br><p style="font-size:8px; text-align:center;">Generated on ' . date('Y-m-d H:i') . '</p>';

// 5. Output - INLINE VIEW (PREVIEW) - ADDED HEADERS AND EXIT FOR RELIABLE INLINE VIEW
$pdf->writeHTML($html, true, false, true, false, '');

$filename = 'Sales_Report_' . date('m-d-Y', strtotime($start_date)) . '_to_' . date('m-d-Y', strtotime($end_date)) . '.pdf';

// Force Content-Type header to help ensure inline display in the browser tab
header('Content-Type: application/pdf');

// Output the PDF in Inline mode ('I')
$pdf->Output($filename, 'I'); 

// Ensure script stops immediately after sending PDF output
exit; 
?>