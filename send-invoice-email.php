<?php
session_start();
require 'db.php';
require 'vendor/autoload.php'; // PHPMailer autoload
require('fpdf.php');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class PDFInvoice extends FPDF
{
    // Header
    function Header()
    {
        if (file_exists('logo.png')) {
            $this->Image('logo.png',10,6,30);
        }
        $this->SetFont('Arial','B',16);
        $this->Cell(0,10,'JBM Cleaning Services',0,1,'R');
        $this->SetFont('Arial','',10);
        $this->Cell(0,5,'123 Cleaning St, City, Country',0,1,'R');
        $this->Cell(0,5,'Phone: +971 50 123 4567',0,1,'R');
        $this->Ln(10);
    }

    // Footer
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Thank you for your business!',0,0,'C');
    }

    function invoiceTitle($invoiceId, $bookingDate)
    {
        $this->SetFont('Arial','B',18);
        $this->Cell(0,10,'Invoice #'.$invoiceId,0,1,'C');
        $this->SetFont('Arial','',12);
        $this->Cell(0,8,'Booking Date: '.$bookingDate,0,1,'C');
        $this->Ln(10);
    }

    function customerInfo($name, $email)
    {
        $this->SetFont('Arial','B',14);
        $this->Cell(0,10,'Invoice To:',0,1);
        $this->SetFont('Arial','',12);
        $this->Cell(0,8,$name,0,1);
        $this->Cell(0,8,$email,0,1);
        $this->Ln(10);
    }

    function invoiceTableHeader()
    {
        $this->SetFont('Arial','B',12);
        $this->SetFillColor(230,230,230);
        $this->Cell(60,10,'Description',1,0,'C',true);
        $this->Cell(40,10,'Date',1,0,'C',true);
        $this->Cell(40,10,'Payment Method',1,0,'C',true);
        $this->Cell(40,10,'Amount (AED)',1,1,'C',true);
    }

    function invoiceTableRow($service, $date, $paymentMethod, $amount)
    {
        $this->SetFont('Arial','',12);
        $this->Cell(60,10,$service,1);
        $this->Cell(40,10,$date,1);
        $this->Cell(40,10,$paymentMethod,1);
        $this->Cell(40,10,number_format($amount, 2),1,1,'R');
    }
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$payment_id = intval($_POST['payment_id']);
$email_to = filter_var($_POST['email_to'], FILTER_VALIDATE_EMAIL);
$email_message = trim($_POST['email_message'] ?? '');

if (!$email_to) {
    echo json_encode(['success' => false, 'error' => 'Invalid email address']);
    exit;
}

// Fetch payment + related info
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS customer_name, c.email AS customer_email, s.name AS service_name, b.booking_date, p.payment_method, p.status, p.notes
    FROM payments p
    JOIN bookings b ON p.booking_id = b.id
    JOIN customers c ON b.customer_id = c.id
    JOIN services s ON b.service_id = s.id
    WHERE p.id = ?
");
$stmt->execute([$payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    echo json_encode(['success' => false, 'error' => 'Payment not found']);
    exit;
}

// Generate PDF in memory
$pdf = new PDFInvoice();
$pdf->AddPage();
$pdf->invoiceTitle($payment['id'], $payment['booking_date']);
$pdf->customerInfo($payment['customer_name'], $payment['customer_email']);
$pdf->invoiceTableHeader();
$pdf->invoiceTableRow($payment['service_name'], $payment['payment_date'], $payment['payment_method'], $payment['amount']);
$pdf->Ln(10);
$pdf->SetFont('Arial','',12);
$pdf->MultiCell(0,8,"Notes:\n" . $payment['notes']);

// Get PDF content as string
$pdfContent = $pdf->Output('', 'S');

// Send email
$mail = new PHPMailer(true);
try {
    //$mail->SMTPDebug = 2; // Uncomment to debug SMTP issues
    $mail->isSMTP();
    $mail->Host = 'smtp.hostinger.com';  // update with your SMTP
    $mail->SMTPAuth = true;
    $mail->Username = 'no-reply@jbmdxb-ae.com'; // your email
    $mail->Password = 'Password_2025.';         // your email password
    $mail->SMTPSecure = 'ssl';
    $mail->Port = 465;

    $mail->setFrom('no-reply@jbmdxb-ae.com', 'JBM Cleaning Services');
    $mail->addAddress($email_to, $payment['customer_name']);

    $mail->addStringAttachment($pdfContent, 'invoice-' . $payment['id'] . '.pdf');

    $mail->isHTML(true);
    $mail->Subject = 'Invoice #' . $payment['id'];
    $mail->Body = nl2br(htmlspecialchars($email_message ?: "Please find your invoice attached."));

    $mail->send();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $mail->ErrorInfo]);
}
