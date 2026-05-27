<?php
// export_final_payroll_csv.php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

// Access control
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'admin')) {
    header("Location: login.php");
    exit();
}

// Filters (same as payrollfinal.php)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$month = isset($_GET['month']) ? trim($_GET['month']) : '';
$year = isset($_GET['year']) ? intval($_GET['year']) : 0;

// Build SQL with filters
$sql = "SELECT final_id, user_id, employee_name, position, basic_salary, days_present,
        daily_rate, total_salary, nsf_deduction, csg_deduction, net_pay,
        pgrf_employee, nsf_employee, csg_employee, month, year, date_generated
        FROM payrollfinal WHERE 1=1";

$params = [];
$types = "";

// search
if ($search !== '') {
    $sql .= " AND (employee_name LIKE ? OR CAST(user_id AS CHAR) LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}
// month
if ($month !== '') {
    $sql .= " AND LOWER(month) = LOWER(?)";
    $params[] = $month;
    $types .= "s";
}
// year
if ($year > 0) {
    $sql .= " AND year = ?";
    $params[] = $year;
    $types .= "i";
}

$sql .= " ORDER BY date_generated DESC, final_id DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) die("Prepare error: " . $conn->error);

if (!empty($params)) {
    $bind[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $b = 'p' . $i;
        $$b = $params[$i];
        $bind[] = &$$b;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind);
}

$stmt->execute();
$res = $stmt->get_result();

// Set headers for download
$filename = "final_payrolls_" . date("Y-m-d_H-i-s") . ".csv";

header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// Open output buffer
$fp = fopen('php://output', 'w');

// UTF-8 BOM for Excel compatibility
fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV Header
$header = [
    "Final ID", "User ID", "Employee Name", "Position", "Basic Salary", "Days Present",
    "Daily Rate", "Total Salary", "NSF Deduction", "CSG Deduction", "Net Pay",
    "PGRF Employee", "NSF Employee", "CSG Employee",
    "Month", "Year", "Date Generated"
];

fputcsv($fp, $header);

// Data rows
while ($r = $res->fetch_assoc()) {
    fputcsv($fp, [
        $r['final_id'],
        $r['user_id'],
        $r['employee_name'],
        $r['position'],
        $r['basic_salary'],
        $r['days_present'],
        $r['daily_rate'],
        $r['total_salary'],
        $r['nsf_deduction'],
        $r['csg_deduction'],
        $r['net_pay'],
        $r['pgrf_employee'],
        $r['nsf_employee'],
        $r['csg_employee'],
        ucfirst($r['month']),
        $r['year'],
        $r['date_generated']
    ]);
}

fclose($fp);
exit;
