<?php
// generatepayroll.php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

// Access control (accountant/admin)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'admin')) {
    header("Location: login.php");
    exit();
}

// Input params
$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$month = isset($_GET['month']) ? trim($_GET['month']) : '';
$year = isset($_GET['year']) ? intval($_GET['year']) : 0;
$download_pdf = isset($_GET['pdf']) ? true : false;

if ($user_id <= 0) {
    die("Invalid user selected.");
}

// If month/year not provided, try to fetch latest attendance month/year for this user
if ($month === '' || $year == 0) {
    $stmtLat = $conn->prepare("SELECT month, `year` FROM attendance WHERE user_id = ? ORDER BY `year` DESC, attendance_id DESC LIMIT 1");
    $stmtLat->bind_param("i", $user_id);
    $stmtLat->execute();
    $r = $stmtLat->get_result()->fetch_assoc();
    if ($r) {
        if ($month === '') $month = $r['month'];
        if ($year == 0) $year = intval($r['year']);
    }
    $stmtLat->close();
}

// Fetch user info
$stmtUser = $conn->prepare("SELECT user_id, full_name, role FROM users WHERE user_id = ? LIMIT 1");
$stmtUser->bind_param("i", $user_id);
$stmtUser->execute();
$userRes = $stmtUser->get_result();
if ($userRes->num_rows == 0) {
    die("Employee not found.");
}
$user = $userRes->fetch_assoc();
$stmtUser->close();

// Fetch latest basic salary from payroll (most recent month/year per your rule)
$stmtSal = $conn->prepare("
    SELECT p.salary, p.month AS payroll_month, p.year AS payroll_year
    FROM payroll p
    WHERE p.user_id = ?
    ORDER BY p.year DESC,
      FIELD(LOWER(p.month),
        'january','february','march','april','may','june','july','august','september','october','november','december'
      ) DESC,
      p.date_processed DESC
    LIMIT 1
");
$stmtSal->bind_param("i", $user_id);
$stmtSal->execute();
$salRes = $stmtSal->get_result();
$basic_salary = null;
if ($salRes->num_rows) {
    $srow = $salRes->fetch_assoc();
    $basic_salary = (float)$srow['salary'];
    $payroll_month_record = $srow['payroll_month'];
    $payroll_year_record = $srow['payroll_year'];
}
$stmtSal->close();

// Fetch attendance days for the chosen month/year
$days_present = null;
if ($month !== '' && $year != 0) {
    $stmtA = $conn->prepare("SELECT days_present FROM attendance WHERE user_id = ? AND LOWER(month) = LOWER(?) AND `year` = ? LIMIT 1");
    $stmtA->bind_param("isi", $user_id, $month, $year);
    $stmtA->execute();
    $aRes = $stmtA->get_result();
    if ($aRes->num_rows) {
        $days_present = intval($aRes->fetch_assoc()['days_present']);
    } else {
        $days_present = 0; // treat missing record as 0 (displayed as 0)
    }
    $stmtA->close();
} else {
    $days_present = 0;
}

/* ----------------------------
   Perform calculations (rules)
   - daily_rate = basic_salary / 22
   - total_salary = daily_rate * days_present
   - NSF deduction (1%) on total_salary
   - CSG deduction (1.5%) on total_salary
   - Net pay = total_salary - (nsf + csg)
   - Employee contributions (display only, not deducted):
       PGRF = 3.7% on total_salary
       NSF_emp = 3% on total_salary
       CSG_emp = 2.5% on total_salary
----------------------------*/
$daily_rate = null;
$total_salary = null;
$nsf = null;
$csg = null;
$net_pay = null;
$pgrf = null;
$nsf_emp = null;
$csg_emp = null;

if ($basic_salary !== null) {
    $daily_rate = $basic_salary / 22.0;
    $total_salary = $daily_rate * max(0, intval($days_present));
    // Deductions that reduce net pay
    $nsf = ($total_salary * 1.0) / 100.0;   // 1%
    $csg = ($total_salary * 1.5) / 100.0;   // 1.5%
    $net_pay = $total_salary - $nsf - $csg;

    // Employee contributions (display only)
    $pgrf = ($total_salary * 3.7) / 100.0;   // 3.7%
    $nsf_emp = ($total_salary * 3.0) / 100.0; // 3%
    $csg_emp = ($total_salary * 2.5) / 100.0; // 2.5%
}

// Helper format
function money($v) {
    return 'Rs ' . number_format((float)$v, 2);
}

/* ----------------------------
   If PDF requested, generate using Dompdf
----------------------------*/
if ($download_pdf) {
    // Make sure Dompdf is available
    if (!file_exists(__DIR__ . '/dompdf/autoload.inc.php')) {
        die("Dompdf not found. Please download Dompdf into a 'dompdf' folder inside this project.");
    }

    require_once __DIR__ . '/dompdf/autoload.inc.php';

    // Build HTML for the payslip
    $company = "Travel & Tour Co";
    $title = "Payslip - " . ($month ? ucfirst($month) : '') . ' ' . ($year ? $year : '');
    $employee_name = htmlspecialchars($user['full_name']);
    $position = htmlspecialchars(ucfirst($user['role']));

    // Safely format numbers or show N/A
    $basic_salary_display = ($basic_salary !== null) ? money($basic_salary) : 'N/A';
    $daily_rate_display = ($daily_rate !== null) ? money($daily_rate) : 'N/A';
    $total_salary_display = ($total_salary !== null) ? money($total_salary) : 'N/A';
    $nsf_display = ($nsf !== null) ? money($nsf) : 'N/A';
    $csg_display = ($csg !== null) ? money($csg) : 'N/A';
    $net_pay_display = ($net_pay !== null) ? money($net_pay) : 'N/A';
    $pgrf_display = ($pgrf !== null) ? money($pgrf) : 'N/A';
    $nsf_emp_display = ($nsf_emp !== null) ? money($nsf_emp) : 'N/A';
    $csg_emp_display = ($csg_emp !== null) ? money($csg_emp) : 'N/A';
    $days_present_display = intval($days_present);

    // Clean month/year for title
    $month_year_title = ($month ? ucfirst($month) : '') . ' ' . ($year ? $year : '');

    // Nice styled HTML (keeps simple inline styles for Dompdf)
    $html = '
    <html>
    <head>
      <meta charset="utf-8" />
      <title>' . htmlspecialchars($title) . '</title>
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
        .summary { margin-top:10px; }
        .sig { margin-top:26px; display:flex; justify-content:space-between; align-items:center; }
        .sig .line { border-top:1px solid #ccc; width:220px; text-align:center; padding-top:6px; color:#666; }
        .small { font-size:11px; color:#666; }
        .contrib-table td { padding:6px 8px; }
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
                <div class="value">' . $employee_name . '</div>
                <div style="height:8px"></div>
                <div class="label">Position</div>
                <div class="value">' . $position . '</div>
            </div>

            <div class="right">
                <div class="label">Basic Salary</div>
                <div class="value">' . $basic_salary_display . '</div>
                <div style="height:8px"></div>
                <div class="label">Days Present</div>
                <div class="value">' . $days_present_display . '</div>
            </div>
        </div>

        <div class="summary">
            <table>
                <thead>
                    <tr><th>Description</th><th class="amount">Amount (Rs)</th></tr>
                </thead>
                <tbody>
                    <tr><td>Daily Rate (Basic / 22)</td><td class="amount">' . $daily_rate_display . '</td></tr>
                    <tr><td>Total Salary (Daily Rate × Days Present)</td><td class="amount">' . $total_salary_display . '</td></tr>
                    <tr><td>NSF (1%)</td><td class="amount">' . $nsf_display . '</td></tr>
                    <tr><td>CSG (1.5%)</td><td class="amount">' . $csg_display . '</td></tr>
                    <tr><th>Net Pay</th><th class="amount">' . $net_pay_display . '</th></tr>
                </tbody>
            </table>
        </div>

        <div style="margin-top:12px">
            <div class="label">Employee Contributions (display only — NOT deducted from salary)</div>
            <table class="contrib-table" style="width:100%; border-collapse:collapse;">
                <tbody>
                    <tr>
                        <td style="width:60%;">PGRF (3.7% of Total Salary)</td>
                        <td class="amount">' . $pgrf_display . '</td>
                    </tr>
                    <tr>
                        <td>NSF (Employee) (3% of Total Salary)</td>
                        <td class="amount">' . $nsf_emp_display . '</td>
                    </tr>
                    <tr>
                        <td>CSG (Employee) (2.5% of Total Salary)</td>
                        <td class="amount">' . $csg_emp_display . '</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="sig">
            <div>
                <div class="small">Prepared by</div>
                <div class="line">Finance</div>
            </div>
            <div>
                <div class="small">Employee signature</div>
                <div class="line">Employee</div>
            </div>
        </div>

      </div>
    </body>
    </html>
    ';

    // Dompdf options (enable remote if you use external fonts or images)
    $options = new \Dompdf\Options();
    $options->set('isRemoteEnabled', true);
    // Use DejaVu font for unicode support (Dompdf bundles it)
    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Stream the PDF
    $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $user['full_name']);
    $filename = "Payslip_{$safeName}_" . ($month ? ucfirst($month) : '') . "_{$year}.pdf";
    $dompdf->stream($filename, ["Attachment" => true]);
    exit;
}

/* ----------------------------
   HTML view (web)
----------------------------*/
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Generate Payroll - <?= htmlspecialchars($user['full_name']) ?></title>
<style>
    body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f8f9fa; color:#222; padding:18px; }
    .card { max-width:920px; margin:0 auto; background:white; padding:18px; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); }
    .header { display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; }
    .company { font-size:20px; font-weight:700; }
    .subtitle { color:#666; }
    .row { display:flex; gap:12px; flex-wrap:wrap; margin-top:10px; }
    .col { flex:1; min-width:180px; }
    .label { font-weight:700; color:#333; margin-bottom:6px; display:block; }
    .value { padding:8px 12px; background:#f7f7f8; border-radius:6px; }
    table { width:100%; border-collapse:collapse; margin-top:14px; }
    th, td { padding:10px 12px; border-bottom:1px solid #eee; text-align:left; }
    th { background:#fafafa; font-weight:700; }
    .amount { text-align:right; }
    .btn { padding:8px 12px; border-radius:6px; text-decoration:none; display:inline-block; }
    .btn-back { background:#6c757d; color:white; }
    .btn-pdf { background:#3498db; color:white; }
    .btn-save { background:#27ae60; color:white; }
</style>
</head>
<body>

<div class="card">
    <div class="header">
        <div>
            <div class="company">Travel & Tour Co</div>
            <div class="subtitle">Payslip for <?= htmlspecialchars(($month ? ucfirst($month) : '') . ' ' . ($year ? $year : '')) ?></div>
        </div>
        <div style="text-align:right">
            <div style="font-weight:700"><?= htmlspecialchars($user['full_name']) ?></div>
            <div style="color:#666"><?= htmlspecialchars(ucfirst($user['role'])) ?></div>
        </div>
    </div>

    <div class="row">
        <div class="col">
            <label class="label">Employee Name</label>
            <div class="value"><?= htmlspecialchars($user['full_name']) ?></div>
            <label class="label" style="margin-top:10px">Position</label>
            <div class="value"><?= htmlspecialchars(ucfirst($user['role'])) ?></div>
        </div>

        <div class="col">
            <label class="label">Basic Salary</label>
            <div class="value"><?= ($basic_salary !== null) ? money($basic_salary) : '<span style="color:#888">N/A</span>' ?></div>
            <label class="label" style="margin-top:10px">Days Present</label>
            <div class="value"><?= intval($days_present) ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr><th>Description</th><th class="amount">Amount (Rs)</th></tr>
        </thead>
        <tbody>
            <tr><td>Daily Rate (Basic / 22)</td><td class="amount"><?= ($daily_rate !== null) ? money($daily_rate) : 'N/A' ?></td></tr>
            <tr><td>Total Salary (Daily Rate × Days Present)</td><td class="amount"><?= ($total_salary !== null) ? money($total_salary) : 'N/A' ?></td></tr>
            <tr><td>NSF (1%)</td><td class="amount"><?= ($nsf !== null) ? money($nsf) : 'N/A' ?></td></tr>
            <tr><td>CSG (1.5%)</td><td class="amount"><?= ($csg !== null) ? money($csg) : 'N/A' ?></td></tr>
            <tr><th>Net Pay</th><th class="amount"><?= ($net_pay !== null) ? money($net_pay) : 'N/A' ?></th></tr>
        </tbody>
    </table>

    <div style="margin-top:12px">
        <div class="label">Employee Contributions (display only — NOT deducted)</div>
        <table>
            <tbody>
                <tr><td>PGRF (3.7% of Total Salary)</td><td class="amount"><?= ($pgrf !== null) ? money($pgrf) : 'N/A' ?></td></tr>
                <tr><td>NSF (Employee) (3% of Total Salary)</td><td class="amount"><?= ($nsf_emp !== null) ? money($nsf_emp) : 'N/A' ?></td></tr>
                <tr><td>CSG (Employee) (2.5% of Total Salary)</td><td class="amount"><?= ($csg_emp !== null) ? money($csg_emp) : 'N/A' ?></td></tr>
            </tbody>
        </table>
    </div>

    <div style="margin-top:14px; display:flex; gap:10px; align-items:center">
        <a href="payroll.php" class="btn btn-back">Back to list</a>

        <?php
            // Build pdf download link preserving month/year
            $pdfLink = 'generatepayroll.php?user_id=' . urlencode($user_id) . '&pdf=1';
            if ($month) $pdfLink .= '&month=' . urlencode($month);
            if ($year) $pdfLink .= '&year=' . urlencode($year);
        ?>
        <a href="<?= $pdfLink ?>" class="btn btn-pdf">Download PDF</a>

        <!-- Save payroll (optional) -->
        <!-- Save payroll (optional) -->
<form method="POST" style="display:inline-block; margin-left:8px;">
    <input type="hidden" name="month" value="<?= htmlspecialchars($month) ?>">
    <input type="hidden" name="year" value="<?= htmlspecialchars($year) ?>">
    <input type="hidden" name="basic_salary" value="<?= htmlspecialchars($basic_salary) ?>">
    <button type="submit" name="save_payroll" class="btn btn-save" <?= ($basic_salary === null) ? 'disabled' : '' ?>>Save payroll</button>
</form>

    </div>

    <?php
// Handle save payroll to payrollfinal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_payroll'])) {

    // Prevent duplicates (same user + month + year)
    $check = $conn->prepare("
        SELECT final_id 
        FROM payrollfinal 
        WHERE user_id = ? 
        AND LOWER(month) = LOWER(?) 
        AND year = ?
        LIMIT 1
    ");
    $check->bind_param("isi", $user_id, $month, $year);
    $check->execute();
    $cres = $check->get_result();

    if ($cres->num_rows > 0) {

        echo '<div style="margin-top:12px;color:#a94442;background:#f2dede;
                padding:10px;border-radius:6px">
                Final payroll already exists for this employee for 
                ' . ucfirst($month) . ' ' . $year . '.
              </div>';

    } else {

        // Insert into payrollfinal table
        $insert = $conn->prepare("
            INSERT INTO payrollfinal
            (user_id, employee_name, position, 
            basic_salary, days_present, daily_rate, total_salary,
            nsf_deduction, csg_deduction, net_pay,
            pgrf_employee, nsf_employee, csg_employee,
            month, year)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $insert->bind_param(
            "issdiidddddddsi",
            $user_id,
            $user['full_name'],
            $user['role'],
            $basic_salary,
            $days_present,
            $daily_rate,
            $total_salary,
            $nsf,
            $csg,
            $net_pay,
            $pgrf,
            $nsf_emp,
            $csg_emp,
            $month,
            $year
        );

        if ($insert->execute()) {
            echo '<div style="margin-top:12px;color:#155724;background:#d4edda;
                    padding:10px;border-radius:6px">
                    Final payroll saved successfully for 
                    ' . htmlspecialchars($user['full_name']) . ' (' 
                    . ucfirst($month) . ' ' . $year . ').
                  </div>';
        } else {
            echo '<div style="margin-top:12px;color:#721c24;background:#f8d7da;
                    padding:10px;border-radius:6px">
                    Error saving final payroll: ' . $conn->error . '
                  </div>';
        }

        $insert->close();
    }

    $check->close();
}
?>


</div>

</body>
</html>
