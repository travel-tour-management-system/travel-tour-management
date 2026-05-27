<?php
// viewfinalpayroll.php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

// Access control
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'admin')) {
    header("Location: login.php");
    exit();
}

$final_id = isset($_GET['final_id']) ? intval($_GET['final_id']) : 0;
if ($final_id <= 0) { die("Missing payroll id."); }

// Fetch record
$stmt = $conn->prepare("SELECT * FROM payrollfinal WHERE final_id = ? LIMIT 1");
$stmt->bind_param("i", $final_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
    die("Final payroll not found.");
}
$pay = $res->fetch_assoc();
$stmt->close();

function money($v){ return 'Rs ' . number_format((float)$v,2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>View Final Payroll - <?= htmlspecialchars($pay['employee_name']) ?></title>
<style>
body{font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;background:#f8f9fa;color:#222;padding:18px}
.container{max-width:900px;margin:0 auto}
.card{background:#fff;padding:18px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.04)}
.row{display:flex;gap:12px;flex-wrap:wrap}
.col{flex:1;min-width:220px}
.label{font-weight:700;color:#333;margin-bottom:6px;display:block}
.value{background:#f7f7f8;padding:10px;border-radius:6px}
.btn{display:inline-block;padding:8px 12px;border-radius:6px;color:#fff;text-decoration:none}
.btn-back{background:#6c757d}
.btn-pdf{background:#3498db}
.small{font-size:13px;color:#666}
table{width:100%;border-collapse:collapse;margin-top:12px}
th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
.amount{text-align:right}
</style>
</head>
<body>
<div class="container">
    <div style="margin-bottom:12px;display:flex;justify-content:space-between;align-items:center">
        <div>
            <h3>Final Payroll — <?= htmlspecialchars($pay['employee_name']) ?></h3>
            <div class="small"><?= htmlspecialchars(ucfirst($pay['month'])) . ' ' . intval($pay['year']) ?> — Generated: <?= htmlspecialchars($pay['date_generated']) ?></div>
        </div>
        <div>
            <a href="payrollfinal.php" class="btn btn-back">Back to list</a>
            <a href="regeneratepayrollpdf.php?final_id=<?= urlencode($pay['final_id']) ?>" class="btn btn-pdf" style="margin-left:8px">Generate PDF Again</a>
        </div>
    </div>

    <div class="card">
        <div class="row">
            <div class="col">
                <span class="label">Employee</span>
                <div class="value"><?= htmlspecialchars($pay['employee_name']) ?> <div class="small">ID: <?= htmlspecialchars($pay['user_id']) ?></div></div>

                <span class="label" style="margin-top:10px">Position</span>
                <div class="value"><?= htmlspecialchars(ucfirst($pay['position'])) ?></div>
            </div>

            <div class="col">
                <span class="label">Basic Salary</span>
                <div class="value"><?= money($pay['basic_salary']) ?></div>

                <span class="label" style="margin-top:10px">Days Present</span>
                <div class="value"><?= intval($pay['days_present']) ?></div>
            </div>
        </div>

        <table>
            <thead><tr><th>Description</th><th class="amount">Amount (Rs)</th></tr></thead>
            <tbody>
                <tr><td>Daily Rate</td><td class="amount"><?= money($pay['daily_rate']) ?></td></tr>
                <tr><td>Total Salary</td><td class="amount"><?= money($pay['total_salary']) ?></td></tr>
                <tr><td>NSF Deduction</td><td class="amount"><?= money($pay['nsf_deduction']) ?></td></tr>
                <tr><td>CSG Deduction</td><td class="amount"><?= money($pay['csg_deduction']) ?></td></tr>
                <tr><th>Net Pay</th><th class="amount"><?= money($pay['net_pay']) ?></th></tr>
            </tbody>
        </table>

        <div style="margin-top:10px">
            <div class="label">Employee contributions (display only)</div>
            <table>
                <tbody>
                    <tr><td>PGRF (employee)</td><td class="amount"><?= money($pay['pgrf_employee']) ?></td></tr>
                    <tr><td>NSF (employee)</td><td class="amount"><?= money($pay['nsf_employee']) ?></td></tr>
                    <tr><td>CSG (employee)</td><td class="amount"><?= money($pay['csg_employee']) ?></td></tr>
                </tbody>
            </table>
        </div>

    </div>
</div>
</body>
</html>
