<?php
// regeneratepayrollpdf.php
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

// Fetch saved payroll values
$stmt = $conn->prepare("SELECT * FROM payrollfinal WHERE final_id = ? LIMIT 1");
$stmt->bind_param("i", $final_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) {
    die("Final payroll not found.");
}
$pay = $res->fetch_assoc();
$stmt->close();

// Check Dompdf
if (!file_exists(__DIR__ . '/dompdf/autoload.inc.php')) {
    die("Dompdf not found. Please add Dompdf into a 'dompdf' folder or install it. Current code requires dompdf/autoload.inc.php");
}
require_once __DIR__ . '/dompdf/autoload.inc.php';

// helper
function money($v){ return 'Rs ' . number_format((float)$v,2); }

$company = "Travel & Tour Co";
$month_year_title = (isset($pay['month']) ? ucfirst($pay['month']) : '') . ' ' . (isset($pay['year']) ? $pay['year'] : '');

// Build HTML using saved values
$html = '
<html>
<head>
<meta charset="utf-8"/>
<title>Payslip - ' . htmlspecialchars($pay['employee_name']) . '</title>
<style>
body { font-family: DejaVu Sans, Arial, sans-serif; color:#222; font-size:13px; }
.sheet { max-width:800px; margin:0 auto; padding:18px; border:1px solid #ddd; }
.header { text-align:center; margin-bottom:12px; }
.company { font-weight:700; font-size:20px; }
.title { margin-top:6px; font-size:14px; color:#555; }
.section { margin-top:14px; display:flex; gap:12px; }
.left, .right { flex:1; }
.label { color:#444; font-weight:700; margin-bottom:6px; }
.value { padding:8px 10px; background:#f7f7f7; border-radius:6px; }
table { width:100%; border-collapse:collapse; margin-top:10px; }
th, td { padding:8px 10px; border-bottom:1px solid #eee; text-align:left; }
th { background:#fafafa; font-weight:700; }
.amount { text-align:right; }
.small { font-size:11px; color:#666; }
.sig { margin-top:26px; display:flex; justify-content:space-between; align-items:center; }
.sig .line { border-top:1px solid #ccc; width:220px; text-align:center; padding-top:6px; color:#666; }
</style>
</head>
<body>
  <div class="sheet">
    <div class="header">
      <div class="company">' . $company . '</div>
      <div class="title">Payslip for ' . htmlspecialchars($month_year_title) . '</div>
    </div>

    <div class="section">
      <div class="left">
        <div class="label">Employee Name</div>
        <div class="value">' . htmlspecialchars($pay['employee_name']) . '</div>
        <div style="height:8px"></div>
        <div class="label">Position</div>
        <div class="value">' . htmlspecialchars(ucfirst($pay['position'])) . '</div>
      </div>

      <div class="right">
        <div class="label">Basic Salary</div>
        <div class="value">' . money($pay['basic_salary']) . '</div>
        <div style="height:8px"></div>
        <div class="label">Days Present</div>
        <div class="value">' . intval($pay['days_present']) . '</div>
      </div>
    </div>

    <div style="margin-top:12px">
      <table>
        <thead><tr><th>Description</th><th class="amount">Amount (Rs)</th></tr></thead>
        <tbody>
          <tr><td>Daily Rate</td><td class="amount">' . money($pay['daily_rate']) . '</td></tr>
          <tr><td>Total Salary</td><td class="amount">' . money($pay['total_salary']) . '</td></tr>
          <tr><td>NSF Deduction</td><td class="amount">' . money($pay['nsf_deduction']) . '</td></tr>
          <tr><td>CSG Deduction</td><td class="amount">' . money($pay['csg_deduction']) . '</td></tr>
          <tr><th>Net Pay</th><th class="amount">' . money($pay['net_pay']) . '</th></tr>
        </tbody>
      </table>
    </div>

    <div style="margin-top:12px">
      <div class="label">Employee Contributions (display only)</div>
      <table style="width:100%; border-collapse:collapse;">
        <tbody>
          <tr><td>PGRF (employee)</td><td class="amount">' . money($pay['pgrf_employee']) . '</td></tr>
          <tr><td>NSF (employee)</td><td class="amount">' . money($pay['nsf_employee']) . '</td></tr>
          <tr><td>CSG (employee)</td><td class="amount">' . money($pay['csg_employee']) . '</td></tr>
        </tbody>
      </table>
    </div>

    <div class="sig">
      <div><div class="small">Prepared by</div><div class="line">Finance</div></div>
      <div><div class="small">Employee signature</div><div class="line">Employee</div></div>
    </div>

  </div>
</body>
</html>
';

// Render PDF
$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', true);
$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$safe = preg_replace('/[^A-Za-z0-9_\-]/', '_', $pay['employee_name']);
$filename = "Payslip_{$safe}_" . (isset($pay['month']) ? ucfirst($pay['month']) : '') . "_{$pay['year']}.pdf";
$dompdf->stream($filename, ["Attachment" => true]);
exit;
