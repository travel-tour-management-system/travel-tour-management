<?php
session_start();
include_once __DIR__ . "/includes/dbconnect.php";
$conn = $mysqli;

$message = "";

/* ============================
   DELETE EMPLOYEE
   ============================ */
if (isset($_GET["delete"])) {
    $user_id = intval($_GET["delete"]);

    // delete from drivers
    $conn->query("DELETE FROM drivers WHERE user_id = $user_id");

    // delete from users
    if ($conn->query("DELETE FROM users WHERE user_id = $user_id")) {
        $message = "Employee deleted successfully!";
    } else {
        $message = "Error deleting employee: " . $conn->error;
    }
}

/* ============================
   FETCH ALL EMPLOYEES
   ============================ */
$employees = $conn->query("
    SELECT users.user_id, username, full_name, role, users.status,
           drivers.driver_name, drivers.phone, drivers.vehicle
    FROM users
    LEFT JOIN drivers ON users.user_id = drivers.user_id
    ORDER BY users.user_id DESC
");
?>
<!DOCTYPE html>
<html>
<head>
<title>Employees</title>

<!-- ADMIN DASHBOARD CSS -->
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
body{background:#f5f7fa;color:#333;}
.container{display:flex;min-height:100vh;}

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

.sidebar h2 {
    text-align: center;
    font-size: 22px;
    margin-bottom: 20px;
    font-weight: bold;
}

.sidebar a {
    display: block;
    padding: 12px 20px;
    text-decoration: none;
    color: #ddd;
    font-size: 15px;
    transition: 0.3s;
}

.sidebar a:hover, 
.sidebar a.active {
    background: #495057;
    color: #fff;
}
.logo{text-align:center;padding:0 20px 30px;border-bottom:1px solid rgba(255,255,255,0.1);}
.logo-icon{font-size:40px;margin-bottom:10px;}
.nav-menu{margin-top:30px;}
.nav-item{padding:15px 25px;cursor:pointer;display:flex;gap:10px;border-left:3px solid transparent;}
.nav-item:hover,.nav-item.active{background:rgba(255,255,255,0.1);border-left-color:#3498db;}
.nav-icon{font-size:20px;width:24px;}

/* Main */
.main-content{margin-left:260px;flex:1;padding:30px;}
.header{background:white;padding:20px 30px;border-radius:10px;margin-bottom:30px;
box-shadow:0 2px 10px rgba(0,0,0,0.05);display:flex;justify-content:space-between;align-items:center;}
.header h1{font-size:28px;color:#2c3e50;}
.user-avatar{width:40px;height:40px;border-radius:50%;
background:linear-gradient(135deg,#667eea,#764ba2);color:white;
display:flex;justify-content:center;align-items:center;font-weight:bold;}

/* Cards */
.card{background:white;padding:20px;border-radius:10px;margin-bottom:20px;
box-shadow:0 2px 10px rgba(0,0,0,0.05);}
.card-title{font-size:20px;margin-bottom:10px;font-weight:600;}

/* Table */
.table{width:100%;border-collapse:collapse;margin-top:10px;}
.table th,.table td{padding:12px;border-bottom:1px solid #eee;text-align:left;}
.table th{background:#f2f4f7;text-transform:uppercase;font-size:12px;color:#555;}
.table tr:hover{background:#fafafa;}

/* Buttons */
.btn{padding:8px 15px;border:none;border-radius:6px;font-weight:600;cursor:pointer;text-decoration:none;}
.btn-danger{background:#e74c3c;color:white;}
.btn-primary{background:#3498db;color:white;}
</style>

</head>
<body>

<div class="container">

    <!-- Sidebar -->
    
<div class="sidebar">
    <h2>admin</h2>
    <a href="dashboard_admin.php">Dashboard</a>
    <a href="tour_admin.php" >Tours</a>
    <a href="booking_admin.php" >Booking</a>
    <a href="client_admin.php">Clients</a>
    <a href="payment.php" >payment</a>
    <a href="employee_management_admin.php"class="active">Employee</a>
    <a href="settings.php">settings</a>
    <a href="logout.php" style="margin-top:20px;">Logout</a>
</div>


    <!-- Main -->
    <main class="main-content">

        <header class="header">
            <h1>Employee Management</h1>
            <div class="user-avatar">AD</div>
        </header>

        <?php if ($message): ?>
            <div class="card" style="background:#e8f5e9;border-left:4px solid #2ecc71;color:#2e7d32;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- EMPLOYEE LIST -->
        <div class="card">
            <div class="card-title">All Employees</div>

            <table class="table">
                <thead>
                    <tr>
                        <th>User ID</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Driver Info</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>

                <?php while ($row = $employees->fetch_assoc()): ?>
                    <tr>
                        <td><?= $row["user_id"] ?></td>
                        <td><?= $row["full_name"] ?></td>
                        <td><?= $row["username"] ?></td>
                        <td><?= ucfirst($row["role"]) ?></td>
                        <td><?= ucfirst($row["status"]) ?></td>

                        <td>
                            <?php if ($row["driver_name"]): ?>
                                <strong><?= $row["driver_name"] ?></strong><br>
                                <?= $row["phone"] ?><br>
                                <?= $row["vehicle"] ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>

                        <td>
                            <a onclick="return confirm('Delete this employee?')"
                               href="delete_employee_admin.php?delete=<?= $row['user_id'] ?>"
                               class="btn btn-danger">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>

                </tbody>
            </table>
        </div>

    </main>
</div>

</body>
</html>
