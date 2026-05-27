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
$attendance = null;

// Get attendance ID from URL
$attendance_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch attendance record
if ($attendance_id > 0) {
    $stmt = $conn->prepare("
        SELECT a.*, u.full_name 
        FROM attendance a 
        JOIN users u ON a.user_id = u.user_id 
        WHERE a.attendance_id = ?
    ");
    $stmt->bind_param("i", $attendance_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $attendance = $result->fetch_assoc();
    
    if (!$attendance) {
        $message = "Attendance record not found!";
    }
}

// Update attendance
if (isset($_POST['update'])) {
    $user_id = intval($_POST['user_id']);
    $month = $_POST['month'];
    $year = intval($_POST['year']);
    $days_present = intval($_POST['days_present']);
    
    $stmt = $conn->prepare("
        UPDATE attendance 
        SET user_id = ?, month = ?, year = ?, days_present = ? 
        WHERE attendance_id = ?
    ");
    $stmt->bind_param("issii", $user_id, $month, $year, $days_present, $attendance_id);
    
    if ($stmt->execute()) {
        $message = "Attendance updated successfully!";
        // Refresh the attendance data
        $stmt = $conn->prepare("
            SELECT a.*, u.full_name 
            FROM attendance a 
            JOIN users u ON a.user_id = u.user_id 
            WHERE a.attendance_id = ?
        ");
        $stmt->bind_param("i", $attendance_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $attendance = $result->fetch_assoc();
    } else {
        $message = "Error updating attendance!";
    }
}

// Fetch all users
$users = $conn->query("SELECT user_id, full_name FROM users ORDER BY full_name ASC");

// Months array
$months = ["January","February","March","April","May","June","July","August",
           "September","October","November","December"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Attendance - HR Dashboard</title>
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
        
        .sidebar a {
            display: block;
            padding: 12px 20px;
            text-decoration: none;
            color: #ddd;
            transition: .3s;
        }
        
        .sidebar a:hover, .sidebar a.active {
            background: #495057;
            color: white;
        }
        
        .logo {
            text-align: center;
            padding: 20px;
            color: white;
            font-size: 1.8rem;
            font-weight: bold;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }
        
        .nav-menu {
            padding: 0 15px;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-item a {
            display: block;
            padding: 15px 20px;
            color: #ecf0f1;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .nav-item a:hover {
            background: #34495e;
            color: white;
            border-left: 3px solid #3498db;
        }
        
        .nav-item.active a {
            background: #34495e;
            color: white;
            border-left: 3px solid #3498db;
        }
        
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
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .content-section {
            padding: 30px;
        }
        
        /* Form Styles */
        .form-container {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        
        .form-container h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #495057;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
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
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            flex: 1;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            font-size: 1rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            flex: 1;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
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
        
        .message.info {
            background: #e7f5ff;
            color: #0066cc;
            border-left: 4px solid #3498db;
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
                padding: 20px;
            }
            
            .btn-group {
                flex-direction: column;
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
    <!-- Sidebar -->
    <aside class="sidebar" aria-label="Main navigation">
        <div class="logo">HR Dashboard</div>
        <nav class="nav-menu">
            <div class="nav-item"><a href="dashboard_hr.php">Dashboard</a></div>
            <div class="nav-item"><a href="client.php">Clients</a></div>
            <div class="nav-item"><a href="employee_management.php">Employees</a></div>
            <div class="nav-item"><a href="#">Reports</a></div>
            <div class="nav-item"><a href="attendance.php">Attendance</a></div>
            
            <div class="nav-item"><a href="logout.php">Logout</a></div>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>Edit Attendance Record</h1>
                <p>Update employee attendance information</p>
            </div>
            
            <div class="content-section">
                <!-- Message Display -->
                <?php if ($message): ?>
                    <div class="message <?php 
                        echo strpos($message, 'successfully') !== false ? 'success' : 
                            (strpos($message, 'Error') !== false ? 'error' : 'info');
                    ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($attendance): ?>
                    <div class="form-container">
                        <h3>Editing Record for: <?php echo htmlspecialchars($attendance['full_name']); ?></h3>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label for="user_id">Employee:</label>
                                <select name="user_id" id="user_id" required>
                                    <?php 
                                    $users->data_seek(0);
                                    while ($u = $users->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $u['user_id']; ?>" 
                                            <?php echo $u['user_id'] == $attendance['user_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($u['full_name']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="month">Month:</label>
                                <select name="month" id="month" required>
                                    <?php foreach($months as $m): ?>
                                        <option value="<?php echo $m; ?>" 
                                            <?php echo $m == $attendance['month'] ? 'selected' : ''; ?>>
                                            <?php echo $m; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="year">Year:</label>
                                <input type="number" name="year" id="year" 
                                    value="<?php echo htmlspecialchars($attendance['year']); ?>" 
                                    required min="2000" max="2100">
                            </div>
                            
                            <div class="form-group">
                                <label for="days_present">Days Present:</label>
                                <input type="number" name="days_present" id="days_present" 
                                    value="<?php echo htmlspecialchars($attendance['days_present']); ?>" 
                                    min="0" max="31" required placeholder="0-31">
                            </div>
                            
                            <div class="btn-group">
                                <button type="submit" name="update" class="btn-primary">
                                    Update Attendance
                                </button>
                                <a href="attendance.php" class="btn-secondary">
                                    Cancel & Return
                                </a>
                            </div>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="message error">
                        <p>Attendance record not found or invalid ID provided.</p>
                        <p style="margin-top: 10px;">
                            <a href="attendance.php" class="btn-secondary" style="display: inline-block;">
                                Return to Attendance List
                            </a>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>