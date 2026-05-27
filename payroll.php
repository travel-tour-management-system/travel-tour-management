<?php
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
$position = isset($_GET['position']) ? trim($_GET['position']) : '';
$att_month = isset($_GET['att_month']) ? trim($_GET['att_month']) : '';
$att_year = isset($_GET['att_year']) ? trim($_GET['att_year']) : '';

$allMonths = ["january","february","march","april","may","june","july","august","september","october","november","december"];

// Get distinct years from attendance
$years = [];
$stmtY = $conn->prepare("SELECT DISTINCT `year` FROM attendance ORDER BY `year` DESC");
$stmtY->execute();
$resY = $stmtY->get_result();
while ($r = $resY->fetch_assoc()) { $years[] = $r['year']; }
$stmtY->close();

// Build query for payroll table
$query = "SELECT u.user_id, u.full_name, u.role,
    (SELECT p.salary FROM payroll p WHERE p.user_id = u.user_id 
         ORDER BY p.year DESC, 
           FIELD(LOWER(p.month),
             'january','february','march','april','may','june','july','august','september','october','november','december'
           ) DESC,
           p.date_processed DESC
         LIMIT 1
    ) AS basic_salary,
    (SELECT a.days_present FROM attendance a WHERE a.user_id = u.user_id AND LOWER(a.month) = LOWER(?) AND a.year = ? LIMIT 1) AS days_present
 FROM users u
 WHERE 1=1";

$params = [];
$types = "";

// Search filter
if ($search !== "") {
    $query .= " AND (u.full_name LIKE ? OR u.username LIKE ? OR u.user_id = ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = is_numeric($search) ? intval($search) : 0;
    $types .= "ssi";
}

// Position filter
if ($position !== "") {
    $query .= " AND u.role = ?";
    $params[] = $position;
    $types .= "s";
}

$query .= " ORDER BY u.full_name ASC";

$finalTypes = "si".$types; // month, year + filters
$finalParams = [$att_month !== "" ? $att_month : '', $att_year !== "" ? intval($att_year) : 0];
$finalParams = array_merge($finalParams, $params);

$stmt = $conn->prepare($query);
if ($stmt === false) die("Prepare failed: " . htmlspecialchars($conn->error));

// Bind params dynamically
if (!empty($finalParams)) {
    $bind_names[] = $finalTypes;
    for ($i=0; $i<count($finalParams); $i++) {
        $bind_name = 'bind'.$i;
        $$bind_name = $finalParams[$i];
        $bind_names[] = &$$bind_name;
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Payroll</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI', Tahoma, Geneva, Verdana,sans-serif;background:#f8f9fa;color:#333;min-height:100vh}
.container{display:flex;min-height:100vh;width:100%}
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


/* Main Content */
.main-content{flex:1;margin-left:260px;padding:30px}
.header{background:white;padding:20px 30px;border-radius:10px;margin-bottom:20px;box-shadow:0 2px 10px rgba(0,0,0,0.05);display:flex;justify-content:space-between;align-items:center}
.header h1{color:#2c3e50;font-size:26px}

.filter-card,.table-card{background:white;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.05);margin-bottom:20px}
.filter-row{display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end}
.filter-group{min-width:160px}
.filter-group label{display:block;margin-bottom:6px;font-weight:600;color:#495057}
.filter-group input,.filter-group select{width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:6px}

.table{width:100%;border-collapse:collapse}
.table th{padding:12px;text-align:left;background:#f8f9fa}
.table td{padding:12px;border-bottom:1px solid #e9ecef}

.btn{padding:8px 12px;border-radius:6px;text-decoration:none;border:none;cursor:pointer}
.btn-primary{background:#3498db;color:#fff}
.btn-secondary{background:#6c757d;color:#fff}
.btn-generate{background:#27ae60;color:#fff}
</style>
</head>
<body>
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

        <div class="nav-item">
            <a href="payments.php">Payments</a>
        </div>

        <div class="nav-item active">
            <a href="payroll.php">Payroll</a>
        </div>

        <div class="nav-item">
            <a href="financial_overview.php">Financial Reports</a>
        </div>
    </nav>
</aside>


    <main class="main-content">
        <header class="header">
            <h1>Payroll — Basic Salary</h1>
            <div class="user-area">
                <div class="user-avatar">AC</div>
            </div>
        </header>

        <div class="filter-card">
            <form method="GET">
                <div class="filter-row">
                    <div class="filter-group">
                        <label>Search by name / username / id</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name, username or ID...">
                    </div>
                    <div class="filter-group">
                        <label>Position / Role</label>
                        <select name="position">
                            <option value="">All Positions</option>
                            <?php
                            $roles=[];
                            $rstmt=$conn->prepare("SELECT DISTINCT role FROM users ORDER BY role ASC");
                            $rstmt->execute();
                            $rr=$rstmt->get_result();
                            while($rw=$rr->fetch_assoc()) $roles[]=$rw['role'];
                            $rstmt->close();
                            foreach($roles as $r): ?>
                                <option value="<?= htmlspecialchars($r) ?>" <?= ($position==$r)?'selected':''?>><?= ucfirst($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Attendance Month</label>
                        <select name="att_month">
                            <option value="">-- select month --</option>
                            <?php foreach($allMonths as $m): ?>
                                <option value="<?= $m ?>" <?= strtolower($att_month)==$m?'selected':''?>><?= ucfirst($m) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Attendance Year</label>
                        <select name="att_year">
                            <option value="">-- select year --</option>
                            <?php foreach($years as $y): ?>
                                <option value="<?= $y ?>" <?= ($att_year==$y)?'selected':'' ?>><?= $y ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:flex;gap:10px;align-items:center">
                        <button type="submit" class="btn btn-primary">Apply</button>
                        <a href="payroll.php" class="btn btn-secondary">Reset</a>
                        <a href="payrollfinal.php" class="btn btn-primary">View Payroll</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-card">
            <h2>Employees — Basic Salary</h2>
            <div style="overflow-x:auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Employee Name</th>
                            <th>Position</th>
                            <th>Basic Salary (Rs)</th>
                            <th>Days Present</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($result->num_rows==0): ?>
                        <tr><td colspan="5" style="text-align:center;color:#666;padding:20px">No employees found. Adjust filters.</td></tr>
                        <?php else: while($row=$result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= ucfirst(htmlspecialchars($row['role'])) ?></td>
                            <td><?= $row['basic_salary']===null?'<span style="color:#888">No salary</span>':'Rs '.number_format((float)$row['basic_salary'],2) ?></td>
                            <td><?= $row['days_present']===null?'<span style="color:#888">N/A</span>':intval($row['days_present']) ?></td>
                            <td>
                                <?php
                                $link="generatepayroll.php?user_id=".urlencode($row['user_id']);
                                if($att_month!=='') $link.="&month=".urlencode($att_month);
                                if($att_year!=='') $link.="&year=".urlencode($att_year);
                                ?>
                                <a href="<?= $link ?>" class="btn btn-generate">Generate Payroll</a>
                            </td>
                        </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
</body>
</html>
