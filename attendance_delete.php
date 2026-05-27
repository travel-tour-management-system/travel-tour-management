<?php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

// Check role
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'hr')) {
    header("Location: login.php");
    exit();
}

// Get attendance ID from URL
$attendance_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch attendance record
$attendance = null;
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
}

// Handle deletion
$deleted = false;
if ($attendance && isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
    $stmt = $conn->prepare("DELETE FROM attendance WHERE attendance_id = ?");
    $stmt->bind_param("i", $attendance_id);
    
    if ($stmt->execute()) {
        $deleted = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Attendance - HR Dashboard</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            background-color: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
        }
        
        .header {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .header p {
            font-size: 0.95rem;
            opacity: 0.9;
        }
        
        .content {
            padding: 40px;
        }
        
        /* Success State */
        .success-state {
            text-align: center;
            padding: 20px 0;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: #28a745;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 25px;
        }
        
        .success-state h2 {
            color: #28a745;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }
        
        .success-state p {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }
        
        /* Confirmation State */
        .confirmation-state {
            text-align: center;
        }
        
        .warning-icon {
            width: 80px;
            height: 80px;
            background: #fff3cd;
            color: #856404;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 25px;
            border: 3px solid #ffc107;
        }
        
        .confirmation-state h2 {
            color: #dc3545;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }
        
        .confirmation-state p {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        /* Record Details */
        .record-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin: 25px 0;
            text-align: left;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: #6c757d;
            font-weight: 500;
        }
        
        .detail-value {
            color: #495057;
            font-weight: 600;
        }
        
        /* Button Styles */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 14px 28px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 1rem;
            text-decoration: none;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            flex: 1;
            border: none;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.2);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(108, 117, 125, 0.2);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.2);
        }
        
        /* Error State */
        .error-state {
            text-align: center;
            padding: 30px 0;
        }
        
        .error-icon {
            width: 80px;
            height: 80px;
            background: #f8d7da;
            color: #721c24;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            margin: 0 auto 25px;
            border: 3px solid #dc3545;
        }
        
        .error-state h2 {
            color: #dc3545;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }
        
        .error-state p {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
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
            
            .content {
                padding: 30px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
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
                padding: 10px;
            }
            
            .container {
                border-radius: 8px;
            }
            
            .content {
                padding: 25px;
            }
            
            .success-icon,
            .warning-icon,
            .error-icon {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" aria-label="Main navigation">
        <div class="logo">HR Dashboard</div>
        <nav class="nav-menu">
            <div class="nav-item"><a href="dashboard_accountant.php">Dashboard</a></div>
            <div class="nav-item"><a href="client.php">Clients</a></div>
            <div class="nav-item"><a href="employee_management.php">Employees</a></div>
            <div class="nav-item"><a href="attendance.php">Attendance</a></div>
            <div class="nav-item"><a href="#">Reports</a></div>
            <div class="nav-item"><a href="logout.php">Logout</a></div>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <h1>Delete Attendance Record</h1>
                <p>Remove employee attendance information</p>
            </div>
            
            <div class="content">
                <?php if ($deleted): ?>
                    <!-- Success State -->
                    <div class="success-state">
                        <div class="success-icon">✓</div>
                        <h2>Record Deleted Successfully</h2>
                        <p>The attendance record has been permanently removed from the system.</p>
                        <div class="action-buttons">
                            <a href="attendance.php" class="btn btn-success">
                                Return to Attendance List
                            </a>
                        </div>
                    </div>
                    
                <?php elseif ($attendance): ?>
                    <!-- Confirmation State -->
                    <div class="confirmation-state">
                        <div class="warning-icon">⚠</div>
                        <h2>Delete Attendance Record?</h2>
                        <p>You are about to delete the following attendance record. This action cannot be undone.</p>
                        
                        <div class="record-details">
                            <div class="detail-item">
                                <span class="detail-label">Employee:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($attendance['full_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Month:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($attendance['month']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Year:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($attendance['year']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Days Present:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($attendance['days_present']); ?> days</span>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <a href="attendance_delete.php?id=<?php echo $attendance_id; ?>&confirm=yes" 
                               class="btn btn-danger"
                               onclick="return confirm('Are you absolutely sure? This cannot be undone.')">
                                Yes, Delete Permanently
                            </a>
                            <a href="attendance.php" class="btn btn-secondary">
                                No, Cancel
                            </a>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <!-- Error State -->
                    <div class="error-state">
                        <div class="error-icon">✕</div>
                        <h2>Record Not Found</h2>
                        <p>The attendance record you're trying to delete does not exist or has already been removed.</p>
                        <div class="action-buttons">
                            <a href="attendance.php" class="btn btn-secondary">
                                Return to Attendance List
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        // Add smooth animations
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.container');
            if (container) {
                container.style.opacity = '0';
                container.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    container.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    container.style.opacity = '1';
                    container.style.transform = 'translateY(0)';
                }, 100);
            }
            
            // Add confirmation for delete button
            const deleteBtn = document.querySelector('.btn-danger');
            if (deleteBtn && !deleteBtn.onclick) {
                deleteBtn.addEventListener('click', function(e) {
                    if (!confirm('⚠️ WARNING: This will permanently delete the attendance record!\n\nThis action cannot be undone. Are you absolutely sure?')) {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
</body>
</html>