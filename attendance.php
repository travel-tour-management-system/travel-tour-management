<?php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

// Check role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'hr')) {
    header("Location: login.php");
    exit();
}

$message = "";

// Get filter values
$selectedUser = isset($_GET['user_id']) ? intval($_GET['user_id']) : '';
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : '';
$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : '';

// Add attendance
if (isset($_POST['add'])) {
    $user_id = intval($_POST['user_id']);
    $month = $_POST['month'];
    $year = intval($_POST['year']);
    $days_present = intval($_POST['days_present']);

    $stmt = $conn->prepare("INSERT INTO attendance (user_id, month, year, days_present) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("issi", $user_id, $month, $year, $days_present);

    if ($stmt->execute()) {
        $message = "Attendance saved successfully!";
    } else {
        $message = "Error saving attendance!";
    }
}

// Fetch all users for dropdown
$users = $conn->query("SELECT user_id, full_name FROM users ORDER BY full_name ASC");

// Build SQL query with filters
$sql = "
    SELECT a.*, u.full_name 
    FROM attendance a 
    JOIN users u ON a.user_id = u.user_id 
    WHERE 1=1
";

$params = [];
$paramTypes = "";

// Add user filter
if (!empty($selectedUser)) {
    $sql .= " AND a.user_id = ?";
    $params[] = $selectedUser;
    $paramTypes .= "i";
}

// Add month filter
if (!empty($selectedMonth)) {
    $sql .= " AND a.month = ?";
    $params[] = $selectedMonth;
    $paramTypes .= "s";
}

// Add year filter
if (!empty($selectedYear)) {
    $sql .= " AND a.year = ?";
    $params[] = $selectedYear;
    $paramTypes .= "i";
}

$sql .= " ORDER BY a.year DESC, FIELD(a.month,'January','February','March','April','May',
    'June','July','August','September','October','November','December')";

// Prepare and execute query
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($paramTypes, ...$params);
}
$stmt->execute();
$attendance_result = $stmt->get_result();
$attendance_list = $attendance_result->fetch_all(MYSQLI_ASSOC);

// Get unique years for filter dropdown
$years_result = $conn->query("SELECT DISTINCT year FROM attendance ORDER BY year DESC");
$years = [];
while ($row = $years_result->fetch_assoc()) {
    $years[] = $row['year'];
}

// Months array
$months = ["January","February","March","April","May","June","July","August",
           "September","October","November","December"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management - HR Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            display: flex;
        }
        
        /* Sidebar Styles */
        
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .content-section {
            padding: 30px;
        }
        
        /* Filter Form Styles */
        .filter-container {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #3498db;
        }
        
        .filter-container h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }
        
        .filter-group select {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
            background: white;
        }
        
        .filter-group select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .filter-actions {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .btn-filter {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 1rem;
        }
        
        .btn-filter:hover {
            background: #2980b9;
        }
        
        .btn-clear {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-clear:hover {
            background: #5a6268;
        }
        
        .active-filters {
            margin-top: 15px;
            padding: 12px 15px;
            background: #e7f5ff;
            border-radius: 4px;
            font-size: 0.9rem;
            border-left: 3px solid #3498db;
        }
        
        .active-filters strong {
            color: #2c3e50;
        }
        
        /* Form Styles */
        .form-container {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #28a745;
        }
        
        .form-container h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.4rem;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }
        
        .form-group select,
        .form-group input {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .btn-primary {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 1rem;
        }
        
        .btn-primary:hover {
            background: #218838;
        }
        
        /* Message Styles */
        .message {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        /* Table Styles */
        .table-container {
            overflow-x: auto;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background-color: #f1f3f9;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #2c3e50;
            border-bottom: 2px solid #dee2e6;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        .actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-edit {
            background: #28a745;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        
        .btn-edit:hover {
            background: #218838;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            padding: 8px 15px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        /* Stats Cards */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            
            .main-content {
                margin-left: 200px;
                padding: 15px;
            }
            
            .header h1 {
                font-size: 1.8rem;
            }
            
            .content-section {
                padding: 15px;
            }
            
            .filter-form,
            .form-row {
                grid-template-columns: 1fr;
            }
            
            th, td {
                padding: 10px;
                font-size: 0.85rem;
            }
            
            .actions {
                flex-direction: column;
                gap: 5px;
            }
            
            .filter-actions {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn-filter, .btn-clear {
                width: 100%;
                text-align: center;
            }
        }
        
        @media (max-width: 576px) {
            .sidebar {
                width: 60px;
            }
            
            .logo {
                font-size: 1.2rem;
                padding: 15px 5px;
            }
            
            .logo:after {
                content: "HR";
            }
            
            .nav-item a span {
                display: none;
            }
            
            .nav-item a {
                padding: 15px;
                text-align: center;
            }
            
            .main-content {
                margin-left: 60px;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebarhr.php'; ?>
    <!-- Sidebar -->
    <aside class="sidebar" aria-label="Main navigation">
        <div class="logo">HR Dashboard</div>
        <nav class="nav-menu">
            <div class="nav-item"><a href="dashboard_hr.php">Dashboard</a></div>
            <div class="nav-item"><a href="client.php">Clients</a></div>
            <div class="nav-item"><a href="employee_management.php">Employees</a></div>
            <div class="nav-item"><a href="#">Reports</a></div>
            <div class="nav-item active"><a href="attendance.php">Attendance</a></div>
            
            <div class="nav-item"><a href="logout.php">Logout</a></div>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>Attendance Management</h1>
                <p>Track and manage employee attendance records</p>
            </div>
            
            <div class="content-section">
                <!-- Message Display -->
                <?php if ($message): ?>
                    <div class="message <?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Attendance Stats -->
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php echo count($attendance_list); ?>
                        </div>
                        <div class="stat-label">Total Records</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php 
                            $unique_employees = [];
                            foreach ($attendance_list as $record) {
                                $unique_employees[$record['user_id']] = true;
                            }
                            echo count($unique_employees);
                            ?>
                        </div>
                        <div class="stat-label">Employees Tracked</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">
                            <?php 
                            $unique_years = [];
                            foreach ($attendance_list as $record) {
                                $unique_years[$record['year']] = true;
                            }
                            echo count($unique_years);
                            ?>
                        </div>
                        <div class="stat-label">Years Covered</div>
                    </div>
                </div>
                
                <!-- Filter Form -->
                <div class="filter-container">
                    <h3>Filter Attendance Records</h3>
                    <form method="GET" action="" class="filter-form">
                        <div class="filter-group">
                            <label for="user_id">Filter by Employee:</label>
                            <select name="user_id" id="user_id">
                                <option value="">All Employees</option>
                                <?php 
                                $users->data_seek(0);
                                while ($u = $users->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $u['user_id']; ?>" 
                                        <?php echo ($selectedUser == $u['user_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($u['full_name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="month">Filter by Month:</label>
                            <select name="month" id="month">
                                <option value="">All Months</option>
                                <?php foreach($months as $m): ?>
                                    <option value="<?php echo $m; ?>" 
                                        <?php echo ($selectedMonth == $m) ? 'selected' : ''; ?>>
                                        <?php echo $m; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="year">Filter by Year:</label>
                            <select name="year" id="year">
                                <option value="">All Years</option>
                                <?php foreach($years as $year_val): ?>
                                    <option value="<?php echo $year_val; ?>" 
                                        <?php echo ($selectedYear == $year_val) ? 'selected' : ''; ?>>
                                        <?php echo $year_val; ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if (!in_array(date('Y'), $years)): ?>
                                    <option value="<?php echo date('Y'); ?>" 
                                        <?php echo ($selectedYear == date('Y')) ? 'selected' : ''; ?>>
                                        <?php echo date('Y'); ?>
                                    </option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </form>
                    
                    <div class="filter-actions">
                        <button type="submit" form="filter-form" class="btn-filter">
                            Apply Filters
                        </button>
                        <?php if (!empty($selectedUser) || !empty($selectedMonth) || !empty($selectedYear)): ?>
                            <a href="attendance.php" class="btn-clear">
                                Clear All Filters
                            </a>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($selectedUser) || !empty($selectedMonth) || !empty($selectedYear)): ?>
                        <div class="active-filters">
                            <strong>Active Filters:</strong>
                            <?php
                            $activeFilters = [];
                            if (!empty($selectedUser)) {
                                $users->data_seek(0);
                                while ($u = $users->fetch_assoc()) {
                                    if ($u['user_id'] == $selectedUser) {
                                        $activeFilters[] = "Employee: " . htmlspecialchars($u['full_name']);
                                        break;
                                    }
                                }
                            }
                            if (!empty($selectedMonth)) {
                                $activeFilters[] = "Month: " . htmlspecialchars($selectedMonth);
                            }
                            if (!empty($selectedYear)) {
                                $activeFilters[] = "Year: " . htmlspecialchars($selectedYear);
                            }
                            echo implode(' • ', $activeFilters);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Add Attendance Form -->
                <div class="form-container">
                    <h3>Add New Attendance Record</h3>
                    <form method="POST">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="add_user_id">Employee:</label>
                                <select name="user_id" id="add_user_id" required>
                                    <?php 
                                    $users->data_seek(0);
                                    while ($u = $users->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $u['user_id']; ?>">
                                            <?php echo htmlspecialchars($u['full_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="add_month">Month:</label>
                                <select name="month" id="add_month" required>
                                    <?php foreach($months as $m): ?>
                                        <option value="<?php echo $m; ?>">
                                            <?php echo $m; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="add_year">Year:</label>
                                <input type="number" name="year" id="add_year" value="<?php echo date('Y'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="add_days_present">Days Present:</label>
                                <input type="number" name="days_present" id="add_days_present" min="0" max="31" required placeholder="0-31">
                            </div>
                        </div>
                        
                        <button type="submit" name="add" class="btn-primary">Save Attendance Record</button>
                    </form>
                </div>
                
                <!-- Attendance List -->
                <div class="table-container">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        Attendance Records 
                        <?php if (!empty($selectedUser) || !empty($selectedMonth) || !empty($selectedYear)): ?>
                            <span style="font-size: 1rem; color: #6c757d; font-weight: normal;">
                                (Filtered Results)
                            </span>
                        <?php endif; ?>
                    </h3>
                    
                    <?php if (count($attendance_list) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Employee Name</th>
                                    <th>Month</th>
                                    <th>Year</th>
                                    <th>Days Present</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_list as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['month']); ?></td>
                                        <td><?php echo htmlspecialchars($row['year']); ?></td>
                                        <td><strong><?php echo $row['days_present']; ?></strong> days</td>
                                        <td>
                                            <div class="actions">
                                                <a href="attendance_edit.php?id=<?php echo $row['attendance_id']; ?>" class="btn-edit">
                                                    Edit
                                                </a>
                                                <a href="attendance_delete.php?id=<?php echo $row['attendance_id']; ?>" 
                                                   class="btn-delete" 
                                                   onclick="return confirm('Are you sure you want to delete this attendance record?')">
                                                    Delete
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div style="text-align: center; padding: 40px; background: #f8f9fa; border-radius: 8px;">
                            <h3 style="color: #6c757d; margin-bottom: 15px;">
                                <?php if (!empty($selectedUser) || !empty($selectedMonth) || !empty($selectedYear)): ?>
                                    No attendance records match your filters
                                <?php else: ?>
                                    No attendance records found
                                <?php endif; ?>
                            </h3>
                            <p style="color: #6c757d; margin-bottom: 20px;">
                                <?php if (!empty($selectedUser) || !empty($selectedMonth) || !empty($selectedYear)): ?>
                                    Try changing your filter criteria or <a href="attendance.php" style="color: #3498db;">clear all filters</a>.
                                <?php else: ?>
                                    Start by adding attendance records using the form above.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Convert filter form to proper form submission
            const filterForm = document.querySelector('.filter-form');
            const filterSubmitBtn = document.querySelector('.btn-filter');
            
            if (filterForm && filterSubmitBtn) {
                filterSubmitBtn.type = 'button';
                filterSubmitBtn.onclick = function() {
                    // Collect all filter values
                    const user_id = document.querySelector('select[name="user_id"]').value;
                    const month = document.querySelector('select[name="month"]').value;
                    const year = document.querySelector('select[name="year"]').value;
                    
                    // Build query string
                    let queryParams = [];
                    if (user_id) queryParams.push('user_id=' + encodeURIComponent(user_id));
                    if (month) queryParams.push('month=' + encodeURIComponent(month));
                    if (year) queryParams.push('year=' + encodeURIComponent(year));
                    
                    // Navigate with filters
                    if (queryParams.length > 0) {
                        window.location.href = 'attendance.php?' + queryParams.join('&');
                    } else {
                        window.location.href = 'attendance.php';
                    }
                };
            }
            
            // Auto-submit year filter when month is selected (optional enhancement)
            const monthSelect = document.querySelector('select[name="month"]');
            const yearSelect = document.querySelector('select[name="year"]');
            
            if (monthSelect && yearSelect && !yearSelect.value) {
                monthSelect.addEventListener('change', function() {
                    if (this.value && !yearSelect.value) {
                        yearSelect.focus();
                    }
                });
            }
        });
    </script>
</body>
</html>