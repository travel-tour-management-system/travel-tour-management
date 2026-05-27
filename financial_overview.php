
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

// Extended financial snapshot
$totals = [
    'total_revenue' => 0,
    'total_expenses' => 0,
    'total_payroll' => 0,
    'net_profit' => 0,
    'profit_margin' => 0,
    'outstanding_due' => 0,
    'receivable_count' => 0
];
$expense_breakdown = [];
$expense_trend = [];
$outstanding_list = [];
$combined_trend = [];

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

// Totals: revenue, expenses, payroll and outstanding receivables (used in snapshot)
$q = $conn->query("SELECT SUM(amount_paid) AS total FROM invoices WHERE payment_status='paid'");
$row = $q->fetch_assoc(); $totals['total_revenue'] = $row['total'] ?? 0;
$q = $conn->query("SELECT SUM(amount) AS total FROM expenses"); $row = $q->fetch_assoc(); $totals['total_expenses'] = $row['total'] ?? 0;
$q = $conn->query("SELECT SUM(salary) AS total FROM payroll"); $row = $q->fetch_assoc(); $totals['total_payroll'] = $row['total'] ?? 0;
$q = $conn->query("SELECT SUM(amount_due - amount_paid) AS total_due, COUNT(*) AS cnt FROM invoices WHERE payment_status IN ('unpaid','partially paid')");
$row = $q->fetch_assoc(); $totals['outstanding_due'] = $row['total_due'] ?? 0; $totals['receivable_count'] = $row['cnt'] ?? 0;

// Net profit & margin
$totals['net_profit'] = $totals['total_revenue'] - $totals['total_expenses'] - $totals['total_payroll'];
if ($totals['total_revenue'] > 0) {
    $totals['profit_margin'] = ($totals['net_profit'] / $totals['total_revenue']) * 100;
}

// Expense breakdown by category
$q = $conn->query("
    SELECT category AS category, SUM(amount) AS total 
    FROM expenses 
    GROUP BY category 
    ORDER BY total DESC
");
while ($r = $q->fetch_assoc()) {
    $expense_breakdown[] = $r;
}

// Expense trend (last 6 months)
$q = $conn->query("
    SELECT 
        YEAR(expense_date) AS yr,
        MONTH(expense_date) AS mo,
        DATE_FORMAT(expense_date, '%b %Y') AS label,
        SUM(amount) AS total
    FROM expenses
    GROUP BY yr, mo
    ORDER BY yr DESC, mo DESC
    LIMIT 6
");
while ($r = $q->fetch_assoc()) {
    $expense_trend[] = $r;
}

// Outstanding invoices list (top 5) with client name
$q = $conn->query("SELECT i.invoice_id, i.invoice_number, i.booking_id, b.client_id, c.name AS client_name, 
           i.amount_due, i.amount_paid, (i.amount_due - i.amount_paid) AS outstanding, i.payment_status, i.created_at
    FROM invoices i
    LEFT JOIN bookings b ON i.booking_id = b.booking_id
    LEFT JOIN clients c ON b.client_id = c.client_id
    WHERE i.payment_status IN ('unpaid','partially paid')
    ORDER BY outstanding DESC, i.created_at DESC
    LIMIT 5");
while ($r = $q->fetch_assoc()) {
    $outstanding_list[] = $r;
}

// Recent Transactions = invoices
$recent = [];
$q = $conn->query("SELECT i.invoice_id, i.booking_id, b.client_id, c.name AS client_name, i.amount_paid, i.amount_due, i.payment_status, i.created_at 
    FROM invoices i
    LEFT JOIN bookings b ON i.booking_id = b.booking_id
    LEFT JOIN clients c ON b.client_id = c.client_id
    ORDER BY i.created_at DESC
    LIMIT 10");

while ($r = $q->fetch_assoc()) {
    $recent[] = $r;
}

// Revenue Reports (last 6 months)
$report = [];
$q = $conn->query("
    SELECT 
        YEAR(created_at) AS yr,
        MONTH(created_at) AS mo,
        DATE_FORMAT(created_at, '%b %Y') AS label,
        SUM(amount_paid) AS total 
    FROM invoices 
    WHERE payment_status='paid'
    GROUP BY yr, mo
    ORDER BY yr DESC, mo DESC 
    LIMIT 6
");

while ($r = $q->fetch_assoc()) {
    $report[] = $r;
}

// Combine revenue and expense trends for comparison
$combined_trend = [];
foreach ($report as $r) {
    $key = sprintf('%04d-%02d', $r['yr'], $r['mo']);
    $combined_trend[$key] = [
        'label' => $r['label'],
        'revenue' => $r['total'],
        'expense' => 0
    ];
}
foreach ($expense_trend as $e) {
    $key = sprintf('%04d-%02d', $e['yr'], $e['mo']);
    if (!isset($combined_trend[$key])) {
        $combined_trend[$key] = [
            'label' => $e['label'],
            'revenue' => 0,
            'expense' => $e['total']
        ];
    } else {
        $combined_trend[$key]['expense'] = $e['total'];
    }
}

// Sort combined trend by key descending (newest first)
krsort($combined_trend);
$trend_labels = [];
$trend_revenue = [];
$trend_expense = [];
$trend_net = [];
foreach (array_reverse($combined_trend) as $row) { // oldest to newest for charts
    $trend_labels[] = $row['label'];
    $trend_revenue[] = (float)($row['revenue'] ?? 0);
    $trend_expense[] = (float)($row['expense'] ?? 0);
    $trend_net[] = (float)($row['revenue'] ?? 0) - (float)($row['expense'] ?? 0);
}

$expense_labels = array_map(function($i){ return ucfirst(str_replace('_',' ', $i['category'])); }, $expense_breakdown);
$expense_values = array_map(function($i){ return (float)$i['total']; }, $expense_breakdown);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Financial Overview</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
/* Reset and base */
* { box-sizing: border-box; }
html,body { height:100%; }
body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
    background: #f4f6f8;
    color: #243238;
    -webkit-font-smoothing:antialiased;
    -moz-osx-font-smoothing:grayscale;
}

.container { display:flex; min-height:100vh; }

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
    font-family: Arial, sans-serif;
    font-size:16px;
}

.sidebar a {
    display:block;
    padding:12px 20px;
    text-decoration:none;
    color:#ddd;
    transition:.3s;
    font-family: Arial, sans-serif;
    font-size:16px;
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
    margin: 0;
}
.user-area{ display:flex; gap:8px; align-items:center; }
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


.stats-grid{ display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:10px; margin-bottom:12px; align-items:start; }
/* Snapshot specific layout: keep financial snapshot tidy (3 columns on desktop, 2 on tablet, 1 on small) */
.snapshot-grid{ grid-template-columns: repeat(3, 1fr); }
.stat developerARS
.stat-title{ color:#5a6b74; font-weight:600; font-size:12px; }
.stat-value{ font-family: 'Inter', 'Segoe UI', Roboto, 'Helvetica Neue', Arial, system-ui; font-variant-numeric: tabular-nums; -moz-font-feature-settings: "tnum" 1; -webkit-font-feature-settings: "tnum" 1; font-feature-settings: "tnum" 1; font-size:20px; font-weight:700; color:#0f2430; margin-top:4px; }

/* Compact stat layout */
.stat-card{ background:#fff; padding:14px 16px; border-radius:10px; border:1px solid #e6edf3; box-shadow:0 6px 16px rgba(16,24,32,0.04); border-left:4px solid #59d777ff; display:flex; flex-direction:column; justify-content:center; gap:6px; min-height:78px; align-items:flex-start; }
.stat-title{ color:#6b7a84; font-weight:600; font-size:12px; text-transform:none; margin:0; }
.stat-value{ font-family: 'Inter', 'Segoe UI', Roboto, 'Helvetica Neue', Arial, system-ui; font-variant-numeric: tabular-nums; -moz-font-feature-settings: "tnum" 1; -webkit-font-feature-settings: "tnum" 1; font-feature-settings: "tnum" 1; font-size:22px; font-weight:650; color:#0f2430; margin-top:6px; margin-bottom:0; }
.stat-sub{ font-size:12px; color:#94a3a8; margin-top:4px; }

/* Cards and tables */
.card{
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}
.card-title{ font-weight:700; color:#0f2430; display:flex; justify-content:space-between; align-items:center; gap:10px; font-size:18px; }
.table{ width:100%; border-collapse:collapse; font-size:13px; }
.table th,.table td{ padding:10px 12px; text-align:left; }
.table thead th{ font-size:11px; text-transform:uppercase; color:#6b7a84; letter-spacing:0.05em; border-bottom:1px solid #eef4f7; }
.table tbody tr{ border-bottom:1px solid #f7fbfc; }
.table tbody tr:hover{ background:#fbfeff; }
.table td.right{ text-align:right; }

.status-badge{ padding:6px 10px; border-radius:999px; font-weight:700; font-size:12px; }
.status-badge.paid{ background:#e9f8f0; color:#15803d; }
.status-badge.unpaid{ background:#fff2f2; color:#c92a2a; }
.status-badge.partially{ background:#fff7e6; color:#b9770e; }

/* Buttons */
.btn-export{ background:#0f61a8; color:#fff; padding:8px 12px; border-radius:8px; border:none; cursor:pointer; box-shadow:0 8px 18px rgba(15,97,168,0.12); }
.btn-export.secondary{ background:#475569; }
.btn-export:hover{ transform:translateY(-2px); }

/* View table special style — no underline, teal color and tooltip */
.btn-view{ background: #0da584ff; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
.btn-view:hover{ background: #12c9a1ff; box-shadow:0 10px 20px rgba(15,163,143,0.12); transform:translateY(-2px); }
.btn-view:focus{ outline:2px solid rgba(15,163,143,0.18); }
.btn-view[data-tooltip]{ position:relative; }
.btn-view[data-tooltip]::after{ content:attr(data-tooltip); position:absolute; bottom:calc(100% + 8px); left:50%; transform:translateX(-50%) translateY(4px); background:rgba(20,25,28,0.92); color:#fff; padding:6px 8px; border-radius:6px; font-size:12px; white-space:nowrap; opacity:0; pointer-events:none; transition:opacity .12s ease, transform .12s ease; }
.btn-view[data-tooltip]:hover::after, .btn-view[data-tooltip]:focus::after{ opacity:1; transform:translateX(-50%) translateY(0); }

/* Charts */
.chart-row{ display:grid; grid-template-columns:repeat(auto-fit,minmax(280px,1fr)); gap:12px; }
.chart-card{ background:#fff; padding:12px; border-radius:8px; border:1px solid #e6edf3; box-shadow:0 6px 14px rgba(16,24,32,0.03); }

@media (max-width:900px){ .main-content{ margin-left:0; padding:18px; } .sidebar{ position:relative; width:100%; height:auto; } .snapshot-grid{ grid-template-columns: repeat(2, 1fr); } }
@media (max-width:600px){ .snapshot-grid{ grid-template-columns: 1fr; } }
</style>
</head>

<body>
<div class="container">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">Accountant</div>

        <nav class="nav-menu">
            <div class="nav-item "><a href="dashboard_accountant.php">Dashboard</a></div>

            <div class="nav-item"><a href="invoice.php">Invoices</a></div>

            <div class="nav-item"><a href="expenses.php">Expenses</a></div>
            <div class="nav-item"><a href="payments.php">Payments</a></div>

            <div class="nav-item"><a href="payroll.php">Payroll</a></div>

            <div class="nav-item active"><a href="financial_overview.php">Financial Reports</a></div>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <header class="header">
            <h1>Financial Overview</h1>
            <div class="user-area">
                <div class="user-avatar">AC</div>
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

        <!-- Financial Snapshot -->
        <div class="stats-grid snapshot-grid">
            <div class="stat-card">
                <div class="stat-title">Total Revenue (Paid)</div>
                <div class="stat-value">Rs <?= number_format($totals['total_revenue']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Total Expenses</div>
                <div class="stat-value">Rs <?= number_format($totals['total_expenses']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Total Payroll</div>
                <div class="stat-value">Rs <?= number_format($totals['total_payroll']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Net Profit/Loss</div>
                <div class="stat-value" style="color: <?= $totals['net_profit'] >= 0 ? '#27ae60' : '#e74c3c'; ?>">
                    Rs <?= number_format($totals['net_profit']); ?>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Outstanding Receivables</div>
                <div class="stat-value">Rs <?= number_format($totals['outstanding_due']); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-title">Profit Margin</div>
                <div class="stat-value"><?= number_format($totals['profit_margin'], 2); ?>%</div>
            </div>
        </div>

        <!-- Profit & Loss Summary -->
        <div class="card">
            <div class="card-title">
                <span>Profit &amp; Loss Summary</span>
                <div class="export-actions">
                    <button class="btn-export" onclick="exportTableToCSV('profitLossTable','profit_loss.csv')">⬇ CSV</button>
                    <button class="btn-export secondary" onclick="exportTableToPDF('profitLossTable','Profit & Loss Summary')">🖨 PDF</button>
                </div>
            </div>
            <table class="table" id="profitLossTable">
                <tbody>
                    <tr>
                        <th style="width: 40%;">Total Revenue (paid invoices)</th>
                        <td>Rs <?= number_format($totals['total_revenue']); ?></td>
                    </tr>
                    <tr>
                        <th>Total Expenses</th>
                        <td>Rs <?= number_format($totals['total_expenses']); ?></td>
                    </tr>
                    <tr>
                        <th>Total Payroll</th>
                        <td>Rs <?= number_format($totals['total_payroll']); ?></td>
                    </tr>
                    <tr>
                        <th>Outstanding Receivables (<?= $totals['receivable_count']; ?> invoices)</th>
                        <td>Rs <?= number_format($totals['outstanding_due']); ?></td>
                    </tr>
                    <tr class="<?= $totals['net_profit'] >= 0 ? 'net-profit' : 'net-loss'; ?>">
                        <th>Net Profit/Loss</th>
                        <td>Rs <?= number_format($totals['net_profit']); ?></td>
                    </tr>
                    <tr class="profit-margin">
                        <th>Profit Margin</th>
                        <td><?= number_format($totals['profit_margin'], 2); ?>%</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Recent Transactions -->
        <div class="card">
            <div class="card-title">Recent Transactions</div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Invoice ID</th>
                        <th>Client</th>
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
                        <td><?= htmlspecialchars($r['client_name'] ?? $r['booking_id']); ?></td>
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

        <!-- Expense breakdown and detailed tables moved to `financial_overview_details.php`. -->

        <!-- Charts -->
        <div class="chart-row">
            <div class="chart-card">
                <div class="card-title">Revenue vs Expenses (6 Months)</div>
                <canvas id="revExpChart" height="200"></canvas>
            </div>
            <div class="chart-card">
                <div class="card-title">
                    <span>Expense Breakdown</span>
                    <div class="export-actions">
                        <a class="btn-export btn-view" href="financial_overview_details.php" data-tooltip="Open expense tables and reports" role="button">📋 View Table</a>
                    </div>
                </div>
                <canvas id="expensePie" height="200"></canvas>
            </div>
        </div>

        <!-- Detailed revenue and expense tables moved to `financial_overview_details.php`. -->
        <!-- Detailed tables moved to details page. -->

    </main>

</div>

<script>
    // Export helpers
    function exportTableToCSV(tableId, filename) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const rows = table.querySelectorAll('tr');
        const csv = [];
        rows.forEach(row => {
            const cols = row.querySelectorAll('th, td');
            const rowData = [];
            cols.forEach(col => {
                let text = col.innerText.replace(/\s+/g, ' ').trim();
                text = '"' + text.replace(/"/g, '""') + '"';
                rowData.push(text);
            });
            csv.push(rowData.join(','));
        });
        const blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename;
        link.click();
    }

    function exportTableToPDF(tableId, title) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const w = window.open('', '_blank');
        w.document.write(`
            <html>
                <head>
                    <title>${title}</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        h2 { margin-bottom: 12px; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background: #f5f5f5; }
                    </style>
                </head>
                <body>
                    <h2>${title}</h2>
                    ${table.outerHTML}
                </body>
            </html>
        `);
        w.document.close();
        w.focus();
        w.print();
    }

    // Charts
    const revExpCtx = document.getElementById('revExpChart');
    const expensePieCtx = document.getElementById('expensePie');
    const trendLabels = <?= json_encode($trend_labels); ?>;
    const trendRevenue = <?= json_encode($trend_revenue); ?>;
    const trendExpense = <?= json_encode($trend_expense); ?>;
    const trendNet = <?= json_encode($trend_net); ?>;
    const expenseLabels = <?= json_encode($expense_labels); ?>;
    const expenseValues = <?= json_encode($expense_values); ?>;

    if (revExpCtx) {
        new Chart(revExpCtx, {
            type: 'bar',
            data: {
                labels: trendLabels,
                datasets: [
                    {
                        label: 'Revenue',
                        data: trendRevenue,
                        backgroundColor: 'rgba(46, 204, 113, 0.6)',
                        borderColor: 'rgba(46, 204, 113, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Expenses',
                        data: trendExpense,
                        backgroundColor: 'rgba(231, 76, 60, 0.6)',
                        borderColor: 'rgba(231, 76, 60, 1)',
                        borderWidth: 1
                    },
                    {
                        label: 'Net',
                        data: trendNet,
                        type: 'line',
                        fill: false,
                        borderColor: 'rgba(52, 152, 219, 1)',
                        backgroundColor: 'rgba(52, 152, 219, 0.1)',
                        tension: 0.3,
                        yAxisID: 'y'
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: value => 'Rs ' + value }
                    }
                },
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    if (expensePieCtx) {
        new Chart(expensePieCtx, {
            type: 'doughnut',
            data: {
                labels: expenseLabels,
                datasets: [{
                    data: expenseValues,
                    backgroundColor: [
                        '#3498db', '#e74c3c', '#2ecc71', '#9b59b6',
                        '#f1c40f', '#1abc9c', '#34495e', '#e67e22'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }
</script>
</body>
</html>