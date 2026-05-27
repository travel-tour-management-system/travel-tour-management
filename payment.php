<?php
// payment_record.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/includes/dbconnect.php';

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

// 1. Fetch Invoices for Payment Dropdown with CORRECT JOIN
// Your invoices table links to bookings, which then links to clients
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
            
            $message = "Payment of Rs " . number_format($payment_amount, 2) . " successfully recorded for Invoice #$invoice_number. Payment ID: $payment_id";
            
            // Redirect to prevent duplicate submissions
            $_SESSION['success_message'] = $message;
            header("Location: payment.php");
            exit;

        } catch (Exception $e) {
            $conn->rollback(); // Revert all changes if anything failed
            $error = "Transaction failed: " . $e->getMessage();
        }
    }
}

// Check for session success message
if (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Get payment methods from database enum or define array
$payment_methods = ['cash', 'card', 'bank transfer', 'mobile payment'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Payment</title>
    <style>
        /* RESET & BASE */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f8f9fa; 
            color: #333;
            min-height: 100vh;
        }

        /* CONTAINER LAYOUT */
        .container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* SIDEBAR */
        .sidebar {
    width: 250px;
    height: 100vh;
    background: #343a40;
    padding-top: 20px;
    position: fixed;
    left: 0;
    top: 0;
    color: white;
}

.sidebar h2 {
    text-align: center;
    font-size: 22px;
    margin-bottom: 20px;
    font-weight: bold;
}

.sidebar a {
    display: block;
    padding: 12px 20px;
    text-decoration: none;
    color: #ddd;
    font-size: 15px;
    transition: 0.3s;
}

.sidebar a:hover, 
.sidebar a.active {
    background: #495057;
    color: #fff;
}

        .logo {
            padding: 25px 20px;
            font-size: 24px;
            font-weight: 700;
            background: #1a252f;
            text-align: center;
            border-bottom: 1px solid #34495e;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-item a {
            display: block;
            padding: 12px 25px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-item a:hover,
        .nav-item a.active {
            background: #34495e;
            color: white;
            border-left: 3px solid #3498db;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
        }

        /* HEADER */
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
            color: #2c3e50;
            margin: 0;
        }

        /* USER INFO */
        .user-info {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-details {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
        }

        .user-role {
            font-size: 12px;
            color: #666;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .user-avatar:hover {
            transform: scale(1.05);
        }

        .user-menu-dropdown {
            position: absolute;
            top: 60px;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            min-width: 180px;
            display: none;
            z-index: 1000;
            overflow: hidden;
        }

        .user-menu-dropdown a {
            display: block;
            padding: 12px 20px;
            color: #2c3e50;
            text-decoration: none;
            border-bottom: 1px solid #eee;
            transition: background 0.2s;
        }

        .user-menu-dropdown a:hover {
            background: #f8f9fa;
        }

        .user-menu-dropdown a:last-child {
            border-bottom: none;
        }

        /* FORM CONTAINER */
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 0 auto;
        }

        /* MESSAGES */
        .message {
            background: #d4edda;
            color: #155724;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #28a745;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }

        .close-message {
            background: none;
            border: none;
            color: inherit;
            font-size: 20px;
            cursor: pointer;
            padding: 0 5px;
        }

        /* FORM STYLES */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-col {
            flex: 1;
        }

        /* OUTSTANDING BALANCE DISPLAY */
        .balance-info {
            background: #fff3cd;
            color: #856404;
            padding: 12px 15px;
            border-radius: 6px;
            margin-top: 5px;
            border: 1px solid #ffeeba;
            font-size: 14px;
            display: none;
        }

        .balance-info.show {
            display: block;
        }

        /* BUTTONS */
        .btn {
            padding: 12px 25px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: #27ae60;
            color: white;
            width: 100%;
        }

        .btn-primary:hover {
            background: #219653;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(39, 174, 96, 0.2);
        }

        .btn-primary:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* INVOICE SUMMARY */
        .invoice-summary {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-top: 10px;
            border-left: 4px solid #3498db;
        }

        .invoice-summary p {
            margin: 5px 0;
            font-size: 14px;
        }

        /* MOBILE MENU TOGGLE */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: #3498db;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 5px;
            border: none;
            font-size: 20px;
            cursor: pointer;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 1024px) {
            .main-content {
                padding: 15px;
            }
            
            .header {
                padding: 15px 20px;
            }
            
            .form-container {
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
            
            .mobile-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
        }
    </style>
</head>
<body>

<button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>

<div class="container">
    <!-- SIDEBAR -->
    <div class="sidebar">
    <h2>admin</h2>
    <a href="dashboard_admin.php">Dashboard</a>
    <a href="tour_admin.php" >Tours</a>
    <a href="booking_admin.php" >Booking</a>
    <a href="client_admin.php">Clients</a>
    <a href="payment.php"class="active" >payment</a>
    <a href="employee_management_admin.php">Employee</a>
    <a href="settings.php">settings</a>
    <a href="logout.php" style="margin-top:20px;">Logout</a>
</div>
    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- HEADER -->
        <header class="header">
            <h1>Record Client Payment</h1>
            <div class="user-info">
                <div class="user-details">
                    <div class="user-name"><?= h($_SESSION['full_name'] ?? 'Accountant') ?></div>
                    <div class="user-role"><?= h($_SESSION['role'] ?? 'Accountant') ?></div>
                </div>
                <div class="user-avatar" id="adminAvatar">AC</div>
                
            </div>
        </header>

        <!-- MESSAGES -->
        <?php if ($error): ?>
            <div class="message error-message" id="errorMessage">
                <?= h($error) ?>
                <button class="close-message" onclick="document.getElementById('errorMessage').style.display='none'">×</button>
            </div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="message" id="successMessage">
                <?= h($message) ?>
                <button class="close-message" onclick="document.getElementById('successMessage').style.display='none'">×</button>
            </div>
        <?php endif; ?>

        <!-- FORM CONTAINER -->
        <div class="form-container">
            <h2 style="margin-bottom: 25px; color: #2c3e50;">Record New Payment</h2>
            
            <form method="post" action="payment.php" id="paymentForm">

                <!-- INVOICE SELECTION -->
                <div class="form-group">
                    <label for="invoice_id">Select Invoice *</label>
                    <select id="invoice_id" name="invoice_id" class="form-control" required>
                        <option value="">-- Choose an Invoice --</option>
                        <?php if (empty($invoices)): ?>
                            <option value="" disabled>No outstanding invoices found</option>
                        <?php else: ?>
                            <?php foreach ($invoices as $inv): ?>
                                <option 
                                    value="<?= h($inv['invoice_id']) ?>"
                                    data-outstanding="<?= h($inv['outstanding']) ?>"
                                    data-amount-due="<?= h($inv['amount_due']) ?>"
                                    data-amount-paid="<?= h($inv['amount_paid']) ?>"
                                    data-invoice-number="<?= h($inv['invoice_number']) ?>"
                                    data-client-name="<?= h($inv['client_name']) ?>"
                                    <?= (isset($_POST['invoice_id']) && $_POST['invoice_id'] == $inv['invoice_id']) ? 'selected' : '' ?>
                                >
                                    Invoice #<?= h($inv['invoice_number']) ?> - <?= h($inv['client_name']) ?> 
                                    (Due: Rs <?= number_format($inv['outstanding'], 2) ?>)
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                    
                    <!-- Invoice Summary -->
                    <div id="invoiceSummary" class="invoice-summary" style="display: none;">
                        <p><strong>Client:</strong> <span id="summaryClient"></span></p>
                        <p><strong>Invoice Total:</strong> Rs <span id="summaryTotal"></span></p>
                        <p><strong>Amount Paid:</strong> Rs <span id="summaryPaid"></span></p>
                        <p><strong>Outstanding Balance:</strong> Rs <span id="summaryOutstanding"></span></p>
                    </div>
                </div>

                <div class="form-row">
                    <!-- PAYMENT AMOUNT -->
                    <div class="form-col">
                        <div class="form-group">
                            <label for="amount">Payment Amount (Rs) *</label>
                            <input type="number" 
                                   step="0.01" 
                                   min="0.01" 
                                   id="amount" 
                                   name="amount" 
                                   class="form-control" 
                                   required 
                                   placeholder="0.00"
                                   value="<?= isset($_POST['amount']) ? h($_POST['amount']) : '' ?>">
                            <div id="amountError" class="balance-info"></div>
                        </div>
                    </div>

                    <!-- PAYMENT DATE -->
                    <div class="form-col">
                        <div class="form-group">
                            <label for="payment_date">Payment Date *</label>
                            <input type="date" 
                                   id="payment_date" 
                                   name="payment_date" 
                                   class="form-control" 
                                   required 
                                   value="<?= isset($_POST['payment_date']) ? h($_POST['payment_date']) : date('Y-m-d') ?>">
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <!-- PAYMENT METHOD -->
                    <div class="form-col">
                        <div class="form-group">
                            <label for="payment_method">Payment Method *</label>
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
                </div>

                <!-- NOTES -->
                <div class="form-group">
                    <label for="notes">Payment Notes (Optional)</label>
                    <textarea id="notes" 
                              name="notes" 
                              class="form-control" 
                              rows="3" 
                              placeholder="Enter payment reference, cheque number, transaction ID, or any other notes..."><?= isset($_POST['notes']) ? h($_POST['notes']) : '' ?></textarea>
                </div>

                <!-- SUBMIT BUTTON -->
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    💳 Record Payment
                </button>
            </form>
        </div>

    </main>
</div>

<script>
    // MOBILE MENU TOGGLE
    document.getElementById('mobileMenuToggle').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });

    // USER MENU DROPDOWN
    (function() {
        const avatar = document.getElementById('adminAvatar');
        const menu = document.getElementById('userMenuDropdown');
        
        avatar.addEventListener('click', function(e) {
            e.stopPropagation();
            menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!avatar.contains(e.target) && !menu.contains(e.target)) {
                menu.style.display = 'none';
            }
        });

        // Close menu on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                menu.style.display = 'none';
            }
        });
    })();

    // PAYMENT FORM VALIDATION
    document.addEventListener('DOMContentLoaded', function() {
        const invoiceSelect = document.getElementById('invoice_id');
        const amountInput = document.getElementById('amount');
        const invoiceSummary = document.getElementById('invoiceSummary');
        const amountError = document.getElementById('amountError');
        const submitBtn = document.getElementById('submitBtn');
        const paymentForm = document.getElementById('paymentForm');
        
        // Elements for invoice summary
        const summaryClient = document.getElementById('summaryClient');
        const summaryTotal = document.getElementById('summaryTotal');
        const summaryPaid = document.getElementById('summaryPaid');
        const summaryOutstanding = document.getElementById('summaryOutstanding');

        let maxPaymentAmount = 0;

        function updateInvoiceSummary() {
            const selectedOption = invoiceSelect.options[invoiceSelect.selectedIndex];
            
            if (selectedOption && selectedOption.value) {
                // Get data from selected option
                const clientName = selectedOption.getAttribute('data-client-name');
                const invoiceNumber = selectedOption.getAttribute('data-invoice-number');
                const amountDue = parseFloat(selectedOption.getAttribute('data-amount-due'));
                const amountPaid = parseFloat(selectedOption.getAttribute('data-amount-paid'));
                const outstanding = parseFloat(selectedOption.getAttribute('data-outstanding'));
                
                // Update summary display
                summaryClient.textContent = clientName + ' (Invoice #' + invoiceNumber + ')';
                summaryTotal.textContent = amountDue.toFixed(2);
                summaryPaid.textContent = amountPaid.toFixed(2);
                summaryOutstanding.textContent = outstanding.toFixed(2);
                
                // Show summary
                invoiceSummary.style.display = 'block';
                
                // Set max payment amount
                maxPaymentAmount = outstanding;
                
                // Auto-fill payment amount with outstanding balance
                amountInput.value = outstanding.toFixed(2);
                amountInput.setAttribute('max', maxPaymentAmount);
                
                // Clear any previous errors
                amountError.textContent = '';
                amountError.classList.remove('show');
            } else {
                // Hide summary if no invoice selected
                invoiceSummary.style.display = 'none';
                maxPaymentAmount = 0;
                amountInput.removeAttribute('max');
            }
        }

        function validateAmount() {
            const amount = parseFloat(amountInput.value);
            
            if (isNaN(amount) || amount <= 0) {
                amountError.textContent = 'Please enter a valid payment amount';
                amountError.classList.add('show');
                submitBtn.disabled = true;
                return false;
            }
            
            if (amount > maxPaymentAmount + 0.01) { // Allow small float variance
                amountError.textContent = 'Payment amount cannot exceed outstanding balance of Rs ' + maxPaymentAmount.toFixed(2);
                amountError.classList.add('show');
                submitBtn.disabled = true;
                return false;
            }
            
            // All good
            amountError.textContent = '';
            amountError.classList.remove('show');
            submitBtn.disabled = false;
            return true;
        }

        // Event Listeners
        invoiceSelect.addEventListener('change', function() {
            updateInvoiceSummary();
            validateAmount();
        });

        amountInput.addEventListener('input', validateAmount);
        amountInput.addEventListener('blur', validateAmount);

        // Form submission validation
        paymentForm.addEventListener('submit', function(e) {
            if (!validateAmount()) {
                e.preventDefault();
                return false;
            }
            
            // Additional check for invoice selection
            if (!invoiceSelect.value) {
                e.preventDefault();
                alert('Please select an invoice');
                return false;
            }
            
            // Show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Processing...';
        });

        // Auto-hide success/error messages
        setTimeout(function() {
            const successMsg = document.getElementById('successMessage');
            const errorMsg = document.getElementById('errorMessage');
            
            [successMsg, errorMsg].forEach(function(el) {
                if (el) {
                    el.style.transition = 'opacity 0.5s';
                    el.style.opacity = '0';
                    setTimeout(function() {
                        el.style.display = 'none';
                    }, 500);
                }
            });
        }, 5000);

        // Initialize if there's a selected invoice from POST
        if (invoiceSelect.value) {
            updateInvoiceSummary();
            validateAmount();
        }
    });

    // Close mobile menu when clicking on link
    document.querySelectorAll('.nav-item a').forEach(link => {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.remove('active');
            }
        });
    });
</script>

</body>
</html>