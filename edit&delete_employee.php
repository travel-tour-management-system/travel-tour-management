<?php
session_start();
// Assumes dbconnect.php establishes $mysqli connection as $conn
if (!file_exists(__DIR__ . "/includes/dbconnect.php")) {
    // If dbconnect.php is missing, use direct connection for demonstration
    $db_host = 'localhost';
    $db_name = 'travel_tour_db';
    $db_user = 'root';
    $db_pass = '';
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }
} else {
    // Include the actual connection file
    include_once __DIR__ . "/includes/dbconnect.php";
    $conn = $mysqli;
}


$message = "";
$editing_employee = null; // Variable to hold employee data if we are in edit mode

/* ============================
   HELPER: Get Current Salary for comparison
   ============================ */
function getCurrentSalary($conn, $user_id) {
    $stmt = $conn->prepare("SELECT salary FROM payroll WHERE user_id = ? ORDER BY date_processed DESC LIMIT 1");
    if (!$stmt) return 0;
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $salary = $result->fetch_assoc()['salary'] ?? 0;
    $stmt->close();
    return (float)$salary;
}


/* ============================
   HANDLE FORM SUBMISSION FOR UPDATING EMPLOYEE
   ============================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_employee'])) {
    $user_id = intval($_POST['user_id']);
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $role = trim($_POST['role']);
    $status = intval($_POST['status']);
    $phone = trim($_POST['phone']);
    $salary = floatval($_POST['salary']);

    if (empty($full_name) || empty($username) || empty($role)) {
        $message = "Please fill in all required fields (Name, Username, Role).";
    } else {
        // 1. Check for duplicate username (excluding the current user)
        $check_stmt = $conn->prepare('SELECT user_id FROM users WHERE username = ? AND user_id != ?');
        $check_stmt->bind_param('si', $username, $user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = "Username already exists for another employee.";
        } else {
            $conn->begin_transaction();
            $success = true;

            try {
                // 2. Perform the update on users table (including phone)
                $stmt = $conn->prepare('UPDATE users SET full_name = ?, username = ?, role = ?, status = ?, phone = ? WHERE user_id = ?');
                $stmt->bind_param('sssisi', $full_name, $username, $role, $status, $phone, $user_id);
                if (!$stmt->execute()) {
                    throw new Exception("Error updating user details: " . $stmt->error);
                }
                $stmt->close();

                // 3. If a new password was provided, update it
                if (!empty($_POST['password'])) {
                    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $pwd_stmt = $conn->prepare('UPDATE users SET password = ? WHERE user_id = ?');
                    $pwd_stmt->bind_param('si', $password, $user_id);
                    if (!$pwd_stmt->execute()) {
                        throw new Exception("Error updating password: " . $pwd_stmt->error);
                    }
                    $pwd_stmt->close();
                }
                
                // 4. Update Salary (Insert new record if salary changed)
                $current_salary = getCurrentSalary($conn, $user_id);

                if ($salary > 0 && abs($salary - $current_salary) > 0.01) {
                    $payroll_stmt = $conn->prepare('INSERT INTO payroll (user_id, salary, date_processed) VALUES (?, ?, NOW())');
                    $payroll_stmt->bind_param('id', $user_id, $salary);
                    if (!$payroll_stmt->execute()) {
                        throw new Exception("Error updating payroll: " . $payroll_stmt->error);
                    }
                    $payroll_stmt->close();
                }

                $conn->commit();
                $message = "Employee ID #$user_id updated successfully!";
                // Set to null to return to list view
                $editing_employee = null; 

            } catch (Exception $e) {
                $conn->rollback();
                $message = "Error: " . $e->getMessage();
            }
        }
        $check_stmt->close();
    }
}


/* ============================
   HANDLE GET REQUEST FOR EDITING EMPLOYEE (Fetch all data)
   ============================ */
// This logic block handles fetching data for the edit form, whether from a new GET request or a failed POST submission.
if (isset($_GET["edit"]) || ($editing_employee && $message)) {
    // Use the ID from GET or, if a form submission failed, the one from POST
    $user_id = intval($_GET["edit"] ?? $_POST['user_id']);

    if ($user_id > 0) {
        $stmt = $conn->prepare("
            SELECT u.user_id, u.username, u.full_name, u.role, u.status, u.phone,
                   (SELECT p.salary FROM payroll p WHERE p.user_id = u.user_id ORDER BY p.date_processed DESC LIMIT 1) as salary
            FROM users u
            WHERE u.user_id = ?
        ");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $editing_employee = $result->fetch_assoc();
            $editing_employee['salary'] = (float)($editing_employee['salary'] ?? 0);
            
            // If the message is set (meaning form submission failed),
            // overwrite fetched data with submitted POST data to maintain user input
            if ($message && $_SERVER['REQUEST_METHOD'] === 'POST') {
                $editing_employee['full_name'] = $_POST['full_name'];
                $editing_employee['username'] = $_POST['username'];
                $editing_employee['role'] = $_POST['role'];
                $editing_employee['status'] = $_POST['status'];
                $editing_employee['phone'] = $_POST['phone'];
                $editing_employee['salary'] = $_POST['salary'];
            }

        } else {
            $message = "Employee not found.";
        }
        $stmt->close();
    }
}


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
   FETCH ALL EMPLOYEES (With Filtering/Search)
   ============================ */

$employees = null;
$search_query = trim($_GET['search_query'] ?? '');
$filter_role = trim($_GET['filter_role'] ?? '');

// Only execute search/filter if we are not in edit mode
if (!$editing_employee) {
    $where_clauses = [];
    $params = [];
    $types = '';

    // 1. Search Query (Name, Username, Role)
    if (!empty($search_query)) {
        $where_clauses[] = "(u.full_name LIKE ? OR u.username LIKE ? OR u.role LIKE ?)";
        $like_query = "%" . $search_query . "%";
        $params[] = $like_query;
        $params[] = $like_query;
        $params[] = $like_query;
        $types .= 'sss';
    }

    // 2. Role Filter
    if (!empty($filter_role)) {
        $where_clauses[] = "u.role = ?";
        $params[] = $filter_role;
        $types .= 's';
    }

    $where_sql = '';
    if (!empty($where_clauses)) {
        $where_sql = ' WHERE ' . implode(' AND ', $where_clauses);
    }

    // Final SQL to fetch employee data
    $sql = "
        SELECT u.user_id, u.username, u.full_name, u.role, u.status, u.phone as user_phone,
               d.driver_name, d.phone as driver_phone, d.vehicle
        FROM users u
        LEFT JOIN drivers d ON u.user_id = d.user_id
        " . $where_sql . "
        ORDER BY u.user_id DESC
    ";

    // Use prepared statement to safely execute the query
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $employees = $stmt->get_result();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Employees</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
body{background:#f5f7fa;color:#333;}
.container{display:flex;min-height:100vh;}
.sidebar {width: 250px;height: 100vh;background: #343a40;padding-top: 20px;position: fixed;left: 0;top: 0;color: white;}
.sidebar a {display: block;padding: 12px 20px;text-decoration: none;color: #ddd;font-size: 15px;transition: 0.3s;}
.sidebar a:hover, .sidebar a.active {background: #495057;color: #fff;}
.logo{text-align:center;padding:0 20px 30px;border-bottom:1px solid rgba(255,255,255,0.1);}
.main-content{margin-left:260px;flex:1;padding:30px;}
.header{background:white;padding:20px 30px;border-radius:10px;margin-bottom:30px;
box-shadow:0 2px 10px rgba(0,0,0,0.05);display:flex;justify-content:space-between;align-items:center;}
.header h1{font-size:28px;color:#2c3e50;}
.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,#667eea,#764ba2);color:white;display:flex;justify-content:center;align-items:center;font-weight:bold;}
.card{background:white;padding:20px;border-radius:10px;margin-bottom:20px;
box-shadow:0 2px 10px rgba(0,0,0,0.05);}
.card-title{font-size:20px;margin-bottom:10px;font-weight:600; padding-bottom:10px; border-bottom:1px solid #eee;}
.table{width:100%;border-collapse:collapse;margin-top:10px;}
.table th,.table td{padding:12px;border-bottom:1px solid #eee;text-align:left;}
.table th{background:#f2f4f7;text-transform:uppercase;font-size:12px;color:#555;}
.table tr:hover{background:#fafafa;}
.btn{padding:8px 15px;border:none;border-radius:6px;font-weight:600;cursor:pointer;text-decoration:none; display:inline-block;}
.btn-danger{background:#e74c3c;color:white;}
.btn-primary{background:#3498db;color:white;}
.btn-success{background:#2ecc71;color:white;}
.form-grid {display: grid;grid-template-columns: repeat(2, 1fr);gap: 20px;margin-bottom: 20px;}
.form-group {display: flex;flex-direction: column;}
.form-group label {font-weight: 600;margin-bottom: 5px;color: #555;font-size: 14px;}
.form-group input, .form-group select {padding: 10px;border: 1px solid #ccc;border-radius: 4px;font-size: 14px;}
</style>

</head>
<body>

<div class="container">

    <aside class="sidebar" aria-label="Main navigation">
    <div class="logo">HR Dashboard </div>
    <a href="dashboard_hr.php">Dashboard</a>
    <a href="client.php" >Clients</a>
    <a href="employee_management.php">Add Employees</a>
    <a href="edit&delete_employee.php" class="active">Employees (Edit/Delete)</a>
    <a href="reports.php">Reports</a>
    <a href="attendance.php">Attendance</a>
    <a href="logout.php">Logout</a>
</aside>


    <main class="main-content">

        <header class="header">
            <h1>Employee Management (Edit & Delete)</h1>
        </header>

        <?php if ($message): ?>
            <div class="card" style="background:<?= strpos($message, 'Error') !== false ? '#fef2f2' : '#e8f5e9' ?>; border-left:4px solid <?= strpos($message, 'Error') !== false ? '#e74c3c' : '#2ecc71' ?>; color:<?= strpos($message, 'Error') !== false ? '#7f1d1d' : '#2e7d32' ?>;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="card">
            
            <?php if ($editing_employee): 
                // Determine the default values for the form fields
                $default_full_name = htmlspecialchars($editing_employee['full_name'] ?? '');
                $default_username = htmlspecialchars($editing_employee['username'] ?? '');
                $default_role = htmlspecialchars($editing_employee['role'] ?? '');
                $default_status = htmlspecialchars($editing_employee['status'] ?? '1');
                $default_phone = htmlspecialchars($editing_employee['phone'] ?? '');
                $default_salary = htmlspecialchars($editing_employee['salary'] ?? '');
            ?>
                
                <div class="card-title">Edit Employee: <?= $default_full_name ?> (#<?= htmlspecialchars($editing_employee['user_id']) ?>)</div>
                
                <form method="POST">
                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($editing_employee['user_id']) ?>">
                    <input type="hidden" name="update_employee" value="1">
                    
                    <div class="form-grid">
                        
                        <div class="form-group">
                            <label>Full Name (Required):</label>
                            <input type="text" name="full_name" value="<?= $default_full_name ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Username (Required):</label>
                            <input type="text" name="username" value="<?= $default_username ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Position/Role (Required):</label>
                            <select name="role" required>
                                <option value="">Select a role</option>
                                <?php 
                                $roles = ['Staff', 'Manager', 'Supervisor', 'Accountant', 'HR', 'Sales', 'IT', 'Marketing', 'Operations'];
                                $default_role_lower = strtolower($default_role);
                                
                                foreach ($roles as $role) {
                                    $selected = (strtolower($role) === $default_role_lower) ? 'selected' : '';
                                    echo "<option value=\"$role\" $selected>$role</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Status (0=Inactive, 1=Active):</label>
                            <select name="status" required>
                                <option value="1" <?= $default_status == '1' ? 'selected' : '' ?>>1 (Active)</option>
                                <option value="0" <?= $default_status == '0' ? 'selected' : '' ?>>0 (Inactive)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Phone Number (Mauritian Format: 5XXXXXXX)</label>
                            <input type="tel" name="phone" placeholder="e.g., 57893456" 
                                   pattern="^$|5[0-9]{7}" 
                                   title="Mauritian phone number: 8 digits starting with 5 (or leave blank)" 
                                   value="<?= $default_phone ?>">
                        </div>
                        
                        <div class="form-group">
                            <label>Monthly Salary (Rs) - Current: Rs <?= number_format($editing_employee['salary'] ?? 0, 0) ?></label>
                            <input type="number" name="salary" min="0" step="1" value="<?= $default_salary ?>">
                        </div>
                        
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label>Change Password (leave blank to keep current):</label>
                            <input type="password" name="password" minlength="6">
                        </div>

                    </div>
                    
                    <div style="display:flex; gap:10px; margin-top:20px;">
                        <button type="submit" class="btn btn-success">Save Changes</button>
                        <a href="edit&delete_employee.php" class="btn" style="background:#6c757d; color:white; text-decoration:none;">Cancel</a>
                    </div>
                </form>

            <?php else: // Display the employee list ?>

                <form method="GET" style="margin-bottom: 20px; display: flex; gap: 10px; align-items: center;">
                    <input type="text" name="search_query" placeholder="Search by Name, Username, or Role..." 
                           value="<?= htmlspecialchars($search_query) ?>" 
                           style="padding: 10px; border: 1px solid #ccc; border-radius: 4px; flex-grow: 1;">
                    
                    <select name="filter_role" style="padding: 10px; border: 1px solid #ccc; border-radius: 4px;">
                        <option value="">Filter by Role</option>
                        <?php 
                        $roles = ['Staff', 'Manager', 'Supervisor', 'Accountant', 'HR', 'Sales', 'IT', 'Marketing', 'Operations'];
                        $current_filter = htmlspecialchars($filter_role);
                        foreach ($roles as $role) {
                            $selected = ($role === $current_filter) ? 'selected' : '';
                            echo "<option value=\"$role\" $selected>$role</option>";
                        }
                        ?>
                    </select>
                    
                    <button type="submit" class="btn btn-primary" style="padding: 10px 15px;">Search</button>
                    
                    <?php if (!empty($search_query) || !empty($filter_role)): ?>
                        <a href="edit&delete_employee.php" class="btn" style="background:#dc3545; color:white; padding: 10px 15px;">Reset</a>
                    <?php endif; ?>
                </form>

                <div class="card-title">All Employees (<?= $employees->num_rows ?? 0 ?>)</div>

                <table class="table">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Contact Info</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>

                    <?php if ($employees->num_rows > 0): ?>
                        <?php while ($row = $employees->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row["user_id"] ?></td>
                                <td><?= htmlspecialchars($row["full_name"]) ?></td>
                                <td><?= htmlspecialchars($row["username"]) ?></td>
                                <td><?= ucfirst(htmlspecialchars($row["role"])) ?></td>
                                <td>
                                    <?= $row["status"] == 1 ? '<span style="color:#2ecc71;font-weight:600;">Active (1)</span>' : '<span style="color:#e74c3c;font-weight:600;">Inactive (0)</span>' ?>
                                </td>

                                <td>
                                    <strong>Phone:</strong> <?= htmlspecialchars($row["user_phone"] ?: 'N/A') ?><br>
                                    <?php if ($row["driver_name"]): ?>
                                        <strong>Driver:</strong> <?= htmlspecialchars($row["driver_name"]) ?> (<?= htmlspecialchars($row["vehicle"]) ?>)
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="edit&delete_employee.php?edit=<?= $row['user_id'] ?>"
                                       class="btn btn-primary" style="margin-right:5px; padding:6px 10px;">Edit</a>
                                    
                                    <a onclick="return confirm('Are you sure you want to permanently delete this employee?')"
                                       href="edit&delete_employee.php?delete=<?= $row['user_id'] ?>"
                                       class="btn btn-danger" style="padding:6px 10px;">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 20px;">No employees found matching your criteria.</td>
                        </tr>
                    <?php endif; ?>

                    </tbody>
                </table>

            <?php endif; ?>
        </div>

    </main>
</div>

</body>
</html>