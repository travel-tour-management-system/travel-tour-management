
<?php

// Debug mode
$debug = false; // Set to true to see debug output
if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Database Configuration
$db_host = 'localhost';
$db_name = 'travel_tour_db';
$db_user = 'root';
$db_pass = '';

// Try to connect to database
$conn = null;
$use_db = false;

try {
    // Set connection timeout to avoid hanging
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
    if ($conn->connect_error) {
        throw new Exception($conn->connect_error);
    }
    $use_db = true;
    if ($debug) echo "<!-- DB Connected -->\n";
} catch (Exception $e) {
    $use_db = false;
    error_log('DB Connection Error: ' . $e->getMessage());
    if ($debug) echo "<!-- DB Error: " . htmlspecialchars($e->getMessage()) . " -->\n";
}

// Simple logout handler: redirect to the work/FINAL index when requested
session_start();

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    // Destroy session
    session_unset();
    session_destroy();

    // Redirect to login/home
    header('Location: /intern/');
    exit();
}
// Authentication removed: render dashboard directly and force HR profile to Paul Turner (user_id=4).

// No sample data: dashboard displays only data from the configured database.

// Fetch data from database or use sample data
if ($use_db) {
    // Load Paul Turner (user_id = 4) as the HR profile when possible
    $hr_profile = [
        'name' => 'Paul Turner',
        'email' => 'paul.turner@example.local',
        'department' => 'Human Resources',
        'position' => 'HR Manager',
        'phone' => '',
        'employee_id' => 'U4'
    ];

    if ($use_db) {
        $stmt = $conn->prepare('SELECT user_id, username, full_name, role FROM users WHERE user_id = ? LIMIT 1');
        if ($stmt) {
            $uid = 4;
            $stmt->bind_param('i', $uid);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $row = $res->fetch_assoc()) {
                $hr_profile = [
                    'name' => $row['full_name'] ?? $row['username'],
                    'email' => (filter_var($row['username'], FILTER_VALIDATE_EMAIL) ? $row['username'] : ($row['username'] . '@example.local')),
                    'department' => $row['role'] ?? 'Human Resources',
                    'position' => ucfirst($row['role'] ?? 'Staff'),
                    'phone' => isset($row['phone']) ? $row['phone'] : '',
                    'employee_id' => 'U' . ($row['user_id'] ?? '4')
                ];
            }
            $stmt->close();
        }
    }

    // Fetch employees from `users` and latest salary from `payroll`
    $emp_query = "SELECT u.user_id, u.username, u.full_name, u.role, u.created_at "
               . "FROM users u WHERE u.role <> 'admin' ORDER BY u.full_name";

    $emp_result = $conn->query($emp_query);
    $employees = [];
    if ($emp_result && $emp_result->num_rows > 0) {
        while ($row = $emp_result->fetch_assoc()) {
            // Fetch salary separately to avoid subquery issues
            $salary = 0;
            $salary_query = "SELECT salary FROM payroll WHERE user_id = " . intval($row['user_id']) . " ORDER BY date_processed DESC LIMIT 1";
            $salary_result = $conn->query($salary_query);
            if ($salary_result && $salary_result->num_rows > 0) {
                $salary_row = $salary_result->fetch_assoc();
                $salary = (float)$salary_row['salary'];
            }
            
            $employees[] = [
                'id' => $row['user_id'],
                'name' => $row['full_name'] ?: $row['username'],
                'position' => $row['role'] ?: 'Staff',
                'department' => $row['role'] ?: 'Staff',
                'email' => (filter_var($row['username'], FILTER_VALIDATE_EMAIL) ? $row['username'] : ($row['username'] . '@example.local')),
                'phone' => $row['phone'] ?? '',
                'salary' => $salary,
                'deductions' => 0,
                'join_date' => $row['created_at'] ?? ''
            ];
        }
    } else {
        // If `users` table not present or query failed, do not use sample data — leave empty
        $employees = [];
    }
} else {
    // Database unavailable: show empty state (no sample data)
    $hr_profile = [
        'name' => 'No HR profile available',
        'email' => '',
        'department' => '',
        'position' => '',
        'phone' => '',
        'employee_id' => ''
    ];
    $employees = [];
}


// Get departments
$departments = array_unique(array_column($employees, 'department'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Dashboard — Employee Management System</title>
    <meta name="description" content="Employee management dashboard showing profiles, payroll overview, and employee directory for HR teams." />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fb;
            color: #243240;
            min-height: 100vh;
            padding: 24px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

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

        .main-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .card h2 {
            color: #243240;
            font-size: 20px;
            margin-bottom: 18px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eef2f6;
        }

        .profile-header {
            display: flex;
            align-items: center;
            margin-bottom: 25px;
        }

        .profile-avatar {
            width: 72px;
            height: 72px;
            background: #6c7ae0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 26px;
            font-weight: 700;
            margin-right: 18px;
        }

        .profile-info h3 {
            color: #333;
            font-size: 22px;
            margin-bottom: 5px;
        }

        .profile-info p {
            color: #666;
            font-size: 14px;
        }

        .profile-details {
            display: grid;
            gap: 15px;
        }

        .profile-item {
            display: flex;
            align-items: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .profile-item-label {
            color: #666;
            font-size: 13px;
            font-weight: 600;
            min-width: 120px;
        }

        .profile-item-value {
            color: #333;
            font-size: 14px;
        }

        .search-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }

        .search-box {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid #e6eef6;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.18s;
            background: white;
        }

        .search-box:focus {
            outline: none;
            border-color: #667eea;
        }

        .filter-select {
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            background: white;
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

        .badge {
            padding: 6px 12px;
            border-radius: 18px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            background: #f1f5f9;
            color: #243240;
            border: 1px solid rgba(36,50,64,0.04);
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-header h3 {
            color: #333;
            font-size: 24px;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 28px;
            cursor: pointer;
            color: #999;
            line-height: 1;
        }

        .close-modal:hover {
            color: #333;
        }

        .employee-detail {
            display: grid;
            gap: 20px;
        }

        .detail-group {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .detail-group h4 {
            color: #667eea;
            margin-bottom: 12px;
            font-size: 16px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #666;
            font-weight: 600;
            font-size: 14px;
        }

        .detail-value {
            color: #333;
            font-size: 14px;
        }

        .payroll-summary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
        }

        .payroll-summary h4 {
            margin-bottom: 15px;
            font-size: 18px;
        }

        .payroll-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .payroll-item:last-child {
            border-bottom: none;
            font-size: 18px;
            font-weight: bold;
            padding-top: 15px;
            border-top: 2px solid rgba(255,255,255,0.3);
        }

        /* Layout: Sidebar + Content */
        .layout {
            display: block;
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

        .content {
            margin-left: 270px;
            padding-top: 24px;
        }

        @media (max-width: 1024px) {
            .main-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .search-filter {
                flex-direction: column;
            }
            
            .employee-table {
                font-size: 12px;
            }
            
            .employee-table th,
            .employee-table td {
                padding: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="layout">
            <aside class="sidebar" aria-label="Main navigation">
    <div class="logo">HR Dashboard </div>
    <a href="#" class="active">Dashboard</a>

    <!-- Redirect Employees → client.php -->
    <a href="client.php">Clients</a>

    <a href="employee_management.php">Employees</a>
    <a href="reports.php">Reports</a>
    <a href="attendance.php">Attendance</a>
    
    <a href="logout.php">Logout</a>
    
</aside>

            <div class="content">
                <!-- Header -->
        <div class="header">
            <h1>HR Dashboard — Employee Management</h1>
            <div style="display:flex;gap:12px;align-items:center;">
                <div class="db-status <?php echo $use_db ? 'db-connected' : 'db-disconnected'; ?>" role="status" aria-live="polite">
                    <?php echo $use_db ? 'Database Connected' : 'Database Unavailable'; ?>
                </div>
                <div class="user-menu-dropdown" id="userMenuDropdown" role="menu">
                        <a href="logout.php" role="menuitem">Log Out</a>
                    </div>
            </div>
        </div>

        <!-- Main Grid -->
        <div class="main-grid">
            <!-- HR Profile -->
            <div class="card">
                <h2>HR Profile</h2>
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($hr_profile['name'], 0, 2)); ?>
                    </div>
                    <div class="profile-info">
                        <h3><?php echo htmlspecialchars($hr_profile['name']); ?></h3>
                        <p><?php echo htmlspecialchars($hr_profile['position']); ?></p>
                    </div>
                </div>
                <div class="profile-details">
                    <div class="profile-item">
                        <span class="profile-item-label">Employee ID:</span>
                        <span class="profile-item-value"><?php echo htmlspecialchars($hr_profile['employee_id']); ?></span>
                    </div>
                    <div class="profile-item">
                        <span class="profile-item-label">Department:</span>
                        <span class="profile-item-value"><?php echo htmlspecialchars($hr_profile['department']); ?></span>
                    </div>
                    <div class="profile-item">
                        <span class="profile-item-label">Email:</span>
                        <span class="profile-item-value"><?php echo htmlspecialchars($hr_profile['email']); ?></span>
                    </div>
                    <div class="profile-item">
                        <span class="profile-item-label">Phone:</span>
                        <span class="profile-item-value"><?php echo htmlspecialchars($hr_profile['phone']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Employees Table -->
            <div class="card">
                <h2>Employee Directory & Payroll</h2>
            <div class="search-filter">
                <input type="text" class="search-box" id="searchBox" placeholder="Search employees by name or position" onkeyup="filterEmployees()">
                <select class="filter-select" id="departmentFilter" onchange="filterEmployees()">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo htmlspecialchars($dept); ?>"><?php echo htmlspecialchars($dept); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <table class="employee-table" id="employeeTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Department</th>
                        <th>Salary</th>
                        <th>Net Pay</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): 
                        $net_pay = $emp['salary'] - $emp['deductions'];
                        $dept_class = 'badge-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($emp['department']));
                    ?>
                        <tr class="employee-row" data-name="<?php echo htmlspecialchars($emp['name']); ?>" data-position="<?php echo htmlspecialchars($emp['position']); ?>" data-department="<?php echo htmlspecialchars($emp['department']); ?>">
                            <td><strong><?php echo htmlspecialchars($emp['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($emp['position']); ?></td>
                            <td><span class="badge <?php echo $dept_class; ?>"><?php echo htmlspecialchars($emp['department']); ?></span></td>
                            <td>Rs <?php echo number_format($emp['salary'], 0); ?></td>
                            <td><strong>Rs <?php echo number_format($net_pay, 0); ?></strong></td>
                            <td>
                                <button class="btn btn-primary btn-sm" onclick='viewEmployee(<?php echo json_encode($emp); ?>)'>
                                    View
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
                </div> <!-- .content -->
        </div> <!-- .layout -->
    </div> <!-- .container -->

    <!-- Employee Detail Modal -->
    <div class="modal" id="employeeModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Employee Details</h3>
                <button class="close-modal" onclick="closeModal()">×</button>
            </div>
            <div id="employeeDetailContent"></div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        // Employee data for JavaScript
        const employees = <?php echo json_encode($employees); ?>;

        function filterEmployees() {
            const searchTerm = document.getElementById('searchBox').value.toLowerCase();
            const department = document.getElementById('departmentFilter').value.toLowerCase();
            const rows = document.querySelectorAll('.employee-row');

            rows.forEach(row => {
                const name = row.dataset.name.toLowerCase();
                const position = row.dataset.position.toLowerCase();
                const dept = row.dataset.department.toLowerCase();

                const matchesSearch = name.includes(searchTerm) || position.includes(searchTerm);
                const matchesDepartment = department === '' || dept === department;

                row.style.display = matchesSearch && matchesDepartment ? '' : 'none';
            });
        }

        function viewEmployee(employee) {
            const netPay = employee.salary - employee.deductions;
            
            const content = `
                <div class="employee-detail">
                    <div class="detail-group">
                        <h4>Personal Information</h4>
                        <div class="detail-row">
                            <span class="detail-label">Full Name:</span>
                            <span class="detail-value">${employee.name}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Employee ID:</span>
                            <span class="detail-value">${employee.id}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Phone:</span>
                            <span class="detail-value">${employee.phone}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Join Date:</span>
                            <span class="detail-value">${employee.join_date}</span>
                        </div>
                    </div>

                    <div class="detail-group">
                        <h4>Employment Details</h4>
                        <div class="detail-row">
                            <span class="detail-label">Position:</span>
                            <span class="detail-value">${employee.position}</span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Department:</span>
                            <span class="detail-value">${employee.department}</span>
                        </div>
                    </div>

                    <div class="payroll-summary">
                        <h4>Payroll Information</h4>
                        <div class="payroll-item">
                                        <span>Base Salary:</span>
                                        <span>Rs ${employee.salary.toLocaleString()}</span>
                                    </div>
                        <div class="payroll-item">
                            <span>Deductions:</span>
                            <span>-Rs ${employee.deductions.toLocaleString()}</span>
                        </div>
                        <div class="payroll-item">
                            <span>Net Pay:</span>
                            <span>Rs ${netPay.toLocaleString()}</span>
                        </div>
                    </div>
                </div>
            `;

            document.getElementById('employeeDetailContent').innerHTML = content;
            document.getElementById('employeeModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('employeeModal').classList.remove('active');
        }

        function refreshData() {
            location.reload();
        }

        function exportToExcel() {
            // Prepare data for Excel
            const excelData = employees.map(emp => ({
                'Employee ID': emp.id,
                'Name': emp.name,
                'Position': emp.position,
                'Department': emp.department,
                'Email': emp.email,
                'Phone': emp.phone,
                'Join Date': emp.join_date,
                'Base Salary': emp.salary,
                'Deductions': emp.deductions,
                'Net Pay': emp.salary - emp.deductions
            }));

            // Create workbook and worksheet
            const wb = XLSX.utils.book_new();
            const ws = XLSX.utils.json_to_sheet(excelData);

            // Set column widths
            ws['!cols'] = [
                {wch: 12}, {wch: 20}, {wch: 25}, {wch: 15}, 
                {wch: 30}, {wch: 15}, {wch: 12}, {wch: 12}, {wch: 12}
            ];

            // Add worksheet to workbook
            XLSX.utils.book_append_sheet(wb, ws, 'Employees & Payroll');

            // Generate file name with current date
            const today = new Date().toISOString().split('T')[0];
            const fileName = `Employee_Payroll_Report_${today}.xlsx`;

            // Save file
            XLSX.writeFile(wb, fileName);
        }

        // Close modal when clicking outside
        document.getElementById('employeeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>