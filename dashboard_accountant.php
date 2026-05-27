<?php
session_start();

// DB Connection
include_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

if (!$conn) {
    die("Database connection error");
}

// --- Stats ---
$stats = [
    'monthly_revenue' => 0,
    'pending_payments' => 0,
    'completed_payments' => 0,
    'cancelled_bookings' => 0
];

$month = date('n');
$year = date('Y');

// Monthly Revenue = actual money received
$q = $conn->query("
    SELECT SUM(amount_paid) AS total 
    FROM invoices 
    WHERE MONTH(created_at) = $month 
      AND YEAR(created_at) = $year
");
$row = $q->fetch_assoc();
$stats['monthly_revenue'] = $row['total'] ?? 0;

// Pending Payments = unpaid + partially paid invoices
$q = $conn->query("
    SELECT COUNT(*) AS cnt 
    FROM invoices 
    WHERE payment_status IN ('unpaid','partially paid')
");
$row = $q->fetch_assoc();
$stats['pending_payments'] = $row['cnt'] ?? 0;

// Completed Payments = fully paid invoices
$q = $conn->query("
    SELECT COUNT(*) AS cnt 
    FROM invoices 
    WHERE payment_status='paid'
");
$row = $q->fetch_assoc();
$stats['completed_payments'] = $row['cnt'] ?? 0;

// Cancelled Bookings
$q = $conn->query("
    SELECT COUNT(*) AS cnt 
    FROM bookings 
    WHERE status='cancelled'
");
$row = $q->fetch_assoc();
$stats['cancelled_bookings'] = $row['cnt'] ?? 0;

// Recent Transactions = invoices
$recent = [];
$q = $conn->query("
    SELECT invoice_id, booking_id, amount_paid, amount_due, payment_status, created_at 
    FROM invoices 
    ORDER BY created_at DESC 
    LIMIT 10
");

while ($r = $q->fetch_assoc()) {
    $recent[] = $r;
}

// Revenue Reports (last 6 months)
$report = [];
$q = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') AS month, SUM(amount_paid) AS total 
    FROM invoices 
    WHERE payment_status='paid'
    GROUP BY YEAR(created_at), MONTH(created_at)
    ORDER BY created_at DESC 
    LIMIT 6
");

while ($r = $q->fetch_assoc()) {
    $report[] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Accountant Dashboard</title>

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

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px,1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.stat-title { font-size: 14px; color: #666; }
.stat-value { font-size: 28px; font-weight: bold; margin-top: 5px; }

/* Table */
.table {
    width: 100%;
    border-collapse: collapse;
}

.table th, .table td {
    padding: 12px;
    border-bottom: 1px solid #eee;
}

.table th {
    background: #fafafa;
    font-size: 13px;
    text-transform: uppercase;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 5px;
    font-size: 12px;
    font-weight: bold;
}

.status-badge.paid { background: #d4edda; color: #155724; }
.status-badge.unpaid { background: #f8d7da; color: #721c24; }
.status-badge.partially { background: #fff3cd; color: #856404; }

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.card-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 15px;
}
</style>
</head>

<body>
<div class="container">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">Accountant</div>

        <nav class="nav-menu">
            <div class="nav-item active"><a href="dashboard_accountant.php">Dashboard</a></div>

            <div class="nav-item"><a href="invoice.php">Invoices</a></div>

            <div class="nav-item"><a href="expenses.php">Expenses</a></div>
            <div class="nav-item"><a href="payments.php">Payments</a></div>

            <div class="nav-item"><a href="payroll.php">Payroll</a></div>

            <div class="nav-item"><a href="financial_overview.php">Financial Reports</a></div>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <header class="header">
            <h1>Dashboard</h1>
            <div class="user-avatar">AC</div>
            <div class="user-menu-dropdown" id="userMenuDropdown">
                        
                        <a href="logout.php" role="menuitem">Log Out</a>
                    
                    </div>
        </header>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-title">Monthly Revenue</div>
                <div class="stat-value">Rs <?= number_format($stats['monthly_revenue']); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-title">Pending Payments</div>
                <div class="stat-value"><?= $stats['pending_payments']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-title">Completed Payments</div>
                <div class="stat-value"><?= $stats['completed_payments']; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-title">Cancelled Bookings</div>
                <div class="stat-value"><?= $stats['cancelled_bookings']; ?></div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="card">
            <div class="card-title">Recent Transactions</div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice ID</th>
                        <th>Booking</th>
                        <th>Amount Paid</th>
                        <th>Amount Due</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recent)): ?>
                    <tr><td colspan="6">No transactions found.</td></tr>
                <?php else: foreach ($recent as $r): ?>
                    <tr>
                        <td><?= $r['invoice_id']; ?></td>
                        <td><?= $r['booking_id']; ?></td>
                        <td>Rs <?= number_format($r['amount_paid']); ?></td>
                        <td>Rs <?= number_format($r['amount_due']); ?></td>
                        <td>
                            <span class="status-badge <?= str_replace(' ', '', strtolower($r['payment_status'])); ?>">
                                <?= ucfirst($r['payment_status']); ?>
                            </span>
                        </td>
                        <td><?= date("M d, Y", strtotime($r['created_at'])); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Revenue Reports -->
        <div class="card">
            <div class="card-title">Revenue Reports (Last 6 Months)</div>
            <table class="table">
                <thead><tr><th>Month</th><th>Revenue</th></tr></thead>
                <tbody>
                    <?php foreach ($report as $r): ?>
                    <tr>
                        <td><?= $r['month']; ?></td>
                        <td>Rs <?= number_format($r['total']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    </main>

</div>
</body>
</html>
