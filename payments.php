<?php
// Database configuration
$host = '127.0.0.1';
$dbname = 'travel_tour_db';
$username = 'root'; // Change as needed
$password = ''; // Change as needed

try {
    // Create connection
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get filter values from request
    $selectedMonth = isset($_GET['month']) ? $_GET['month'] : '';
    $selectedMethod = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';
    
    // Build SQL query with filters
    $sql = "
        SELECT 
            p.payment_id,
            p.invoice_id,
            i.invoice_number,
            c.name AS client_name,
            c.email AS client_email,
            c.phone AS client_phone,
            p.amount_paid,
            p.payment_method,
            p.payment_reference,
            p.notes,
            p.paid_at,
            b.total_price AS booking_total,
            i.amount_due,
            i.amount_paid AS invoice_total_paid,
            i.payment_status AS invoice_status,
            t.name AS tour_name
        FROM payments p
        JOIN invoices i ON p.invoice_id = i.invoice_id
        JOIN bookings b ON i.booking_id = b.booking_id
        JOIN clients c ON b.client_id = c.client_id
        JOIN tours t ON b.tour_id = t.tour_id
        WHERE 1=1
    ";
    
    $params = [];
    
    // Add month filter if selected
    if (!empty($selectedMonth)) {
        $sql .= " AND DATE_FORMAT(p.paid_at, '%Y-%m') = :month";
        $params[':month'] = $selectedMonth;
    }
    
    // Add payment method filter if selected
    if (!empty($selectedMethod)) {
        $sql .= " AND p.payment_method = :payment_method";
        $params[':payment_method'] = $selectedMethod;
    }
    
    $sql .= " ORDER BY p.paid_at DESC";
    
    $stmt = $conn->prepare($sql);
    
    // Bind parameters if they exist
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    
    $stmt->execute();
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate totals
    $totalAmountPaid = 0;
    $totalCash = 0;
    $totalCard = 0;
    $totalBankTransfer = 0;
    $totalMobile = 0;
    
    foreach ($payments as $payment) {
        $totalAmountPaid += $payment['amount_paid'];
        
        switch ($payment['payment_method']) {
            case 'cash':
                $totalCash += $payment['amount_paid'];
                break;
            case 'card':
                $totalCard += $payment['amount_paid'];
                break;
            case 'bank transfer':
                $totalBankTransfer += $payment['amount_paid'];
                break;
            case 'mobile payment':
                $totalMobile += $payment['amount_paid'];
                break;
        }
    }
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Records - Travel Tour DB</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            display: flex;
        }
        
        /* Sidebar Styles - Your Code */
       
        
        /* Filter Form Styles */
        .filter-box {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #3498db;
        }
        
        .filter-box h3 {
            margin-top: 0;
            color: #2c3e50;
        }
        
        .filter-box form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-box label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #495057;
        }
        
        .filter-box select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            background: white;
        }
        
        .filter-box button {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .filter-box button:hover {
            background: #2980b9;
        }
        
        .clear-filter {
            margin-left: 10px;
            padding: 10px 15px;
            background: #6c757d;
            color: white;
            border-radius: 4px;
            text-decoration: none;
            display: inline-block;
        }
        
        .clear-filter:hover {
            background: #5a6268;
        }
        
        .active-filters {
            margin-top: 15px;
            padding: 10px;
            background: #e7f5ff;
            border-radius: 4px;
            font-size: 0.9rem;
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .summary-box {
            background-color: #f8f9fa;
            border-left: 5px solid #3498db;
            padding: 20px;
            margin: 20px;
            border-radius: 8px;
        }
        
        .summary-box h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }
        
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .stat-item {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .stat-item.payment-methods {
            text-align: left;
        }
        
        .payment-method-breakdown {
            margin-top: 10px;
        }
        
        .payment-method-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .payment-method-item:last-child {
            border-bottom: none;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .table-container {
            padding: 20px;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        thead {
            background-color: #f1f3f9;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        .client-info {
            display: flex;
            flex-direction: column;
        }
        
        .client-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .client-email {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .client-phone {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .tour-name {
            font-size: 0.9rem;
            color: #495057;
            background: #f0f7ff;
            padding: 3px 8px;
            border-radius: 4px;
            margin-top: 5px;
            display: inline-block;
        }
        
        .amount {
            font-weight: 600;
            color: #28a745;
        }
        
        .payment-method {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            text-transform: capitalize;
        }
        
        .cash { background-color: #e7f5ff; color: #0066cc; }
        .card { background-color: #fff3cd; color: #856404; }
        .bank-transfer { background-color: #d4edda; color: #155724; }
        .mobile-payment { background-color: #f8d7da; color: #721c24; }
        
        .invoice-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .paid { background-color: #d4edda; color: #155724; }
        .unpaid { background-color: #f8d7da; color: #721c24; }
        .partially-paid { background-color: #fff3cd; color: #856404; }
        
        .payment-date {
            white-space: nowrap;
        }
        
        .footer {
            text-align: center;
            padding: 20px;
            color: #6c757d;
            font-size: 0.9rem;
            border-top: 1px solid #eee;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
            }
            
            .header h1 {
                font-size: 1.8rem;
            }
            
            .table-container {
                padding: 10px;
            }
            
            th, td {
                padding: 10px;
                font-size: 0.85rem;
            }
            
            .stat-item {
                min-width: 150px;
            }
            
            .filter-box form {
                flex-direction: column;
            }
            
            .filter-box button, .clear-filter {
                width: 100%;
                margin: 5px 0;
            }
        }
        
        @media (max-width: 576px) {
            .sidebar {
                width: 60px;
            }
            
            .logo {
                font-size: 1.2rem;
                padding: 15px 5px;
            }
            
            .logo:after {
                content: "Acc";
            }
            
            .nav-item a span {
                display: none;
            }
            
            .nav-item a {
                padding: 15px;
                text-align: center;
            }
            
            .main-content {
                margin-left: 60px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar - Your exact code -->
    <?php include 'sidebaraccountant.php'; ?>
    <aside class="sidebar">
    <div class="logo">Accountant</div>

    <nav class="nav-menu">
        <div class="nav-item ">
            <a href="dashboard_accountant.php">Dashboard</a>
        </div>

        <div class="nav-item">
            <a href="invoice.php">Invoices</a>
        </div>

        <div class="nav-item">
            <a href="expenses.php">Expenses</a>
        </div>

        <div class="nav-item active">
            <a href="payments.php">Payments</a>
        </div>

        <div class="nav-item">
            <a href="payroll.php">Payroll</a>
        </div>

        <div class="nav-item">
            <a href="financial_overview.php">Financial Reports</a>
        </div>
    </nav>
</aside>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>Payment Records</h1>
                <p>Travel Tour Database - All Client Payments</p>
            </div>
            
            <div class="summary-box">
                <h3>Payment Summary</h3>
                <div class="summary-stats">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo count($payments); ?></div>
                        <div class="stat-label">Total Payments</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">Rs <?php echo number_format($totalAmountPaid, 2); ?></div>
                        <div class="stat-label">Total Amount Paid</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo count(array_unique(array_column($payments, 'client_name'))); ?></div>
                        <div class="stat-label">Unique Clients</div>
                    </div>
                    <div class="stat-item payment-methods">
                        <div style="font-weight: bold; margin-bottom: 10px; color: #2c3e50;">Payment Methods</div>
                        <div class="payment-method-breakdown">
                            <div class="payment-method-item">
                                <span>Cash:</span>
                                <span style="font-weight: bold; color: #0066cc;">Rs <?php echo number_format($totalCash, 2); ?></span>
                            </div>
                            <div class="payment-method-item">
                                <span>Card:</span>
                                <span style="font-weight: bold; color: #856404;">Rs <?php echo number_format($totalCard, 2); ?></span>
                            </div>
                            <div class="payment-method-item">
                                <span>Bank Transfer:</span>
                                <span style="font-weight: bold; color: #155724;">Rs <?php echo number_format($totalBankTransfer, 2); ?></span>
                            </div>
                            <div class="payment-method-item">
                                <span>Mobile Payment:</span>
                                <span style="font-weight: bold; color: #721c24;">Rs <?php echo number_format($totalMobile, 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-container">
                <!-- Filter Form -->
                <div class="filter-box">
                    <h3>Filter Payments</h3>
                    <form method="GET" action="">
                        <div style="flex: 1; min-width: 200px;">
                            <label>Filter by Month</label>
                            <select name="month">
                                <option value="">All Months</option>
                                <?php
                                // Generate month options for the last 12 months
                                for ($i = 0; $i < 12; $i++) {
                                    $monthValue = date('Y-m', strtotime("-$i months"));
                                    $monthLabel = date('F Y', strtotime("-$i months"));
                                    $selected = ($monthValue == $selectedMonth) ? 'selected' : '';
                                    echo "<option value=\"$monthValue\" $selected>$monthLabel</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div style="flex: 1; min-width: 200px;">
                            <label>Filter by Payment Method</label>
                            <select name="payment_method">
                                <option value="">All Methods</option>
                                <option value="cash" <?php echo ($selectedMethod == 'cash') ? 'selected' : ''; ?>>Cash</option>
                                <option value="card" <?php echo ($selectedMethod == 'card') ? 'selected' : ''; ?>>Card</option>
                                <option value="bank transfer" <?php echo ($selectedMethod == 'bank transfer') ? 'selected' : ''; ?>>Bank Transfer</option>
                                <option value="mobile payment" <?php echo ($selectedMethod == 'mobile payment') ? 'selected' : ''; ?>>Mobile Payment</option>
                            </select>
                        </div>
                        
                        <div style="flex-shrink: 0;">
                            <button type="submit">
                                Apply Filters
                            </button>
                            <?php if (!empty($selectedMonth) || !empty($selectedMethod)): ?>
                                <a href="payments.php" class="clear-filter">
                                    Clear Filters
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                    
                    <?php if (!empty($selectedMonth) || !empty($selectedMethod)): ?>
                        <div class="active-filters">
                            <strong>Active Filters:</strong>
                            <?php
                            $activeFilters = [];
                            if (!empty($selectedMonth)) {
                                $activeFilters[] = "Month: " . date('F Y', strtotime($selectedMonth . '-01'));
                            }
                            if (!empty($selectedMethod)) {
                                $activeFilters[] = "Payment Method: " . ucfirst($selectedMethod);
                            }
                            echo implode(' | ', $activeFilters);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <h2>All Payment Transactions</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Client Information</th>
                            <th>Tour / Invoice Details</th>
                            <th>Payment Amount</th>
                            <th>Payment Method</th>
                            <th>Payment Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($payments) > 0): ?>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><strong>#<?php echo htmlspecialchars($payment['payment_id']); ?></strong></td>
                                    <td>
                                        <div class="client-info">
                                            <div class="client-name"><?php echo htmlspecialchars($payment['client_name']); ?></div>
                                            <div class="client-email"><?php echo htmlspecialchars($payment['client_email']); ?></div>
                                            <div class="client-phone"><?php echo htmlspecialchars($payment['client_phone']); ?></div>
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <strong>Invoice #<?php echo htmlspecialchars($payment['invoice_number']); ?></strong><br>
                                            <small>Due: Rs <?php echo number_format($payment['amount_due'], 2); ?></small><br>
                                            <div class="tour-name"><?php echo htmlspecialchars($payment['tour_name']); ?></div>
                                        </div>
                                    </td>
                                    <td class="amount">Rs <?php echo number_format($payment['amount_paid'], 2); ?></td>
                                    <td>
                                        <span class="payment-method <?php echo htmlspecialchars(str_replace(' ', '-', $payment['payment_method'])); ?>">
                                            <?php echo htmlspecialchars($payment['payment_method']); ?>
                                        </span>
                                        <?php if ($payment['payment_reference']): ?>
                                            <br><small>Ref: <?php echo htmlspecialchars($payment['payment_reference']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="payment-date"><?php echo date('M d, Y H:i', strtotime($payment['paid_at'])); ?></td>
                                    <td>
                                        <span class="invoice-status <?php echo str_replace(' ', '-', strtolower($payment['invoice_status'])); ?>">
                                            <?php echo htmlspecialchars($payment['invoice_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 40px;">
                                    <h3>No payment records found</h3>
                                    <p>No payments have been recorded yet.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="footer">
                <p>Generated on <?php echo date('F d, Y H:i:s'); ?> | Travel Tour Management System</p>
            </div>
        </div>
    </div>
</body>
</html>