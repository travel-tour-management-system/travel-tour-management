<?php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

// Check if user is logged in and is accountant/admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] != 'accountant' && $_SESSION['role'] != 'admin')) {
    header("Location: login.php");
    exit();
}

$message = "";
$error = "";

// Define months array
$months = [
    'january', 'february', 'march', 'april', 'may', 'june',
    'july', 'august', 'september', 'october', 'november', 'december'
];

// Get current year and month for default values
$current_year = date('Y');
$current_month = strtolower(date('F'));

// Get all active users for dropdown
$usersQuery = $conn->query("
    SELECT user_id, full_name, username, role 
    FROM users 
    WHERE status = 1 
    ORDER BY full_name ASC
");
$users = [];
while ($row = $usersQuery->fetch_assoc()) {
    $users[] = $row;
}

// Check if user already has payroll for selected month/year
function checkExistingPayroll($conn, $user_id, $month, $year) {
    $stmt = $conn->prepare("
        SELECT payroll_id 
        FROM payroll 
        WHERE user_id = ? 
        AND LOWER(month) = LOWER(?) 
        AND year = ?
    ");
    $stmt->bind_param("isi", $user_id, $month, $year);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get and validate form data
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $salary = isset($_POST['salary']) ? floatval($_POST['salary']) : 0;
    $month = isset($_POST['month']) ? trim($_POST['month']) : '';
    $year = isset($_POST['year']) ? intval($_POST['year']) : 0;
    
    // Validate inputs
    $errors = [];
    
    if ($user_id <= 0) {
        $errors[] = "Please select a valid employee.";
    }
    
    if ($salary <= 0) {
        $errors[] = "Salary must be greater than 0.";
    }
    
    if (!in_array(strtolower($month), $months)) {
        $errors[] = "Please select a valid month.";
    }
    
    if ($year < 2020 || $year > 2030) {
        $errors[] = "Year must be between 2020 and 2030.";
    }
    
    // Check for duplicate payroll entry
    if (empty($errors) && checkExistingPayroll($conn, $user_id, $month, $year)) {
        $userQuery = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
        $userQuery->bind_param("i", $user_id);
        $userQuery->execute();
        $userResult = $userQuery->get_result();
        $user = $userResult->fetch_assoc();
        
        $errors[] = "Payroll for " . htmlspecialchars($user['full_name']) . " already exists for " . ucfirst($month) . " " . $year . ".";
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        $stmt = $conn->prepare("
            INSERT INTO payroll (user_id, salary, month, year, date_processed) 
            VALUES (?, ?, ?, ?, CURDATE())
        ");
        $stmt->bind_param("idsi", $user_id, $salary, $month, $year);
        
        if ($stmt->execute()) {
            $payroll_id = $stmt->insert_id;
            $message = "Payroll record added successfully! Payroll ID: " . $payroll_id;
            
            // Clear form or keep values? Let's clear for new entry
            $_POST = array();
            $user_id = 0;
            $salary = 0;
            $month = $current_month;
            $year = $current_year;
        } else {
            $error = "Error adding payroll record: " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Payroll Record</title>
    <style>
        /* RESET & BASE */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f8f9fa; 
            color: #333;
            min-height: 100vh;
        }

        /* CONTAINER LAYOUT */
        .container {
            display: flex;
            min-height: 100vh;
            width: 100%;
        }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 1000;
            transition: transform 0.3s ease;
        }

        .logo {
            padding: 25px 20px;
            font-size: 24px;
            font-weight: 700;
            background: #1a252f;
            text-align: center;
            border-bottom: 1px solid #34495e;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-item a {
            display: block;
            padding: 12px 25px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }

        .nav-item a:hover,
        .nav-item a.active {
            background: #34495e;
            color: white;
            border-left: 3px solid #3498db;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            width: calc(100% - 250px);
        }

        /* HEADER */
        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
            color: #2c3e50;
            margin: 0;
        }

        .header-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .btn-back {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn-back:hover {
            background: #5a6268;
        }

        /* USER INFO */
        .user-info {
            position: relative;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-details {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
        }

        .user-role {
            font-size: 12px;
            color: #666;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .user-avatar:hover {
            transform: scale(1.05);
        }

        .user-menu-dropdown {
            position: absolute;
            top: 60px;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            min-width: 180px;
            display: none;
            z-index: 1000;
            overflow: hidden;
        }

        .user-menu-dropdown a {
            display: block;
            padding: 12px 20px;
            color: #2c3e50;
            text-decoration: none;
            border-bottom: 1px solid #eee;
            transition: background 0.2s;
        }

        .user-menu-dropdown a:hover {
            background: #f8f9fa;
        }

        .user-menu-dropdown a:last-child {
            border-bottom: none;
        }

        /* MESSAGES */
        .message {
            background: #d4edda;
            color: #155724;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #28a745;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #dc3545;
        }

        .close-message {
            background: none;
            border: none;
            color: inherit;
            font-size: 20px;
            cursor: pointer;
            padding: 0 5px;
        }

        /* FORM CARD */
        .form-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 800px;
            margin: 0 auto;
        }

        .form-card h2 {
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f8f9fa;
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

        .form-group .required {
            color: #e74c3c;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 15px;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-control.select2 {
            height: 46px;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-col {
            flex: 1;
        }

        /* USER SELECTION PREVIEW */
        .user-preview {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            display: none;
        }

        .user-preview.active {
            display: block;
        }

        .user-preview-content {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-preview-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #3498db;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .user-preview-info h4 {
            margin: 0 0 5px 0;
            color: #2c3e50;
        }

        .user-preview-info p {
            margin: 0;
            color: #6c757d;
            font-size: 14px;
        }

        /* SALARY INPUT */
        .salary-input {
            position: relative;
        }

        .currency-symbol {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-weight: 600;
        }

        .salary-input .form-control {
            padding-left: 35px;
        }

        /* BUTTONS */
        .form-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .btn {
            padding: 12px 25px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
            flex: 1;
        }

        .btn-primary:hover {
            background: #2980b9;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.2);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-reset {
            background: #f8f9fa;
            color: #6c757d;
            border: 1px solid #ddd;
        }

        .btn-reset:hover {
            background: #e9ecef;
        }

        /* HELP TEXT */
        .help-text {
            font-size: 13px;
            color: #6c757d;
            margin-top: 5px;
        }

        /* MOBILE MENU TOGGLE */
        .mobile-menu-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 1001;
            background: #3498db;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 5px;
            border: none;
            font-size: 20px;
            cursor: pointer;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 1024px) {
            .main-content {
                padding: 15px;
            }
            
            .header {
                padding: 15px 20px;
            }
            
            .form-card {
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .header-actions {
                flex-direction: column;
                width: 100%;
            }
            
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
            
            .form-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .mobile-menu-toggle {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
        }

        /* CHECK EXISTING ALERT */
        .existing-alert {
            background: #fff3cd;
            color: #856404;
            padding: 12px 15px;
            border-radius: 6px;
            border-left: 4px solid #ffc107;
            margin-top: 10px;
            font-size: 14px;
            display: none;
        }

        .existing-alert.show {
            display: block;
        }
    </style>
</head>
<body>

<button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>

<div class="container">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="logo">Accountant</div>
        <nav class="nav-menu">
            <div class="nav-item"><a href="dashboard_accountant.php">Dashboard</a></div>
            <div class="nav-item"><a href="invoice.php">Invoices</a></div>
            <div class="nav-item"><a href="expenses.php">Expenses</a></div>
            <div class="nav-item"><a href="payment_record.php">Payments</a></div>
            <div class="nav-item"><a href="payroll.php" class="active">Payroll</a></div>
            <div class="nav-item"><a href="finance_overview.php">Financial Reports</a></div>
        </nav>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <!-- HEADER -->
        <header class="header">
            <h1>Add Payroll Record</h1>
            <div class="header-actions">
                <a href="payroll.php" class="btn-back">← Back to Payroll</a>
                <div class="user-info">
                    <div class="user-details">
                        <div class="user-name"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Accountant') ?></div>
                        <div class="user-role"><?= htmlspecialchars($_SESSION['role'] ?? 'Accountant') ?></div>
                    </div>
                    <div class="user-avatar" id="adminAvatar">AC</div>
                    <div class="user-menu-dropdown" id="userMenuDropdown">
                        <a href="profile.php">My Profile</a>
                        <a href="settings.php">Settings</a>
                        <a href="logout.php">Log Out</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- MESSAGES -->
        <?php if ($message): ?>
            <div class="message" id="message">
                <?= $message ?>
                <button class="close-message" onclick="document.getElementById('message').style.display='none'">×</button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error-message" id="errorMessage">
                <?= $error ?>
                <button class="close-message" onclick="document.getElementById('errorMessage').style.display='none'">×</button>
            </div>
        <?php endif; ?>

        <!-- FORM CARD -->
        <div class="form-card">
            <h2>Enter Payroll Details</h2>
            
            <form method="POST" id="payrollForm">
                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="user_id">Employee <span class="required">*</span></label>
                            <select name="user_id" id="user_id" class="form-control" required>
                                <option value="">Select Employee</option>
                                <?php foreach ($users as $user): ?>
                                <option value="<?= $user['user_id'] ?>" 
                                    <?= (isset($_POST['user_id']) && $_POST['user_id'] == $user['user_id']) ? 'selected' : '' ?>
                                    data-name="<?= htmlspecialchars($user['full_name']) ?>"
                                    data-username="<?= htmlspecialchars($user['username']) ?>"
                                    data-role="<?= htmlspecialchars($user['role']) ?>">
                                    <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['role']) ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="help-text">Select the employee for payroll processing</div>
                        </div>
                    </div>
                </div>

                <!-- User Preview -->
                <div class="user-preview" id="userPreview">
                    <div class="user-preview-content">
                        <div class="user-preview-avatar" id="userAvatar">U</div>
                        <div class="user-preview-info">
                            <h4 id="userFullName"></h4>
                            <p id="userDetails"></p>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group">
                            <label for="month">Month <span class="required">*</span></label>
                            <select name="month" id="month" class="form-control" required>
                                <option value="">Select Month</option>
                                <?php foreach ($months as $m): ?>
                                <option value="<?= $m ?>" 
                                    <?= (isset($_POST['month']) && $_POST['month'] == $m) ? 'selected' : '' ?>
                                    <?= (!isset($_POST['month']) && $m == $current_month) ? 'selected' : '' ?>>
                                    <?= ucfirst($m) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-col">
                        <div class="form-group">
                            <label for="year">Year <span class="required">*</span></label>
                            <select name="year" id="year" class="form-control" required>
                                <option value="">Select Year</option>
                                <?php for($y = 2020; $y <= 2030; $y++): ?>
                                <option value="<?= $y ?>" 
                                    <?= (isset($_POST['year']) && $_POST['year'] == $y) ? 'selected' : '' ?>
                                    <?= (!isset($_POST['year']) && $y == $current_year) ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Check Existing Alert -->
                <div class="existing-alert" id="existingAlert">
                    ⚠️ This employee already has payroll for the selected period.
                </div>

                <div class="form-row">
                    <div class="form-col">
                        <div class="form-group salary-input">
                            <label for="salary">Salary Amount (Rs) <span class="required">*</span></label>
                            <span class="currency-symbol">Rs</span>
                            <input type="number" 
                                   name="salary" 
                                   id="salary" 
                                   class="form-control" 
                                   required 
                                   min="1" 
                                   max="999999.99" 
                                   step="0.01"
                                   value="<?= isset($_POST['salary']) ? htmlspecialchars($_POST['salary']) : '' ?>"
                                   placeholder="0.00">
                            <div class="help-text">Enter the salary amount in Mauritian Rupees</div>
                        </div>
                    </div>
                </div>

                <div class="form-buttons">
                    <button type="submit" class="btn btn-primary">
                        <span>💾</span> Save Payroll Record
                    </button>
                    <button type="reset" class="btn btn-reset" onclick="resetForm()">
                        <span>🔄</span> Reset Form
                    </button>
                    <a href="payroll.php" class="btn btn-secondary">
                        <span>❌</span> Cancel
                    </a>
                </div>
            </form>
        </div>

    </main>
</div>

<script>
    // MOBILE MENU TOGGLE
    document.getElementById('mobileMenuToggle').addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('active');
    });

    // USER MENU DROPDOWN
    (function() {
        const avatar = document.getElementById('adminAvatar');
        const menu = document.getElementById('userMenuDropdown');
        
        avatar.addEventListener('click', function(e) {
            e.stopPropagation();
            menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        });

        // Close menu when clicking outside
        document.addEventListener('click', function(e) {
            if (!avatar.contains(e.target) && !menu.contains(e.target)) {
                menu.style.display = 'none';
            }
        });

        // Close menu on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                menu.style.display = 'none';
            }
        });
    })();

    // USER SELECTION PREVIEW
    const userSelect = document.getElementById('user_id');
    const userPreview = document.getElementById('userPreview');
    const userAvatar = document.getElementById('userAvatar');
    const userFullName = document.getElementById('userFullName');
    const userDetails = document.getElementById('userDetails');

    userSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        
        if (this.value) {
            const fullName = selectedOption.getAttribute('data-name');
            const username = selectedOption.getAttribute('data-username');
            const role = selectedOption.getAttribute('data-role');
            
            // Update preview
            userAvatar.textContent = fullName.charAt(0).toUpperCase();
            userFullName.textContent = fullName;
            userDetails.textContent = `@${username} | ${role}`;
            
            // Show preview
            userPreview.classList.add('active');
            
            // Check for existing payroll
            checkExistingPayroll();
        } else {
            userPreview.classList.remove('active');
        }
    });

    // CHECK EXISTING PAYROLL
    function checkExistingPayroll() {
        const userId = userSelect.value;
        const month = document.getElementById('month').value;
        const year = document.getElementById('year').value;
        const existingAlert = document.getElementById('existingAlert');
        
        if (userId && month && year) {
            // Send AJAX request to check for existing payroll
            const xhr = new XMLHttpRequest();
            xhr.open('POST', 'check_payroll.php', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            
            xhr.onreadystatechange = function() {
                if (xhr.readyState === 4 && xhr.status === 200) {
                    const response = JSON.parse(xhr.responseText);
                    if (response.exists) {
                        existingAlert.classList.add('show');
                        existingAlert.textContent = `⚠️ This employee already has payroll for ${month} ${year}.`;
                    } else {
                        existingAlert.classList.remove('show');
                    }
                }
            };
            
            xhr.send(`user_id=${userId}&month=${month}&year=${year}`);
        }
    }

    // Add event listeners to month and year dropdowns
    document.getElementById('month').addEventListener('change', checkExistingPayroll);
    document.getElementById('year').addEventListener('change', checkExistingPayroll);

    // FORM VALIDATION
    document.getElementById('payrollForm').addEventListener('submit', function(e) {
        const salary = document.getElementById('salary').value;
        const month = document.getElementById('month').value;
        const year = document.getElementById('year').value;
        const userId = userSelect.value;
        
        let errors = [];
        
        if (!userId) {
            errors.push("Please select an employee");
        }
        
        if (!month) {
            errors.push("Please select a month");
        }
        
        if (!year) {
            errors.push("Please select a year");
        }
        
        if (!salary || salary <= 0) {
            errors.push("Please enter a valid salary amount");
        }
        
        if (errors.length > 0) {
            e.preventDefault();
            alert("Please fix the following errors:\n\n" + errors.join("\n"));
        }
    });

    // AUTO-FORMAT SALARY INPUT
    document.getElementById('salary').addEventListener('blur', function() {
        let value = parseFloat(this.value);
        if (!isNaN(value) && value > 0) {
            this.value = value.toFixed(2);
        }
    });

    // RESET FORM FUNCTION
    function resetForm() {
        userPreview.classList.remove('active');
        document.getElementById('existingAlert').classList.remove('show');
        
        // Trigger initial user selection if there's a value
        if (userSelect.value) {
            userSelect.dispatchEvent(new Event('change'));
        }
    }

    // AUTO-HIDE MESSAGES
    setTimeout(function() {
        const message = document.getElementById('message');
        const errorMessage = document.getElementById('errorMessage');
        
        [message, errorMessage].forEach(function(el) {
            if (el) {
                el.style.transition = 'opacity 0.5s';
                el.style.opacity = '0';
                setTimeout(function() {
                    el.style.display = 'none';
                }, 500);
            }
        });
    }, 5000);

    // Initialize form if there's a selected user
    window.addEventListener('DOMContentLoaded', function() {
        if (userSelect.value) {
            userSelect.dispatchEvent(new Event('change'));
        }
    });
</script>

</body>
</html>