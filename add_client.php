
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/includes/dbconnect.php';

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    // Basic validation
    if (!empty($name) && !empty($email) && !empty($phone)) {
        $name = mysqli_real_escape_string($conn, $name);
        $email = mysqli_real_escape_string($conn, $email);
        $phone = mysqli_real_escape_string($conn, $phone);
        $address = mysqli_real_escape_string($conn, $address);
        
        // Insert new client
        $sql = "INSERT INTO clients (name, email, phone, address, created_at) 
                VALUES ('$name', '$email', '$phone', '$address', NOW())";
        
        if (mysqli_query($conn, $sql)) {
            header("Location: client.php?msg=Client+added+successfully");
            exit();
        } else {
            $error = "Error: " . mysqli_error($conn);
        }
    } else {
        $error = "Please fill in all required fields";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add New Client - Travel Tour Management System</title>
<style>
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f6f7fb;
    margin: 0;
    padding: 0;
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
.main-content {
    margin-left: 260px;
    padding: 20px;
    background: #f8f9fa;
    min-height: 100vh;
}
.container {
    max-width: 600px;
    margin: 40px auto;
    background: #fff;
    border-radius: 10px;
    padding: 30px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}
h1 { 
    margin-top: 0; 
    color: #333;
    text-align: center;
    margin-bottom: 30px;
}
.form-group {
    margin-bottom: 20px;
}
.form-group label {
    display: block;
    margin-bottom: 6px;
    font-weight: 600;
    color: #333;
}
.form-group input,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    box-sizing: border-box;
}
.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #0078d7;
}
.form-group textarea {
    resize: vertical;
    min-height: 80px;
}
.btn {
    background: #0078d7;
    color: #fff;
    padding: 12px 24px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    cursor: pointer;
    display: inline-block;
}
.btn:hover { 
    background: #005ea3; 
}
.btn-cancel {
    background: #6c757d;
    margin-right: 10px;
}
.btn-cancel:hover {
    background: #545b62;
}
.button-group {
    display: flex;
    justify-content: space-between;
    margin-top: 30px;
}
.error {
    background: #f8d7da;
    color: #721c24;
    padding: 10px 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}
</style>
</head>
<body>
<aside class="sidebar" aria-label="Main navigation">
    <div class="logo">HR Dashboard </div>
    <a href="dashboard_hr.php">Dashboard</a>

    <!-- Redirect Employees → client.php -->
    <a href="client.php" class="active">Clients</a>

    <a href="employee_management.php">Employees</a>
    <a href="reports.php">Reports</a>
    <a href="attendance.php">Attendance</a>
    <a href="logout.php">Logout</a>
    
</aside>

<main class="main-content">
    <div class="container">
        <h1>Add New Client</h1>

        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="post" action="">
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" required maxlength="100">
            </div>

            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" required maxlength="100">
            </div>

            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="text" id="phone" name="phone" required maxlength="20">
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" maxlength="255"></textarea>
            </div>

            <div class="button-group">
                <a href="client.php" class="btn btn-cancel">Cancel</a>
                <button type="submit" class="btn">Add Client</button>
            </div>
        </form>
    </div>
</main>
</body>
</html>