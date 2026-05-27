<?php
// payrollfinal.php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

// Access control (accountant/admin)
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'admin')) {
    header("Location: login.php");
    exit();
}

// Filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$month = isset($_GET['month']) ? trim($_GET['month']) : '';
$year = isset($_GET['year']) ? intval($_GET['year']) : 0;

// Prepare years list from payrollfinal for dropdown
$years = [];
$yrStmt = $conn->prepare("SELECT DISTINCT year FROM payrollfinal ORDER BY year DESC");
$yrStmt->execute();
$yrRes = $yrStmt->get_result();
while ($yrRow = $yrRes->fetch_assoc()) {
    $years[] = $yrRow['year'];
}
$yrStmt->close();

// Build query with filters
$sql = "SELECT final_id, user_id, employee_name, position, basic_salary, days_present, total_salary, net_pay, month, year, date_generated 
        FROM payrollfinal WHERE 1=1";
$params = [];
$types = "";

// search by name or user id
if ($search !== '') {
    $sql .= " AND (employee_name LIKE ? OR CAST(user_id AS CHAR) LIKE ?)";
    $params[] = "%" . $search . "%";
    $params[] = "%" . $search . "%";
    $types .= "ss";
}

if ($month !== '') {
    $sql .= " AND LOWER(month) = LOWER(?)";
    $params[] = $month;
    $types .= "s";
}

if ($year > 0) {
    $sql .= " AND year = ?";
    $params[] = $year;
    $types .= "i";
}

$sql .= " ORDER BY date_generated DESC, final_id DESC";
$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: " . htmlspecialchars($conn->error));
}

if (!empty($params)) {
    $bind_names[] = $types;
    for ($i = 0; $i < count($params); $i++) {
        $bind_name = 'bind' . $i;
        $$bind_name = $params[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

$stmt->execute();
$res = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Final Payrolls</title>
<style>
/* Sidebar + layout from payroll.php */
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;background:#f8f9fa;color:#333;min-height:100vh}
.container{display:flex;min-height:100vh;width:100%}
.sidebar{width:250px;height:100vh;background:#343a40;padding-top:20px;position:fixed;left:0;top:0;color:white}
.sidebar .logo{padding:0 20px 30px;font-size:22px;font-weight:bold;text-align:center;border-bottom:1px solid rgba(255,255,255,0.2)}
.nav-menu{margin-top:30px}
.nav-item{padding:15px 25px}
.nav-item a{color:#ddd;text-decoration:none}
.nav-item.active, .nav-item:hover{background:rgba(255,255,255,0.06);border-left:3px solid #3498db}
.main-content{flex:1;margin-left:250px;padding:20px;width:calc(100% - 250px)}
.header{background:white;padding:20px 30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.05);margin-bottom:20px;display:flex;justify-content:space-between;align-items:center}
.card{background:white;padding:16px;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.04);margin-bottom:12px}
.filter-row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.filter-group{min-width:160px}
.filter-group input, .filter-group select{width:100%;padding:8px;border:1px solid #ddd;border-radius:6px}
.table{width:100%;border-collapse:collapse;margin-top:12px}
.table th{background:#fafafa;padding:10px;text-align:left}
.table td{padding:10px;border-bottom:1px solid #eee}
.btn{display:inline-block;padding:8px 12px;border-radius:6px;text-decoration:none;color:#fff;border:none;cursor:pointer}
.btn-primary{background:#3498db}
.btn-success{background:#27ae60}
.btn-secondary{background:#6c757d}
.btn-danger{background:#e74c3c}
.small{font-size:13px;color:#666}
@media(max-width:768px){.main-content{margin-left:0;width:100%}}
</style>
</head>
<body>
<button class="mobile-menu-toggle" id="mobileMenuToggle" style="display:none">☰</button>
<div class="container">
    <aside class="sidebar" id="sidebar">
        <div class="logo">Accountant</div>
        <nav class="nav-menu">
            <div class="nav-item"><a href="dashboard_accountant.php">Dashboard</a></div>
            <div class="nav-item"><a href="invoice.php">Invoices</a></div>
            <div class="nav-item"><a href="expenses.php">Expenses</a></div>
            <div class="nav-item"><a href="payments.php">Payments</a></div>
            <div class="nav-item active"><a href="payroll.php">Payroll</a></div>
            <div class="nav-item"><a href="financial_overview.php">Financial Reports</a></div>
        </nav>
    </aside>
    <main class="main-content">
        <header class="header">
            <h2>Final Payrolls</h2>
            <div style="text-align:right">
                <div style="font-weight:600"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Accountant') ?></div>
                <div style="font-size:13px;color:#666"><?= htmlspecialchars($_SESSION['role'] ?? 'accountant') ?></div>
            </div>
        </header>

        <div class="card">
            <form method="GET" id="filterForm">
                <div class="filter-row">
                    <div class="filter-group">
                        <label class="small">Search (employee name or id)</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or ID...">
                    </div>
                    <div class="filter-group">
                        <label class="small">Month</label>
                        <select name="month">
                            <option value="">All months</option>
                            <?php 
                            $months = ["january","february","march","april","may","june","july","august","september","october","november","december"];
                            foreach ($months as $m): ?>
                                <option value="<?= $m ?>" <?= (strtolower($month) == $m ? 'selected' : '') ?>><?= ucfirst($m) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="small">Year</label>
                        <select name="year">
                            <option value="">All years</option>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= $y ?>" <?= ($year == $y ? 'selected' : '') ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center">
                        <button type="submit" class="btn btn-primary">Apply</button>
                        <a href="payrollfinal.php" class="btn btn-secondary">Reset</a>
                        <?php 
                        $exportLink = 'export_final_payroll_excel.php';
                        $qs = [];
                        if ($search !== '') $qs[] = 'search=' . urlencode($search);
                        if ($month !== '') $qs[] = 'month=' . urlencode($month);
                        if ($year > 0) $qs[] = 'year=' . urlencode($year);
                        if (!empty($qs)) $exportLink .= '?' . implode('&', $qs);
                        ?>
                        <a href="<?= $exportLink ?>" class="btn btn-success">Export to Excel</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="card">
            <table class="table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Position</th>
                        <th>Basic Salary</th>
                        <th>Days</th>
                        <th>Net Pay</th>
                        <th>Month / Year</th>
                        <th>Generated</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($res->num_rows == 0): ?>
                    <tr><td colspan="8" style="text-align:center;color:#666;padding:18px">No final payrolls found.</td></tr>
                <?php else: ?>
                    <?php while ($r = $res->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['employee_name']) ?><br><span class="small">ID: <?= htmlspecialchars($r['user_id']) ?></span></td>
                            <td><?= htmlspecialchars(ucfirst($r['position'])) ?></td>
                            <td><?= 'Rs ' . number_format((float)$r['basic_salary'],2) ?></td>
                            <td><?= intval($r['days_present']) ?></td>
                            <td><?= 'Rs ' . number_format((float)$r['net_pay'],2) ?></td>
                            <td><?= htmlspecialchars(ucfirst($r['month'])) . ' ' . intval($r['year']) ?></td>
                            <td><?= htmlspecialchars($r['date_generated']) ?></td>
                            <td>
                                <a href="viewfinalpayroll.php?final_id=<?= urlencode($r['final_id']) ?>" class="btn btn-primary" style="margin-bottom:6px;display:inline-block">View</a>
                                <a href="regeneratepayrollpdf.php?final_id=<?= urlencode($r['final_id']) ?>" class="btn btn-success" style="display:inline-block">Generate PDF Again</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

<script>
document.getElementById('mobileMenuToggle')?.addEventListener('click', function(){
    document.getElementById('sidebar').classList.toggle('active');
});
</script>

</body>
</html>
