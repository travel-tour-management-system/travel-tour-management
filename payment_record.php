<?php
// payment_record.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/includes/dbconnect.php';

$invoice_id  = $_GET['invoice_id'] ?? '';
$client_name = $_GET['client_name'] ?? '';
$tour_name   = $_GET['tour_name'] ?? '';
$amount      = $_GET['amount'] ?? '';

// Check if user is logged in and is accountant/admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'admin')) {
    header("Location: login.php");
    exit();
}

// Ensure database connection is established
if (!isset($mysqli) || !$mysqli instanceof mysqli) {
    die('Database connection not available.');
}
$conn = $mysqli;

$message = '';
$error = '';

// Helper Functions
function h($str) { 
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8'); 
}

// 1. Fetch Invoices for Payment Dropdown
$invoices = [];
$invoice_q = $conn->query("
    SELECT 
        i.invoice_id, 
        i.invoice_number,
        i.amount_due,
        i.amount_paid,
        i.payment_status,
        b.booking_id,
        c.name AS client_name,
        c.client_id
    FROM invoices i
    JOIN bookings b ON i.booking_id = b.booking_id
    JOIN clients c ON b.client_id = c.client_id
    WHERE i.payment_status IN ('unpaid', 'partially paid')
    ORDER BY i.created_at DESC
");

if ($invoice_q) {
    while ($row = $invoice_q->fetch_assoc()) {
        // Calculate outstanding balance
        $row['outstanding'] = $row['amount_due'] - $row['amount_paid'];
        $invoices[] = $row;
    }
}

// 2. Handle POST Request to Record Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitization and Casting
    $invoice_id       = (int)$_POST['invoice_id'];
    $payment_amount   = (float)$_POST['amount'];
    $payment_date     = trim($_POST['payment_date']);
    $payment_method   = trim($_POST['payment_method']);
    $notes            = trim($_POST['notes']);

    // Validation
    if ($invoice_id <= 0) {
        $error = 'Invalid Invoice selected.';
    } elseif ($payment_amount <= 0) {
        $error = 'Payment amount must be greater than zero.';
    } elseif (empty($payment_date)) {
        $error = 'Payment date is required.';
    }

    if (!$error) {
        // Start transaction for atomicity
        $conn->begin_transaction();

        try {
            // A. Fetch current invoice details & Lock the row
            $stmt = $conn->prepare("
                SELECT amount_due, amount_paid, payment_status 
                FROM invoices 
                WHERE invoice_id = ? 
                FOR UPDATE
            ");
            $stmt->bind_param('i', $invoice_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $invoice = $result->fetch_assoc();
            $stmt->close();

            if (!$invoice) {
                throw new Exception("Invoice not found.");
            }

            // Check if invoice is already paid
            if ($invoice['payment_status'] == 'paid') {
                throw new Exception("This invoice is already fully paid.");
            }

            $current_paid = (float)$invoice['amount_paid'];
            $total_due    = (float)$invoice['amount_due'];
            $new_paid     = $current_paid + $payment_amount;
            $outstanding  = $total_due - $new_paid;

            // Prevent overpayment (allowing 0.01 float variance)
            if ($new_paid > ($total_due + 0.01)) { 
                $outstanding_before = number_format($total_due - $current_paid, 2);
                throw new Exception("Payment exceeds balance. Outstanding Amount: Rs $outstanding_before");
            }
            
            // B. Determine new payment status
            $new_status = 'partially paid';
            if ($outstanding < 0.01) { 
                $new_status = 'paid';
                $outstanding = 0.00;
            }

            // C. Insert into payments table
            $stmt = $conn->prepare("
                INSERT INTO payments (invoice_id, amount_paid, payment_method, payment_reference, notes, paid_at) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $reference = "PAY-" . date('YmdHis');
            $stmt->bind_param('idssss', 
                $invoice_id, 
                $payment_amount, 
                $payment_method, 
                $reference,
                $notes, 
                $payment_date
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Error recording payment: " . $stmt->error);
            }
            $payment_id = $stmt->insert_id;
            $stmt->close();

            // D. Update invoices table
            $stmt = $conn->prepare("
                UPDATE invoices 
                SET amount_paid = ?, 
                    payment_status = ?
                WHERE invoice_id = ?
            ");
            $stmt->bind_param('dsi', $new_paid, $new_status, $invoice_id);
            
            if (!$stmt->execute()) {
                throw new Exception("Error updating invoice status: " . $stmt->error);
            }
            $stmt->close();

            // E. Commit transaction
            $conn->commit();
            
            // Get invoice number for success message
            $stmt = $conn->prepare("SELECT invoice_number FROM invoices WHERE invoice_id = ?");
            $stmt->bind_param('i', $invoice_id);
            $stmt->execute();
            $stmt->bind_result($invoice_number);
            $stmt->fetch();
            $stmt->close();
            
            // Store success message in session
            $_SESSION['success_message'] = "Payment of Rs " . number_format($payment_amount, 2) . " successfully recorded for Invoice #$invoice_number. Payment ID: $payment_id";
            
            // REDIRECT BACK TO INVOICES.PHP AFTER SUCCESSFUL PAYMENT
            header("Location: invoice.php");
            exit;

        } catch (Exception $e) {
            $conn->rollback(); // Revert all changes if anything failed
            $error = "Transaction failed: " . $e->getMessage();
        }
    }
}

// Get payment methods from database enum or define array
$payment_methods = ['cash', 'card', 'bank transfer', 'mobile payment'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Client Payment - Accountant</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            min-height: 100vh;
            color: #333;
        }

        /* Container */
        .container {
            max-width: 900px;
            margin: 30px auto;
            padding: 20px;
        }

        /* Header with Back Button */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        .back-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .back-btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .page-title {
            font-size: 28px;
            color: #2c3e50;
            font-weight: 700;
        }

        /* Card Design */
        .card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
            padding: 30px;
            margin-bottom: 25px;
            border-left: 5px solid #3498db;
        }

        .card-header {
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .card-title {
            font-size: 22px;
            color: #2c3e50;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title i {
            color: #3498db;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 15px;
        }

        .form-control {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: #fafbfc;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.15);
            background: white;
        }

        .form-control[readonly] {
            background: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        /* Invoice Info */
        .invoice-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border: 1px solid #e9ecef;
        }

        .info-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 10px;
        }

        .info-label {
            font-weight: 600;
            color: #495057;
        }

        .info-value {
            color: #2c3e50;
            font-weight: 500;
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 20px;
            color: inherit;
            cursor: pointer;
            padding: 0 5px;
            opacity: 0.7;
            transition: opacity 0.2s;
        }

        .close-btn:hover {
            opacity: 1;
        }

        /* Submit Button */
        .submit-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #27ae60 0%, #219653 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 20px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
                margin: 15px auto;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .page-title {
                font-size: 24px;
            }
            
            .card {
                padding: 20px;
            }
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Loading state */
        .loading {
            position: relative;
            pointer-events: none;
            opacity: 0.7;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container fade-in">
        <!-- Header with Back Button -->
        <div class="header">
            <a href="invoice.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Back to Invoices
            </a>
            <h1 class="page-title">Record Client Payment</h1>
        </div>

        <!-- Alert Messages -->
        <?php if ($error): ?>
            <div class="alert alert-danger" id="errorAlert">
                <div>
                    <i class="fas fa-exclamation-circle"></i> <?= h($error) ?>
                </div>
                <button class="close-btn" onclick="document.getElementById('errorAlert').style.display='none'">×</button>
            </div>
        <?php endif; ?>

        <!-- Payment Form Card -->
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-credit-card"></i> Payment Details
                </h2>
            </div>

            <!-- Invoice Information -->
            <?php if ($client_name || $tour_name || $amount): ?>
            <div class="invoice-info">
                <h3 style="margin-bottom: 15px; color: #2c3e50;">
                    <i class="fas fa-file-invoice"></i> Invoice Information
                </h3>
                <div class="info-row">
                    <?php if ($client_name): ?>
                    <div>
                        <div class="info-label">Client Name</div>
                        <div class="info-value"><?= h($client_name) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($tour_name): ?>
                    <div>
                        <div class="info-label">Tour Name</div>
                        <div class="info-value"><?= h($tour_name) ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($amount): ?>
                    <div>
                        <div class="info-label">Amount Due</div>
                        <div class="info-value" style="color: #e74c3c; font-weight: bold;">
                            Rs <?= number_format($amount, 2) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($invoice_id): ?>
                    <div>
                        <div class="info-label">Invoice ID</div>
                        <div class="info-value">#<?= h($invoice_id) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <form method="post" action="payment_record.php" id="paymentForm">
                <!-- Hidden Invoice ID -->
                <input type="hidden" name="invoice_id" value="<?= h($_GET['invoice_id'] ?? '') ?>">
                <input type="hidden" id="amount" name="amount" value="<?= h($_GET['amount'] ?? '') ?>">

                <div class="form-row">
                    <!-- Payment Date -->
                    <div class="form-group">
                        <label for="payment_date">
                            <i class="fas fa-calendar-alt"></i> Payment Date *
                        </label>
                        <input type="date" 
                               id="payment_date" 
                               name="payment_date" 
                               class="form-control" 
                               required 
                               value="<?= isset($_POST['payment_date']) ? h($_POST['payment_date']) : date('Y-m-d') ?>">
                    </div>

                    <!-- Payment Method -->
                    <div class="form-group">
                        <label for="payment_method">
                            <i class="fas fa-money-check-alt"></i> Payment Method *
                        </label>
                        <select id="payment_method" name="payment_method" class="form-control" required>
                            <option value="">-- Select Payment Method --</option>
                            <?php foreach ($payment_methods as $method): ?>
                                <option value="<?= h($method) ?>"
                                    <?= (isset($_POST['payment_method']) && $_POST['payment_method'] == $method) ? 'selected' : '' ?>
                                >
                                    <?= ucwords(h($method)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Notes -->
                <div class="form-group">
                    <label for="notes">
                        <i class="fas fa-sticky-note"></i> Payment Notes (Optional)
                    </label>
                    <textarea id="notes" 
                              name="notes" 
                              class="form-control" 
                              rows="4" 
                              placeholder="Enter payment reference, cheque number, transaction ID, or any other notes..."><?= isset($_POST['notes']) ? h($_POST['notes']) : '' ?></textarea>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="submit-btn" id="submitBtn">
                    <i class="fas fa-save"></i> Record Payment & Return to Invoices
                </button>
            </form>
        </div>
    </div>

    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const errorAlert = document.getElementById('errorAlert');
            if (errorAlert) {
                errorAlert.style.transition = 'opacity 0.5s';
                errorAlert.style.opacity = '0';
                setTimeout(function() {
                    if (errorAlert.parentNode) {
                        errorAlert.style.display = 'none';
                    }
                }, 500);
            }
        }, 5000);

        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const paymentAmount = document.getElementById('amount').value;
            const paymentMethod = document.getElementById('payment_method').value;
            const paymentDate = document.getElementById('payment_date').value;

            // Validate amount
            if (!paymentAmount || parseFloat(paymentAmount) <= 0) {
                e.preventDefault();
                alert('Please enter a valid payment amount');
                return false;
            }

            // Validate payment method
            if (!paymentMethod) {
                e.preventDefault();
                alert('Please select a payment method');
                return false;
            }

            // Validate payment date
            if (!paymentDate) {
                e.preventDefault();
                alert('Please select a payment date');
                return false;
            }

            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.classList.add('loading');

            return true;
        });

        // Auto-fill current date if not set
        document.addEventListener('DOMContentLoaded', function() {
            const paymentDateField = document.getElementById('payment_date');
            if (paymentDateField && !paymentDateField.value) {
                const today = new Date().toISOString().split('T')[0];
                paymentDateField.value = today;
            }

            // Add input validation feedback
            const formControls = document.querySelectorAll('.form-control');
            formControls.forEach(function(control) {
                control.addEventListener('blur', function() {
                    if (this.value.trim() === '' && this.hasAttribute('required')) {
                        this.style.borderColor = '#e74c3c';
                    } else {
                        this.style.borderColor = '#e0e0e0';
                    }
                });

                control.addEventListener('input', function() {
                    if (this.value.trim() !== '') {
                        this.style.borderColor = '#3498db';
                    }
                });
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl + Enter to submit form
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                document.getElementById('submitBtn').click();
            }
            
            // Escape to go back
            if (e.key === 'Escape') {
                window.location.href = 'invoice.php';
            }
        });
    </script>
</body>
</html>