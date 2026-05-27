<?php
require_once __DIR__ . '/includes/dbconnect.php';
require_once __DIR__ . '/includes/settings_helper.php';
require("vendor/fpdf/fpdf.php");

// Initialize settings
initializeDefaultSettings($conn);

// Get settings from database
$company_info = getCompanyInfo($conn);
$email_settings = getEmailSettings($conn);
$tax_settings = getTaxSettings($conn);
$payment_settings = getPaymentSettings($conn);

// Email Configuration - Using Mailtrap API
$MAILTRAP_API_KEY = '61fd9a60747bfe61ca9ce5fc240a74cc'; // Your Mailtrap API token
$MAILTRAP_ENDPOINT = 'https://api.mailtrap.io/api/send'; // Mailtrap API endpoint
$APP_EMAIL = 'hello@demomailtrap.co'; // Your Mailtrap sender email
$APP_NAME = $company_info['name'];
$ENABLE_EMAIL = $email_settings['enabled'];

// PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require "vendor/phpmailer/src/PHPMailer.php";
require "vendor/phpmailer/src/SMTP.php";
require "vendor/phpmailer/src/Exception.php";

$booking_id = $_GET['booking_id'];

if (!$conn) die("Database connection failed");

// 1️⃣ FETCH BOOKING ---------------------------------------------
$booking = $conn->query("
    SELECT * FROM bookings WHERE booking_id = $booking_id
")->fetch_assoc();

if (!$booking) die("Booking not found");

$client_id = $booking['client_id'];
$tour_id   = $booking['tour_id'];

// 2️⃣ FETCH CLIENT ------------------------------------------------
$client = $conn->query("
    SELECT * FROM clients WHERE client_id = $client_id
")->fetch_assoc();

// 3️⃣ FETCH TOUR --------------------------------------------------
$tour = $conn->query("
    SELECT * FROM tours WHERE tour_id = $tour_id
")->fetch_assoc();

if (!$tour) die("Tour not found");

// 4️⃣ GENERATE INVOICE FROM TEMPLATE --------------------------
// Generate sequential invoice number
$invoice_counter_file = __DIR__ . '/invoices/.invoice_counter';

// Create invoices directory if it doesn't exist
if (!is_dir('invoices')) {
    mkdir('invoices', 0755, true);
}

// Get the next invoice number
if (file_exists($invoice_counter_file)) {
    $current_number = (int)file_get_contents($invoice_counter_file);
    $next_number = $current_number + 1;
} else {
    $next_number = 1001; // Starting number
}

// Save the new counter
file_put_contents($invoice_counter_file, $next_number);

// Format invoice number with current year
$current_year = date('Y');
$invoice_no = "INV-" . $current_year . "-" . str_pad($next_number, 5, '0', STR_PAD_LEFT);
$pdf_path = "invoices/" . $invoice_no . ".pdf";

// Load the template
$template = file_get_contents(__DIR__ . '/templates/invoice_template.html');

// Calculate tax based on settings
$subtotal = $booking['total_price'] ?? 0;
$tax_amount = $tax_settings['enabled'] ? calculateTax($conn, $subtotal) : 0;
$grand_total = $subtotal + $tax_amount;

// Prepare replacement data
$replacements = [
    '{INVOICE_NO}' => $invoice_no,
    '{INVOICE_DATE}' => date('Y-m-d'),
    '{CLIENT_NAME}' => htmlspecialchars($client['name'] ?? 'N/A'),
    '{CLIENT_EMAIL}' => htmlspecialchars($client['email'] ?? 'N/A'),
    '{CLIENT_PHONE}' => htmlspecialchars($client['phone'] ?? 'N/A'),
    '{CLIENT_ADDRESS}' => htmlspecialchars($client['address'] ?? 'N/A'),
    '{BOOKING_ID}' => $booking_id,
    '{PARTICIPANTS}' => $booking['participants'] ?? 1,
    '{TOUR_NAME}' => htmlspecialchars($tour['name'] ?? ''),
    '{TOUR_DESTINATION}' => htmlspecialchars($tour['destination'] ?? ''),
    '{TOUR_DURATION}' => $tour['duration'] ?? 1,
    '{UNIT_PRICE}' => number_format(($booking['total_price'] ?? 0) / ($booking['participants'] ?? 1), 2),
    '{SUBTOTAL}' => number_format($subtotal, 2),
    '{TAX_RATE}' => $tax_settings['rate'],
    '{TAX_AMOUNT}' => number_format($tax_amount, 2),
    '{TOTAL_PRICE}' => number_format($grand_total, 2),
    '{CURRENCY}' => $payment_settings['currency'],
    '{COMPANY_NAME}' => htmlspecialchars($company_info['name']),
    '{COMPANY_EMAIL}' => htmlspecialchars($company_info['email']),
    '{COMPANY_PHONE}' => htmlspecialchars($company_info['phone']),
    '{COMPANY_ADDRESS}' => htmlspecialchars($company_info['address']),
    '{PAYMENT_TERMS}' => htmlspecialchars($payment_settings['payment_terms'])
];

// Replace placeholders
$html_content = str_replace(array_keys($replacements), array_values($replacements), $template);

// Create invoices directory if it doesn't exist
if (!is_dir('invoices')) {
    mkdir('invoices', 0755, true);
}

// Convert HTML to PDF using a simple HTML to PDF conversion
// For now, we'll save as HTML and provide a PDF version
$html_path = "invoices/" . $invoice_no . ".html";
file_put_contents($html_path, $html_content);

// Try to convert HTML to PDF using dompdf or save HTML version
$pdf_saved = false;
$pdf_error = '';

try {
    // Load dompdf autoloader
    $dompdf_autoload = __DIR__ . '/vendor/dompdf/vendor/autoload.php';
    
    if (file_exists($dompdf_autoload)) {
        require_once $dompdf_autoload;
        
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html_content);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        // Try to write the PDF file
        $pdf_output = $dompdf->output();
        if (!empty($pdf_output)) {
            file_put_contents($pdf_path, $pdf_output);
            $pdf_saved = true;
            error_log("PDF saved successfully: " . $pdf_path);
        } else {
            $pdf_error = "Dompdf output is empty";
            error_log("PDF Error: " . $pdf_error);
        }
    } else {
        $pdf_error = "Dompdf autoloader not found at: " . $dompdf_autoload;
        error_log("PDF Error: " . $pdf_error);
    }
} catch (Exception $e) {
    $pdf_error = $e->getMessage();
    error_log("PDF Conversion Error: " . $pdf_error);
    $pdf_saved = false;
}

// If PDF failed, show error in response
if (!$pdf_saved) {
    error_log("Falling back to HTML version. Error: " . $pdf_error);
}

// 5️⃣ SEND EMAIL WITH ATTACHMENT (Using Mailtrap API) -----------
if ($ENABLE_EMAIL) {
    try {
        // Check if API key is configured
        if (empty($MAILTRAP_API_KEY) || $MAILTRAP_API_KEY === 'your-api-key') {
            throw new Exception('Mailtrap API key not configured.');
        }

        // Read the PDF file as base64 (if it was created)
        $pdf_base64 = '';
        if ($pdf_saved && file_exists($pdf_path)) {
            $pdf_content = file_get_contents($pdf_path);
            $pdf_base64 = base64_encode($pdf_content);
        } else if (file_exists($html_path)) {
            // If PDF conversion failed, attach HTML version
            $html_content_file = file_get_contents($html_path);
            $pdf_base64 = base64_encode($html_content_file);
        }

        // Prepare the email payload
        $attachments = [];
        if (!empty($pdf_base64)) {
            $attachments[] = [
                'filename' => ($pdf_saved ? $invoice_no . '.pdf' : $invoice_no . '.html'),
                'type' => ($pdf_saved ? 'application/pdf' : 'text/html'),
                'content' => $pdf_base64
            ];
        }

        $email_data = [
            'from' => [
                'address' => $APP_EMAIL,
                'name' => $APP_NAME
            ],
            'to' => [
                [
                    'address' => $client['email'],
                    'name' => $client['name']
                ]
            ],
            'subject' => 'Your Booking Invoice - ' . $invoice_no,
            'html' => "
                <h2>Hello " . htmlspecialchars($client['name']) . ",</h2>
                <p>Thank you for booking with " . $APP_NAME . ".</p>
                <p>Your invoice is attached below.</p>
                <br>
                <p><strong>Booking Details:</strong></p>
                <ul>
                    <li>Invoice: " . $invoice_no . "</li>
                    <li>Subtotal: Rs " . number_format($subtotal, 2) . "</li>
                    <li>Tax (15%): Rs " . number_format($tax_amount, 2) . "</li>
                    <li><strong>Total Amount: Rs " . number_format($grand_total, 2) . "</strong></li>
                </ul>
                <p>Best regards,<br>" . $APP_NAME . "</p>
            ",
            'attachments' => $attachments
        ];

        // Send via Mailtrap API
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $MAILTRAP_ENDPOINT);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($email_data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Api-Token: ' . $MAILTRAP_API_KEY
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http_code === 200 || $http_code === 201) {
            echo "Invoice Generated & Emailed Successfully!";
        } else {
            echo "Invoice Generated! Email could not be sent. (Error: " . $http_code . ")";
        }
    } catch (Exception $e) {
        echo "Invoice Generated! Email Error: " . $e->getMessage();
    }
} else {
    echo "Invoice Generated Successfully! (Email disabled)";
}
?>
