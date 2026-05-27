<?php
session_start();

// DB Connection
include_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

if (!$conn) {
    die("Database connection error");
}

// --- recreate the same queries used on the overview page ---
$stats = ['monthly_revenue' => 0,'pending_payments' => 0,'completed_payments' => 0,'cancelled_bookings' => 0];
$totals = ['total_revenue' => 0,'total_expenses' => 0,'total_payroll' => 0,'net_profit' => 0,'profit_margin' => 0,'outstanding_due' => 0,'receivable_count' => 0];
$expense_breakdown = [];
$expense_trend = [];
$outstanding_list = [];
$combined_trend = [];
$month = date('n');
$year = date('Y');

// Basic stats (minimal) - Monthly revenue
$q = $conn->query("SELECT SUM(amount_paid) AS total FROM invoices WHERE MONTH(created_at) = $month AND YEAR(created_at) = $year");
$row = $q->fetch_assoc(); $stats['monthly_revenue'] = $row['total'] ?? 0;

// Totals
$q = $conn->query("SELECT SUM(amount_paid) AS total FROM invoices WHERE payment_status='paid'");
$row = $q->fetch_assoc(); $totals['total_revenue'] = $row['total'] ?? 0;
$q = $conn->query("SELECT SUM(amount) AS total FROM expenses"); $row = $q->fetch_assoc(); $totals['total_expenses'] = $row['total'] ?? 0;
$q = $conn->query("SELECT SUM(salary) AS total FROM payroll"); $row = $q->fetch_assoc(); $totals['total_payroll'] = $row['total'] ?? 0;

$totals['net_profit'] = $totals['total_revenue'] - $totals['total_expenses'] - $totals['total_payroll'];
if ($totals['total_revenue'] > 0) { $totals['profit_margin'] = ($totals['net_profit'] / $totals['total_revenue']) * 100; }

// Expense breakdown by category
$q = $conn->query("SELECT category AS category, SUM(amount) AS total FROM expenses GROUP BY category ORDER BY total DESC");
while ($r = $q->fetch_assoc()) { $expense_breakdown[] = $r; }

// Outstanding invoices list (top 50 for details page) with client name
$q = $conn->query("SELECT i.invoice_id, i.invoice_number, i.booking_id, b.client_id, c.name AS client_name, i.amount_due, i.amount_paid, (i.amount_due - i.amount_paid) AS outstanding, i.payment_status, i.created_at FROM invoices i LEFT JOIN bookings b ON i.booking_id = b.booking_id LEFT JOIN clients c ON b.client_id = c.client_id WHERE i.payment_status IN ('unpaid','partially paid') ORDER BY outstanding DESC, i.created_at DESC LIMIT 50");
while ($r = $q->fetch_assoc()) { $outstanding_list[] = $r; }

// Revenue and expense combined (last 12 months for details)
$q = $conn->query("SELECT YEAR(created_at) AS yr, MONTH(created_at) AS mo, DATE_FORMAT(created_at, '%b %Y') AS label, SUM(amount_paid) AS total FROM invoices WHERE payment_status='paid' GROUP BY yr, mo ORDER BY yr DESC, mo DESC LIMIT 12");
$report = [];
while ($r = $q->fetch_assoc()) { $report[] = $r; }

$q = $conn->query("SELECT YEAR(expense_date) AS yr, MONTH(expense_date) AS mo, DATE_FORMAT(expense_date, '%b %Y') AS label, SUM(amount) AS total FROM expenses GROUP BY yr, mo ORDER BY yr DESC, mo DESC LIMIT 12");
$expense_trend = [];
while ($r = $q->fetch_assoc()) { $expense_trend[] = $r; }

// Combine
$combined_trend = [];
foreach ($report as $r) { $key = sprintf('%04d-%02d', $r['yr'], $r['mo']); $combined_trend[$key] = ['label'=>$r['label'],'revenue'=>$r['total'],'expense'=>0]; }
foreach ($expense_trend as $e) { $key = sprintf('%04d-%02d', $e['yr'], $e['mo']); if (!isset($combined_trend[$key])) { $combined_trend[$key] = ['label'=>$e['label'],'revenue'=>0,'expense'=>$e['total']]; } else { $combined_trend[$key]['expense'] = $e['total']; } }

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Financial Details</title>
<style>
:root{ --bg:#f4f6f8; --text:#243238; --muted:#6b7a84; --card:#ffffff; --border:#e6edf3; --accent:#0fb39b; --accent-600:#0da785; --primary:#0f61a8; --slate:#475569; }
*{box-sizing:border-box}
body{ font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial; background:var(--bg); color:var(--text); -webkit-font-smoothing:antialiased; -moz-osx-font-smoothing:grayscale; }
.container{ max-width:1100px; margin:18px auto; padding:0 14px; }

/* Cards */
.card{ background:var(--card); padding:12px; border-radius:10px; border:1px solid var(--border); box-shadow:0 8px 22px rgba(16,24,32,0.04); margin-bottom:14px; border-left:4px solid transparent; }
.card[data-accent] { border-left-color: var(--accent); }
.card-title{ font-weight:700; color:var(--text); display:flex; justify-content:space-between; align-items:center; gap:10px; font-size:15px; }
.card-title span:first-child{ display:inline-flex; align-items:center; gap:10px; }
.card-title span:first-child::before{ content:''; width:10px; height:10px; background:var(--accent); border-radius:2px; display:inline-block; box-shadow:0 4px 12px rgba(15,179,155,0.12); }

/* Tables */
.table{ width:100%; border-collapse:collapse; font-size:13px; }
.table th,.table td{ padding:10px 12px; text-align:left; }
.table thead th{ font-size:11px; text-transform:uppercase; color:var(--muted); letter-spacing:0.04em; border-bottom:1px solid #eef4f7; background: linear-gradient(180deg, rgba(15,179,155,0.04), rgba(15,179,155,0.02)); }
.table tbody tr{ border-bottom:1px solid #f7fbfc; }
.table tbody tr:hover{ background:#fbfeff; }
.table td.right{ text-align:right }
.table tbody tr td:first-child{ font-weight:600; color:#0f2430 }

/* Buttons */
.btn-export{ background:var(--primary); color:#fff; padding:8px 12px; border-radius:8px; border:none; cursor:pointer; box-shadow:0 8px 20px rgba(15,97,168,0.12); text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
.btn-export.secondary{ background:var(--slate); }
.back-link{ background:var(--slate); color:#fff; padding:8px 12px; border-radius:8px; text-decoration:none; margin-right:8px; display:inline-flex; align-items:center; }

/* Status badges */
.status-badge{ padding:6px 10px; border-radius:999px; font-weight:700; font-size:12px; }
.status-badge.paid{ background:#e9f8f0; color:#15803d }
.status-badge.unpaid{ background:#fff2f2; color:#c92a2a }
.status-badge.partially{ background:#fff7e6; color:#b9770e }

/* Compact helpers */
.container h2{ margin:0; font-size:20px; color:var(--text); }
.controls{ display:flex; gap:8px; align-items:center }

/* Print rules: hide controls and improve contrast */
@media print{ .back-link, .btn-export, .controls { display:none !important } 
    body{ background:#fff; color:#000 }
    .table thead th{ background:#f2f4f6 }
}

@media (max-width:800px){ .container{ padding:0 12px } .table th,.table td{ padding:8px 10px } }
</style>
</head>
<body>
<div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <h2>Financial Details</h2>
        <div>
            <a class="back-link" href="financial_overview.php">← Back to Overview</a>
            <a class="btn-export" href="#" onclick="window.print();return false;">🖨 Print</a>
        </div>
    </div>

    <div class="card">
        <div class="card-title"><span>Expense Breakdown</span><span>Totals</span></div>
        <table class="table" id="expenseBreakdownTable">
            <thead>
                <tr><th>Category</th><th>Total</th></tr>
            </thead>
            <tbody>
                <?php if (empty($expense_breakdown)): ?>
                    <tr><td colspan="2">No expense data available.</td></tr>
                <?php else: foreach ($expense_breakdown as $e): ?>
                    <tr>
                        <td><?= htmlspecialchars(ucfirst(str_replace('_',' ', $e['category']))); ?></td>
                        <td>Rs <?= number_format($e['total']); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title"><span>Outstanding Receivables</span><span>Count: <?= count($outstanding_list); ?></span></div>
        <table class="table" id="outstandingTable">
            <thead>
                <tr><th>Invoice #</th><th>Client</th><th>Due</th><th>Paid</th><th>Outstanding</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if (empty($outstanding_list)): ?>
                    <tr><td colspan="6">No outstanding invoices.</td></tr>
                <?php else: foreach ($outstanding_list as $o): ?>
                    <tr>
                        <td><?= htmlspecialchars($o['invoice_number'] ?? $o['invoice_id']); ?></td>
                        <td><?= htmlspecialchars($o['client_name'] ?? $o['booking_id']); ?></td>
                        <td>Rs <?= number_format($o['amount_due']); ?></td>
                        <td>Rs <?= number_format($o['amount_paid']); ?></td>
                        <td><strong>Rs <?= number_format($o['outstanding']); ?></strong></td>
                        <td><?= htmlspecialchars(ucfirst($o['payment_status'])); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title"><span>Revenue vs Expenses (Last 12 Months)</span><span></span></div>
        <table class="table" id="revExpTable">
            <thead><tr><th>Month</th><th>Revenue</th><th>Expenses</th><th>Net</th></tr></thead>
            <tbody>
                <?php if (empty($combined_trend)): ?>
                    <tr><td colspan="4">No data available.</td></tr>
                <?php else: foreach ($combined_trend as $row): $net = ($row['revenue'] ?? 0) - ($row['expense'] ?? 0); ?>
                    <tr>
                        <td><?= htmlspecialchars($row['label']); ?></td>
                        <td>Rs <?= number_format($row['revenue'] ?? 0); ?></td>
                        <td>Rs <?= number_format($row['expense'] ?? 0); ?></td>
                        <td style="color: <?= $net >= 0 ? '#27ae60' : '#e74c3c'; ?>;">Rs <?= number_format($net); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div class="card-title"><span>Revenue Reports (Last 12 Months)</span></div>
        <table class="table">
            <thead><tr><th>Month</th><th>Revenue</th></tr></thead>
            <tbody>
                <?php if (empty($report)): ?>
                    <tr><td colspan="2">No data available.</td></tr>
                <?php else: foreach ($report as $r): ?>
                    <tr><td><?= htmlspecialchars($r['label']); ?></td><td>Rs <?= number_format($r['total']); ?></td></tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script>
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
            text = '"' + text.replace(/"/g, '\"\"') + '"';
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
</script>
</body>
</html>
