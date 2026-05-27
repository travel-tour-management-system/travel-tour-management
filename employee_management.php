<?php
// Database Configuration
$db_host = 'localhost';
$db_name = 'travel_tour_db';
$db_user = 'root';
$db_pass = '';

// Try to connect to database
$conn = null;
$use_db = false;
$message = '';
$message_type = '';

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
    $use_db = true;
} catch (Exception $e) {
    $use_db = false;
    $message = 'Database connection failed. Cannot add employees.';
    $message_type = 'error';
}

// Ensure phone column exists
$has_phone_col = false;
if ($use_db) {
    $colRes = $conn->query("SHOW COLUMNS FROM users LIKE 'phone'");
    if ($colRes && $colRes->num_rows > 0) {
        $has_phone_col = true;
    } else {
        try {
            $conn->query("ALTER TABLE users ADD COLUMN phone VARCHAR(50) NULL");
            if ($conn->errno === 0) {
                $has_phone_col = true;
            }
        } catch (Exception $ex) {}
    }
}

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    header('Location: /work/FINAL/');
    exit;
}

// Handle form submission for ADDING employee
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee']) && $use_db) {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $role = trim($_POST['role']);
    $phone = trim($_POST['phone']);
    $salary = floatval($_POST['salary']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (empty($full_name) || empty($username) || empty($role) || empty($_POST['password'])) {
        $message = 'Please fill in all required fields (Name, Username, Role, Password).';
        $message_type = 'error';
    } else {

        $check_stmt = $conn->prepare('SELECT user_id FROM users WHERE username = ?');
        $check_stmt->bind_param('s', $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $message = 'Username already exists. Please choose a different username.';
            $message_type = 'error';
        } else {
            // Include status = 1 (active) for new users
            if ($has_phone_col) {
                // Assuming `status` column exists for new users (status=1 for active)
                $stmt = $conn->prepare('INSERT INTO users (username, password, full_name, role, phone, status, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW())');
                $stmt->bind_param('sssss', $username, $password, $full_name, $role, $phone);
            } else {
                $stmt = $conn->prepare('INSERT INTO users (username, password, full_name, role, status, created_at) VALUES (?, ?, ?, ?, 1, NOW())');
                $stmt->bind_param('ssss', $username, $password, $full_name, $role);
            }

            if ($stmt) {
                if ($stmt->execute()) {
                    $new_user_id = $conn->insert_id;

                    if ($salary > 0) {
                        $payroll_stmt = $conn->prepare('INSERT INTO payroll (user_id, salary, date_processed) VALUES (?, ?, NOW())');
                        $payroll_stmt->bind_param('id', $new_user_id, $salary);
                        $payroll_stmt->execute();
                        $payroll_stmt->close();
                    }

                    if (!empty($phone)) {
                        $drvCols = [];
                        $drvRes = $conn->query("SHOW COLUMNS FROM drivers");
                        if ($drvRes && $drvRes->num_rows > 0) {
                            while ($c = $drvRes->fetch_assoc()) {
                                $drvCols[] = $c['Field'];
                            }
                        }

                        if (in_array('user_id', $drvCols) && in_array('phone', $drvCols)) {
                            if (in_array('created_at', $drvCols)) {
                                $drvStmt = $conn->prepare('INSERT INTO drivers (user_id, phone, created_at) VALUES (?, ?, NOW())');
                            } else {
                                $drvStmt = $conn->prepare('INSERT INTO drivers (user_id, phone) VALUES (?, ?)');
                            }

                            if ($drvStmt) {
                                $drvStmt->bind_param('is', $new_user_id, $phone);
                                $drvStmt->execute();
                                $drvStmt->close();
                            }
                        }
                    }

                    $message = 'Employee added successfully!';
                    $message_type = 'success';

                    // Clear POST data except for filter data (if any)
                    $filter_data = [];
                    foreach (['filter_date_start', 'filter_date_end', 'filter_salary_min', 'filter_salary_max', 'filter_status'] as $key) {
                        if (isset($_POST[$key])) {
                            $filter_data[$key] = $_POST[$key];
                        }
                    }
                    $_POST = $filter_data; 
                    
                } else {
                    $message = 'Error adding employee: ' . $stmt->error;
                    $message_type = 'error';
                }
                $stmt->close();
            } else {
                $message = 'Error preparing user insert statement: ' . $conn->error;
                $message_type = 'error';
            }
        }
        $check_stmt->close();
    }
}

// --- FILTER HANDLING ---
$date_start = $_POST['filter_date_start'] ?? '';
$date_end = $_POST['filter_date_end'] ?? '';
$salary_min = floatval($_POST['filter_salary_min'] ?? 0);
$salary_max = floatval($_POST['filter_salary_max'] ?? 0);
$filter_status = $_POST['filter_status'] ?? 'all'; // NEW: Status filter

// MODIFIED: Removed 'u.status = 1' to show all non-admin employees (active/inactive)
$where_clauses = ["u.role <> 'admin'"]; // Base filters

if (!empty($date_start)) {
    // Check if valid date format for database
    if (DateTime::createFromFormat('Y-m-d', $date_start) !== false) {
        $where_clauses[] = "DATE(u.created_at) >= '$date_start'";
    }
}

if (!empty($date_end)) {
    if (DateTime::createFromFormat('Y-m-d', $date_end) !== false) {
        $where_clauses[] = "DATE(u.created_at) <= '$date_end'";
    }
}

// Build the payroll subquery for salary filtering
$salary_subquery = "(SELECT p.salary FROM payroll p WHERE p.user_id = u.user_id ORDER BY p.date_processed DESC LIMIT 1)";

if ($salary_min > 0) {
    $where_clauses[] = "$salary_subquery >= $salary_min";
}

if ($salary_max > 0 && $salary_max >= $salary_min) {
    $where_clauses[] = "$salary_subquery <= $salary_max";
}

// NEW: Add Status Filter to WHERE clauses
if ($filter_status !== 'all' && ($filter_status === '0' || $filter_status === '1')) {
    // Escaping the status value is critical for security
    $status_value = $conn->real_escape_string($filter_status);
    $where_clauses[] = "u.status = {$status_value}";
}

$where_sql = count($where_clauses) > 0 ? ' WHERE ' . implode(' AND ', $where_clauses) : '';

// Fetch employees - MODIFIED TO INCLUDE u.status
$employees = [];
if ($use_db) {
    $emp_query = "SELECT u.user_id, u.username, u.full_name, u.role, u.phone, u.created_at, u.status,
    $salary_subquery AS salary
    FROM users u
    $where_sql 
    ORDER BY u.created_at DESC";

    $emp_result = $conn->query($emp_query);
    if ($emp_result && $emp_result->num_rows > 0) {
        while ($row = $emp_result->fetch_assoc()) {
            // Format phone number for display (add +230 prefix for Mauritian numbers)
            $phone_display = $row['phone'] ?? '';
            if ($phone_display && !empty($phone_display)) {
                // If it's a Mauritian number (starts with 5), format it nicely
                if (preg_match('/^5/', $phone_display)) {
                    // Remove any existing formatting
                    $clean_phone = preg_replace('/[^0-9]/', '', $phone_display);
                    // Format as +230 XXXXXXXX
                    $phone_display = '+230 ' . $clean_phone;
                }
            }
            
            $employees[] = [
                'id' => $row['user_id'],
                'name' => $row['full_name'] ?: $row['username'],
                'username' => $row['username'],
                'position' => $row['role'] ?: 'Staff',
                'phone' => $phone_display, // Use formatted phone
                'salary' => $row['salary'] !== null ? (float)$row['salary'] : 0,
                'join_date' => $row['created_at'] ?? '',
                'status' => $row['status'] // ADDED status
            ];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employee Management - Add Employees</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f5f7fb;
    color: #243240;
    min-height: 100vh;
    padding: 24px;
}

/* ★★★ CENTERING FIX ★★★ */
.container {
    max-width: 1400px;
    margin: 0 auto;
    padding-left: 260px; /* space for sidebar */
    display: flex;
    justify-content: center; /* center content */
}

.layout {
    display: flex;
    gap: 24px;
    justify-content: center;
    width: 100%;
}

.content {
    flex: 1;
    max-width: 900px; /* centered readable width */
    margin: 0 auto;
}
/* ★★★ END FIX ★★★ */


.header {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    color: #243240;
    font-size: 26px;
    font-weight: 700;
}

.db-status {
    padding: 8px 16px;
    border-radius: 16px;
    font-size: 13px;
    font-weight: 600;
    border: 1px solid rgba(36,50,64,0.06);
}

.db-connected {
    background: #e9f7ef;
    color: #14532d;
}

.db-disconnected {
    background: #fff7ed;
    color: #7c4a00;
}

.card {
    background: white;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    margin-bottom: 25px;
}

.card h2 {
    color: #243240;
    font-size: 20px;
    margin-bottom: 18px;
    padding-bottom: 12px;
    border-bottom: 1px solid #eef2f6;
}

.btn {
    padding: 10px 18px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.18s ease-in-out;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-sm { padding:8px 12px; font-size:12px; }

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
}

.btn-success {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    color: white;
}

.btn-danger {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}

.btn-warning {
    background: linear-gradient(135deg, #f6d365 0%, #fda085 100%);
    color: #243240;
    font-weight: 600;
}

.btn-warning:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 20px rgba(246, 211, 101, 0.4);
}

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

.sidebar h2,
.sidebar .logo {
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

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    color: #333;
    font-weight: 600;
    margin-bottom: 8px;
    font-size: 14px;
}

.form-group label .required {
    color: #f5576c;
}

.form-group input,
.form-group select {
    padding: 12px 16px;
    border: 2px solid #e6eef6;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.18s;
    background: white;
    font-family: inherit;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #e9f7ef;
    color: #14532d;
    border: 1px solid #43e97b;
}

.alert-error {
    background: #fef2f2;
    color: #7f1d1d;
    border: 1px solid #f5576c;
}

.employee-list {
    margin-top: 30px;
}

/* Style for the filtering sections */
.filter-controls {
    display: flex;
    flex-direction: column;
    gap: 45px; /* INCREASED SPACING: Search vs. Filters */
    margin-bottom: 20px;
    padding: 15px;
    border: 1px solid #eef2f6;
    border-radius: 10px;
    background: #f8f9fa;
}

.filter-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px; /* DECREASED SPACING: Between Filter Elements */
}

/* Style for the text search */
.filter-text-search {
    position: relative;
    grid-column: 1 / -1; /* full width */
}

.filter-text-search input {
    width: 100%;
    padding: 10px 15px 10px 40px; /* Extra padding for icon */
    border: 2px solid #e6eef6;
    border-radius: 8px;
    font-size: 14px;
    transition: all 0.18s;
}

.filter-text-search input:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
}

/* Simple icon/text for search visual */
.filter-text-search:before {
    content: "🔎";
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
    font-size: 16px;
    pointer-events: none;
}

/* Style for range inputs */
.filter-group {
    display: flex;
    flex-direction: column;
}

.filter-group label {
    font-size: 13px;
    font-weight: 600;
    color: #555;
    margin-bottom: 5px;
}

.filter-group input[type="date"],
.filter-group input[type="number"],
.filter-group select { /* ADDED select */
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    /* Ensure select also inherits proper styling */
}

.filter-group button {
    margin-top: 0;
    height: 40px;
}

.employee-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.employee-table th {
    background: #f8f9fa;
    padding: 15px;
    text-align: left;
    font-weight: 600;
    color: #333;
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.employee-table td {
    padding: 15px;
    border-bottom: 1px solid #f0f0f0;
    color: #666;
    font-size: 14px;
}

.employee-table tr:hover {
    background: #f8f9fa;
}

.employee-table tbody tr.hide-row {
    display: none;
}

.badge {
    padding: 6px 12px;
    border-radius: 18px;
    font-size: 12px;
    font-weight: 600;
    background: #f1f5f9;
    color: #243240;
    border: 1px solid rgba(36,50,64,0.04);
}

/* NEW: Status badge styles */
.badge.status-1 {
    background: #d4edda; /* Light green */
    color: #155724; /* Dark green */
}

.badge.status-0 {
    background: #f8d7da; /* Light red */
    color: #721c24; /* Dark red */
}

.phone-number {
    font-family: monospace;
    background: #f8f9fa;
    padding: 4px 8px;
    border-radius: 4px;
    border: 1px solid #e9ecef;
}

/* ★★★ RESPONSIVE FIXES ★★★ */
@media (max-width: 1024px) {
    .container { padding-left: 0; }
    .layout { flex-direction: column; }
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }
    .form-grid { grid-template-columns: 1fr; }
    .filter-row { grid-template-columns: repeat(2, 1fr); }
    /* Ensure the button group takes full width and is centered on tablet/mobile */
    /* Adjusting to 2-column on tablet, placing status filter in column 1, buttons in column 2 */
    .filter-row .filter-group:nth-child(5) { 
        grid-column: 1 / 2;
    }
    .filter-row .filter-group:nth-child(6) { 
        grid-column: 2 / 3;
        justify-content: flex-end; 
    }
}

@media (max-width: 768px) {
    .header {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .header-controls {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
    }

    .filter-row { grid-template-columns: 1fr; }
    .filter-group button { margin-top: 10px; }
    
    /* On smallest screens, all filters stack. Status filter is row 5, buttons are row 6, full width. */
    .filter-row .filter-group:nth-child(5) { 
        grid-column: 1 / -1; 
        justify-content: flex-start; 
    }
    .filter-row .filter-group:nth-child(6) { 
        grid-column: 1 / -1;
        justify-content: center; 
    } 

    .employee-table { font-size: 12px; }

    .employee-table th,
    .employee-table td {
        padding: 10px;
    }

    .content {
        max-width: 100%;
        padding: 0 15px;  
    }
}
/* ★★★ END RESPONSIVE FIXES ★★★ */

</style>
</head>

<body>

<div class="container">
    <aside class="sidebar" aria-label="Main navigation">
    <div class="logo">HR Dashboard </div>
    <a href="dashboard_hr.php">Dashboard</a>

    <a href="client.php" >Clients</a>

    <a href="employee_management.php" class="active">Employees</a>
    <a href="reports.php">Reports</a>
    <a href="attendance.php">Attendance</a>
    <a href="logout.php">Logout</a>
</aside>

        <div class="content">

            <div class="header">
                <h1>Employee Management</h1>
                <div class="header-controls" style="display:flex;gap:12px;align-items:center;">
                    <div class="db-status <?= $use_db ? 'db-connected' : 'db-disconnected' ?>">
                        <?= $use_db ? 'Database Connected' : 'Database Unavailable' ?>
                    </div>

                    <a href="edit&delete_employee.php">
                        <button class="btn btn-warning btn-sm">
                            ✏ Edit or Delete Employees
                        </button>
                    </a>
                </div>
            </div>

            <?php if (!empty($message)): ?>
            <div class="alert alert-<?= $message_type ?>">
                <?= $message_type === 'success' ? '✓' : '⚠' ?>
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

            <div class="card">
                <h2>Add New Employee</h2>

                <form method="POST">

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Full Name <span class="required">*</span></label>
                            <input type="text" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Username/Email <span class="required">*</span></label>
                            <input type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Position/Role <span class="required">*</span></label>
                            <select name="role" required>
                                <option value="">Select a role</option>
                                <?php 
                                $selected_role = $_POST['role'] ?? '';
                                $roles = ['Staff', 'Manager', 'Supervisor', 'Accountant', 'HR', 'Sales', 'IT', 'Marketing', 'Operations'];
                                foreach ($roles as $role_option) {
                                    $selected = ($role_option === $selected_role) ? 'selected' : '';
                                    echo "<option value=\"$role_option\" $selected>$role_option</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Phone Number (Mauritian Format: 5XXXXXXX)</label>
                            <input type="tel" name="phone" placeholder="e.g., 57893456" pattern="5[0-9]{7}" 
                                   title="Mauritian phone number: 8 digits starting with 5" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Monthly Salary (Rs)</label>
                            <input type="number" name="salary" value="<?= htmlspecialchars($_POST['salary'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Password <span class="required">*</span></label>
                            <input type="password" name="password" required minlength="6">
                        </div>

                    </div>

                    <div style="display:flex;gap:12px;margin-top:10px;">
                        <button type="submit" name="add_employee" class="btn btn-success" <?= !$use_db ? 'disabled' : '' ?>>
                            ✓ Add Employee
                        </button>
                        <button type="reset" class="btn btn-danger">✕ Clear Form</button>
                        <a href="dashboard_hr.php"><button type="button" class="btn btn-primary">← Back to Dashboard</button></a>
                    </div>

                </form>
            </div>

            <div class="card employee-list">
                <h2>Employees (<?= count($employees) ?>)</h2> <div class="filter-controls">
                    <form method="POST" id="filterForm">
                        <div class="filter-text-search">
                            <input type="text" id="employeeFilter" placeholder="Live search by Name, Username, or Position...">
                        </div>

                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="filter_date_start">Join Date From</label>
                                <input type="date" name="filter_date_start" id="filter_date_start" value="<?= htmlspecialchars($date_start) ?>">
                            </div>
                            <div class="filter-group">
                                <label for="filter_date_end">Join Date To</label>
                                <input type="date" name="filter_date_end" id="filter_date_end" value="<?= htmlspecialchars($date_end) ?>">
                            </div>

                            <div class="filter-group">
                                <label for="filter_salary_min">Min Salary (Rs)</label>
                                <input type="number" name="filter_salary_min" id="filter_salary_min" min="0" value="<?= htmlspecialchars($salary_min > 0 ? $salary_min : '') ?>">
                            </div>
                            <div class="filter-group">
                                <label for="filter_salary_max">Max Salary (Rs)</label>
                                <input type="number" name="filter_salary_max" id="filter_salary_max" min="0" value="<?= htmlspecialchars($salary_max > 0 ? $salary_max : '') ?>">
                            </div>

                            <div class="filter-group">
                                <label for="filter_status">Employee Status</label>
                                <select name="filter_status" id="filter_status">
                                    <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All</option>
                                    <option value="1" <?= $filter_status === '1' ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= $filter_status === '0' ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="filter-group" style="grid-column: 3 / -1; display:flex; gap:10px; justify-content: flex-end; align-self: end;">
                                <button type="submit" class="btn btn-primary">
                                    Apply Date/Salary Filter
                                </button>
                                <button type="button" class="btn btn-danger" onclick="resetFilters()">
                                    Clear Filters
                                </button>
                            </div>
                        </div>
                    </form>
                </div>


                <?php if (empty($employees)): ?>
                <p id="no-employees" style="text-align:center;color:#666;padding:40px 0;">
                    <?php if (empty($where_sql)): ?>
                        No employees found in the system.
                    <?php else: ?>
                        No employees match the applied filters.
                    <?php endif; ?>
                </p>
                <?php else: ?>
                <table class="employee-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Position</th>
                            <th>Phone Number (Mauritian)</th>
                            <th>Salary</th>
                            <th>Join Date</th>
                            <th>Status</th> </tr>
                    </thead>

                    <tbody id="employeeTableBody">
                        <?php foreach ($employees as $emp): ?>
                        <tr class="employee-row">
                            <td><strong>#<?= htmlspecialchars($emp['id']) ?></strong></td>
                            <td><strong><?= htmlspecialchars($emp['name']) ?></strong></td>
                            <td><?= htmlspecialchars($emp['username']) ?></td>
                            <td><span class="badge"><?= htmlspecialchars($emp['position']) ?></span></td>
                            <td>
                                <?php if (!empty($emp['phone'])): ?>
                                    <span class="phone-number"><?= htmlspecialchars($emp['phone']) ?></span>
                                <?php else: ?>
                                    <span style="color:#999;">Not provided</span>
                                <?php endif; ?>
                            </td>
                            <td>Rs <?= number_format($emp['salary'], 0) ?></td>
                            <td><?= date('M d, Y', strtotime($emp['join_date'])) ?></td>
                            <td>
                                <span class="badge status-<?= htmlspecialchars($emp['status']) ?>">
                                    <?= htmlspecialchars($emp['status']) == 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>

            </div>

        </div>
    </div>
</div>

<script>
// Password and Phone Validation on Employee Add Form
document.querySelector('form[name="add_employee_form"]')?.addEventListener('submit', function(e) {
    const password = document.querySelector('input[name="password"]')?.value;
    if (password && password.length < 6) {
        e.preventDefault();
        alert('Password must be at least 6 characters long.');
    }
    
    // Optional: Validate Mauritian phone number format
    const phone = document.querySelector('input[name="phone"]')?.value;
    if (phone && phone.trim() !== '') {
        const phoneRegex = /^5[0-9]{7}$/;
        const cleanPhone = phone.replace(/[^0-9]/g, '');
        if (!phoneRegex.test(cleanPhone)) {
            e.preventDefault();
            alert('Please enter a valid Mauritian phone number (8 digits starting with 5, e.g., 57893456).');
        }
    }
});


// New JavaScript for Live Text Search/Filter
document.getElementById('employeeFilter')?.addEventListener('keyup', function() {
    const filter = this.value.toUpperCase();
    const rows = document.getElementById('employeeTableBody')?.getElementsByClassName('employee-row');
    const noEmployeesMsg = document.getElementById('no-employees');
    let visibleRowCount = 0;

    if (rows) {
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            // Columns 1 (Name), 2 (Username), and 3 (Position/Badge) are checked
            const name = row.cells[1].textContent.toUpperCase();
            const username = row.cells[2].textContent.toUpperCase();
            const position = row.cells[3].textContent.toUpperCase();

            if (name.includes(filter) || username.includes(filter) || position.includes(filter)) {
                row.classList.remove('hide-row');
                visibleRowCount++;
            } else {
                row.classList.add('hide-row');
            }
        }
    }
    
    // Show/hide "No employees found" message during search
    if (noEmployeesMsg) {
        if (visibleRowCount === 0 && rows && rows.length > 0) {
            noEmployeesMsg.textContent = 'No employees match the text search.';
            noEmployeesMsg.style.display = 'block';
        } else if (rows && rows.length > 0) {
             noEmployeesMsg.style.display = 'none';
        }
    }
});


// Function to clear date and salary filters and re-submit the form
function resetFilters() {
    document.getElementById('filter_date_start').value = '';
    document.getElementById('filter_date_end').value = '';
    document.getElementById('filter_salary_min').value = '';
    document.getElementById('filter_salary_max').value = '';
    // NEW: Reset status filter to 'all'
    document.getElementById('filter_status').value = 'all';
    
    // Submit the form to re-fetch all employees without server-side filters
    document.getElementById('filterForm').submit();
}
</script>

</body>
</html>