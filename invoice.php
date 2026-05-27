<?php
session_start();

// DB Connection
include_once __DIR__ . '/includes/dbconnect.php';
include_once __DIR__ . '/includes/settings_helper.php';
$conn = $mysqli;

if (!$conn) {
    die("Database connection error");
}

// Initialize settings
initializeDefaultSettings($conn);

// Get settings
$tax_settings = getTaxSettings($conn);
$payment_settings = getPaymentSettings($conn);

// Pagination setup
$records_per_page = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $records_per_page;

// Filter and search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build WHERE clause
$where_conditions = [];
$where_clause = '';

if (!empty($search)) {
    $search_safe = $conn->real_escape_string($search);
    $where_conditions[] = "(c.name LIKE '%$search_safe%' OR t.name LIKE '%$search_safe%' OR i.invoice_id LIKE '%$search_safe%')";
}

if (!empty($status_filter)) {
    $status_safe = $conn->real_escape_string($status_filter);
    $where_conditions[] = "i.payment_status = '$status_safe'";
}

if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get total number of invoices with filters
$total_query = $conn->query("
    SELECT COUNT(*) as total 
    FROM invoices i
    LEFT JOIN bookings b ON i.booking_id = b.booking_id
    LEFT JOIN clients c ON b.client_id = c.client_id
    LEFT JOIN tours t ON b.tour_id = t.tour_id
    $where_clause
");
$total_row = $total_query->fetch_assoc();
$total_records = $total_row['total'];
$total_pages = ceil($total_records / $records_per_page);

// Fetch invoices with pagination and filters
$invoices = [];
$invoices_query = $conn->query("
    SELECT i.*, b.client_id, b.tour_id, c.name as client_name, t.name as tour_name
    FROM invoices i
    LEFT JOIN bookings b ON i.booking_id = b.booking_id
    LEFT JOIN clients c ON b.client_id = c.client_id
    LEFT JOIN tours t ON b.tour_id = t.tour_id
    $where_clause
    ORDER BY i.created_at DESC
    LIMIT $records_per_page OFFSET $offset
");

while ($inv = $invoices_query->fetch_assoc()) {
    $invoices[] = $inv;
}

// Initialize booking and related data
$booking = null;
$client = null;
$tour = null;
$booking_id = null;

// Check if form was submitted for booking details
if (isset($_GET['booking_id']) && !isset($_GET['page'])) {
    $booking_id = intval($_GET['booking_id']);
    
    // Fetch booking details
    $booking = $conn->query("
        SELECT * FROM bookings WHERE booking_id = $booking_id
    ")->fetch_assoc();

    if ($booking) {
        $client_id = $booking['client_id'];
        $tour_id = $booking['tour_id'];

        // Fetch client details
        $client = $conn->query("
            SELECT * FROM clients WHERE client_id = $client_id
        ")->fetch_assoc();

        // Fetch tour details
        $tour = $conn->query("
            SELECT * FROM tours WHERE tour_id = $tour_id
        ")->fetch_assoc();
    }
}

// Calculate tax based on settings
$subtotal = $booking['total_price'] ?? 0;
$tax_amount = $tax_settings['enabled'] ? calculateTax($conn, $subtotal) : 0;
$grand_total = $subtotal + $tax_amount;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Invoices</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f7fa;
    color: #333;
}

.container {
    display: flex;
    min-height: 100vh;
}

/* Sidebar */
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

.sidebar a {
    display:block;
    padding:12px 20px;
    text-decoration:none;
    color:#ddd;
    transition:.3s;
}
.sidebar a:hover, .sidebar a.active {
    background:#495057;
    color:white;
}

.logo {
    padding: 0 20px 30px;
    font-size: 22px;
    font-weight: bold;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}

.nav-menu {
    margin-top: 30px;
}

.nav-item {
    padding: 15px 25px;
    transition: 0.3s;
    border-left: 3px solid transparent;
}

.nav-item:hover,
.nav-item.active {
    background: rgba(255,255,255,0.1);
    border-left-color: #3498db;
}

.nav-item a {
    text-decoration: none;
    color: white;
    display: block;
}

/* Main Content */
.main-content {
    margin-left: 260px;
    flex: 1;
    padding: 30px;
}

.header {
    background: white;
    padding: 20px 30px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    color: #2c3e50;
    font-size: 26px;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #3498db;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.card-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 15px;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.form-group input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.form-group button {
    background: #3498db;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    transition: 0.3s;
}

.form-group button:hover {
    background: #2980b9;
}

.table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.table th, .table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.table th {
    background: #f8f9fa;
    font-size: 13px;
    text-transform: uppercase;
    color: #666;
    font-weight: bold;
}

.table tr:hover {
    background: #f8f9fa;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: bold;
}

.status-badge.paid { background: #d4edda; color: #155724; }
.status-badge.unpaid { background: #f8d7da; color: #721c24; }
.status-badge.partiallypaid { background: #fff3cd; color: #856404; }

.pagination {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
}

.pagination a, .pagination span {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    text-decoration: none;
    color: #333;
    transition: 0.3s;
}

.pagination a:hover {
    background: #3498db;
    color: white;
    border-color: #3498db;
}

.pagination span.current {
    background: #3498db;
    color: white;
    border-color: #3498db;
}

.pagination span.disabled {
    color: #999;
    cursor: not-allowed;
}

.filter-form {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    align-items: flex-end;
}

.filter-group {
    flex: 1;
}

.filter-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    font-size: 14px;
    color: #666;
}

.filter-group input,
.filter-group select {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.filter-group button {
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    transition: 0.3s;
}

.filter-group button[type="submit"] {
    background: #3498db;
    color: white;
}

.filter-group button[type="submit"]:hover {
    background: #2980b9;
}

.filter-group button[type="button"] {
    background: #95a5a6;
    color: white;
}

.filter-group button[type="button"]:hover {
    background: #7f8c8d;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 3% auto;
    padding: 0;
    border-radius: 10px;
    width: 90%;
    max-width: 900px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: 20px 30px;
    background: #3498db;
    color: white;
    border-radius: 10px 10px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    font-size: 22px;
}

.close-btn {
    color: white;
    font-size: 32px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
    line-height: 1;
}

.close-btn:hover {
    color: #ddd;
}

.modal-body {
    padding: 30px;
}

.clickable-row {
    cursor: pointer;
    transition: 0.2s;
}

.clickable-row:hover {
    background: #e8f4f8 !important;
}

.status-pay {
    background-color: #f7c948;   /* nice yellow similar to warning badges */
    color: #000;                 /* black text for readability */
    border-radius: 4px;          /* same as Paid badge */
    padding: 3px 8px;            /* same padding */
    font-size: 0.85rem;
    text-decoration: none;       /* remove underline */
    display: inline-block;
}
.status-pay:hover {
    background-color: #f0b42b;   /* darker yellow on hover */
}

</style>
</head>

<body>
<div class="container">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">Accountant</div>

        <nav class="nav-menu">
            <div class="nav-item"><a href="dashboard_accountant.php">Dashboard</a></div>

            <div class="nav-item active"><a href="invoice.php">Invoices</a></div>

            <div class="nav-item"><a href="expenses.php">Expenses</a></div>
            <div class="nav-item"><a href="payments.php">Payments</a></div>

            <div class="nav-item"><a href="payroll.php">Payroll</a></div>

            <div class="nav-item"><a href="financial_overview.php">Financial Reports</a></div>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <header class="header">
            <h1>Invoices</h1>
            <div class="user-avatar">AC</div>
        </header>

        <!-- All Invoices Table -->
        <div class="card" style="margin-bottom: 30px;">
            <div class="card-title">All Invoices</div>
            
            <!-- Filter and Search Form -->
            <form method="GET" action="invoice.php" class="filter-form">
                <div class="filter-group">
                    <label for="search">Search by Name or Invoice ID:</label>
                    <input type="text" id="search" name="search" placeholder="Enter client name, tour name, or invoice ID" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="filter-group" style="flex: 0.5;">
                    <label for="status">Filter by Status:</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
                        <option value="unpaid" <?= $status_filter === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                        <option value="partially paid" <?= $status_filter === 'partially paid' ? 'selected' : '' ?>>Partially Paid</option>
                    </select>
                </div>
                <div class="filter-group" style="flex: 0.3;">
                    <button type="submit">Search</button>
                </div>
                <div class="filter-group" style="flex: 0.3;">
                    <button type="button" onclick="window.location.href='invoice.php'">Clear</button>
                </div>
            </form>

            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice ID</th>
                        <th>Booking ID</th>
                        <th>Client Name</th>
                        <th>Tour Name</th>
                        <th>Amount Paid</th>
                        <th>Amount Due</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="8" style="text-align: center; padding: 20px; color: #999;">No invoices found.</td></tr>
                <?php else: foreach ($invoices as $inv): 
                    // Calculate tax for this invoice
                    $inv_subtotal = $inv['amount_paid'] + $inv['amount_due'];
                    $inv_tax = $inv_subtotal * 0.15;
                    $inv_grand_total = $inv_subtotal + $inv_tax;
                    
                    // Prepare data attributes for modal
                    $modal_data = [
                        'invoice_id' => $inv['invoice_id'],
                        'booking_id' => $inv['booking_id'],
                        'client_name' => htmlspecialchars($inv['client_name'] ?? 'N/A'),
                        'tour_name' => htmlspecialchars($inv['tour_name'] ?? 'N/A'),
                        'amount_paid' => number_format($inv['amount_paid'], 2),
                        'amount_due' => number_format($inv['amount_due'], 2),
                        'subtotal' => number_format($inv_subtotal, 2),
                        'tax' => number_format($inv_tax, 2),
                        'grand_total' => number_format($inv_grand_total, 2),
                        'status' => ucfirst($inv['payment_status']),
                        'date' => date("M d, Y", strtotime($inv['created_at'])),
                        'currency' => $payment_settings['currency'],
                        'tax_rate' => $tax_settings['rate']
                    ];
                ?>
                    <tr class="clickable-row" onclick='openInvoiceModal(<?= json_encode($modal_data) ?>)'>
                        <td><?= $inv['invoice_id'] ?></td>
                        <td><?= $inv['booking_id'] ?></td>
                        <td><?= htmlspecialchars($inv['client_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($inv['tour_name'] ?? 'N/A') ?></td>
                        <td><?= $payment_settings['currency'] ?> <?= number_format($inv['amount_paid'], 2) ?></td>
                        <td><?= $payment_settings['currency'] ?> <?= number_format($inv['amount_due'], 2) ?></td>
                        <td>
                            <?php if (strtolower($inv['payment_status']) !== 'paid'): ?>
                                <a href="payment_record.php?invoice_id=<?= $inv['invoice_id'] ?>
                                    &client_name=<?= urlencode($inv['client_name']) ?>
                                    &tour_name=<?= urlencode($inv['tour_name']) ?>
                                    &amount=<?= $inv['amount_due'] ?>"
                                class="status-badge status-pay">
                                    Pay
                                </a>

                            <?php else: ?>
                                <span class="status-badge paid">Paid</span>
                            <?php endif; ?>
                        </td>

                        <td><?= date("M d, Y", strtotime($inv['created_at'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1): 
                // Build query string for pagination links
                $query_params = [];
                if (!empty($search)) $query_params[] = 'search=' . urlencode($search);
                if (!empty($status_filter)) $query_params[] = 'status=' . urlencode($status_filter);
                $query_string = !empty($query_params) ? '&' . implode('&', $query_params) : '';
            ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?><?= $query_string ?>">← Previous</a>
                <?php else: ?>
                    <span class="disabled">← Previous</span>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?><?= $query_string ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?><?= $query_string ?>">Next →</a>
                <?php else: ?>
                    <span class="disabled">Next →</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($booking): ?>
        <div class="card" style="margin-top: 30px;">
            <div class="card-title">Booking Details</div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <!-- Booking Info -->
                <div>
                    <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 16px;">Booking Information</h3>
                    <table style="width: 100%; font-size: 14px;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Booking ID:</td>
                            <td style="padding: 8px 0;"><?= $booking['booking_id'] ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Status:</td>
                            <td style="padding: 8px 0;"><span style="background: #d4edda; color: #155724; padding: 4px 8px; border-radius: 3px; font-weight: bold;"><?= ucfirst($booking['status']) ?></span></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Participants:</td>
                            <td style="padding: 8px 0;"><?= $booking['participants'] ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Client Info -->
                <div>
                    <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 16px;">Client Information</h3>
                    <table style="width: 100%; font-size: 14px;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Name:</td>
                            <td style="padding: 8px 0;"><?= htmlspecialchars($client['name'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Email:</td>
                            <td style="padding: 8px 0;"><?= htmlspecialchars($client['email'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Phone:</td>
                            <td style="padding: 8px 0;"><?= htmlspecialchars($client['phone'] ?? 'N/A') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Address:</td>
                            <td style="padding: 8px 0;"><?= htmlspecialchars($client['address'] ?? 'N/A') ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Tour Info -->
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 16px;">Tour Information</h3>
                <table style="width: 100%; font-size: 14px;">
                    <tr>
                        <td style="padding: 8px 0; font-weight: bold; color: #666; width: 150px;">Tour Name:</td>
                        <td style="padding: 8px 0;"><?= htmlspecialchars($tour['name'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-weight: bold; color: #666;">Destination:</td>
                        <td style="padding: 8px 0;"><?= htmlspecialchars($tour['destination'] ?? '') ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-weight: bold; color: #666;">Duration:</td>
                        <td style="padding: 8px 0;"><?= $tour['duration'] ?? 0 ?> Days</td>
                    </tr>
                    <tr>
                        <td style="padding: 8px 0; font-weight: bold; color: #666;">Price per Person:</td>
                        <td style="padding: 8px 0;"><?= $payment_settings['currency'] ?> <?= number_format($subtotal / $booking['participants'], 2) ?></td>
                    </tr>
                </table>
            </div>

            <!-- Pricing Summary -->
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 16px;">Pricing Summary</h3>
                <div style="display: flex; justify-content: flex-end;">
                    <div style="width: 300px;">
                        <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
                            <span style="color: #666;">Subtotal:</span>
                            <span style="font-weight: bold;"><?= $payment_settings['currency'] ?> <?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #eee;">
                            <span style="color: #666;">Tax (<?= $tax_settings['rate'] ?>%):</span>
                            <span style="font-weight: bold;"><?= $payment_settings['currency'] ?> <?= number_format($tax_amount, 2) ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 2px solid #3498db; font-size: 16px;">
                            <span style="color: #2c3e50; font-weight: bold;">Grand Total:</span>
                            <span style="color: #3498db; font-weight: bold;"><?= $payment_settings['currency'] ?> <?= number_format($grand_total, 2) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Button -->
            <div style="margin-top: 20px; text-align: right;">
                <a href="generate_invoice.php?booking_id=<?= $booking_id ?>" style="background: #27ae60; color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; font-weight: bold; display: inline-block; transition: 0.3s;">
                    Generate Invoice PDF
                </a>
            </div>
        </div>
        <?php endif; ?>

    </main>

</div>

<!-- Invoice Details Modal -->
<div id="invoiceModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Invoice Details</h2>
            <span class="close-btn" onclick="closeInvoiceModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
                <div>
                    <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 16px; border-bottom: 2px solid #3498db; padding-bottom: 10px;">Invoice Information</h3>
                    <table style="width: 100%; font-size: 14px;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666; width: 140px;">Invoice ID:</td>
                            <td style="padding: 8px 0;" id="modal-invoice-id"></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Booking ID:</td>
                            <td style="padding: 8px 0;" id="modal-booking-id"></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Invoice Date:</td>
                            <td style="padding: 8px 0;" id="modal-date"></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Status:</td>
                            <td style="padding: 8px 0;" id="modal-status"></td>
                        </tr>
                    </table>
                </div>
                <div>
                    <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 16px; border-bottom: 2px solid #3498db; padding-bottom: 10px;">Client & Tour</h3>
                    <table style="width: 100%; font-size: 14px;">
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666; width: 140px;">Client Name:</td>
                            <td style="padding: 8px 0;" id="modal-client-name"></td>
                        </tr>
                        <tr>
                            <td style="padding: 8px 0; font-weight: bold; color: #666;">Tour Name:</td>
                            <td style="padding: 8px 0;" id="modal-tour-name"></td>
                        </tr>
                    </table>
                </div>
            </div>

            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border-left: 4px solid #3498db;">
                <h3 style="color: #2c3e50; margin-bottom: 20px; font-size: 16px;">Payment Details</h3>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #dee2e6;">
                    <span style="color: #666; font-size: 14px;">Subtotal:</span>
                    <span style="font-weight: bold; font-size: 14px;"><span id="modal-subtotal"></span></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #dee2e6;">
                    <span style="color: #666; font-size: 14px;" id="modal-tax-label">Tax:</span>
                    <span style="font-weight: bold; font-size: 14px;"><span id="modal-tax"></span></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 2px solid #3498db;">
                    <span style="color: #2c3e50; font-weight: bold; font-size: 15px;">Grand Total:</span>
                    <span style="color: #3498db; font-weight: bold; font-size: 16px;"><span id="modal-grand-total"></span></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #dee2e6; margin-top: 15px;">
                    <span style="color: #27ae60; font-weight: bold; font-size: 14px;">Amount Paid:</span>
                    <span style="color: #27ae60; font-weight: bold; font-size: 14px;"><span id="modal-amount-paid"></span></span>
                </div>
                <div style="display: flex; justify-content: space-between; padding: 10px 0;">
                    <span style="color: #e74c3c; font-weight: bold; font-size: 14px;">Amount Due:</span>
                    <span style="color: #e74c3c; font-weight: bold; font-size: 14px;"><span id="modal-amount-due"></span></span>
                </div>
            </div>

            <div style="margin-top: 20px; text-align: right;">
                <button onclick="generatePDF()" style="background: #27ae60; color: white; padding: 12px 30px; border: none; border-radius: 5px; font-weight: bold; cursor: pointer; font-size: 14px; transition: 0.3s;">
                    Generate Invoice PDF
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentBookingId = null;

function openInvoiceModal(data) {
    document.getElementById('modal-invoice-id').textContent = data.invoice_id;
    document.getElementById('modal-booking-id').textContent = data.booking_id;
    document.getElementById('modal-client-name').textContent = data.client_name;
    document.getElementById('modal-tour-name').textContent = data.tour_name;
    document.getElementById('modal-amount-paid').textContent = data.currency + ' ' + data.amount_paid;
    document.getElementById('modal-amount-due').textContent = data.currency + ' ' + data.amount_due;
    document.getElementById('modal-subtotal').textContent = data.currency + ' ' + data.subtotal;
    document.getElementById('modal-tax').textContent = data.currency + ' ' + data.tax;
    document.getElementById('modal-grand-total').textContent = data.currency + ' ' + data.grand_total;
    document.getElementById('modal-date').textContent = data.date;
    document.getElementById('modal-tax-label').textContent = 'Tax (' + data.tax_rate + '%):';
    
    // Set status with badge
    const statusHtml = '<span class="status-badge ' + data.status.toLowerCase().replace(' ', '') + '">' + data.status + '</span>';
    document.getElementById('modal-status').innerHTML = statusHtml;
    
    currentBookingId = data.booking_id;
    document.getElementById('invoiceModal').style.display = 'block';
}

function closeInvoiceModal() {
    document.getElementById('invoiceModal').style.display = 'none';
}

function generatePDF() {
    if (currentBookingId) {
        window.location.href = 'generate_invoice.php?booking_id=' + currentBookingId;
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('invoiceModal');
    if (event.target == modal) {
        closeInvoiceModal();
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeInvoiceModal();
    }
});
</script>

</body>
</html>