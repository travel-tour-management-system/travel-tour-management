88% of storage used … If you run out of space, you can't save to Drive or back up Google Photos. Get 30 GB of storage for $0.89 $0.29/month for 3 months.
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require_once __DIR__ . '/includes/dbconnect.php';

$client_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$is_edit = ($client_id > 0);

// Initialize client data
$client = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'address' => ''
];

// If editing, fetch client data
if ($is_edit) {
    $sql = "SELECT * FROM clients WHERE client_id = $client_id";
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $client = mysqli_fetch_assoc($result);
    }
}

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
        
        if ($is_edit) {
            // Update client
            $sql = "UPDATE clients SET name='$name', email='$email', phone='$phone', address='$address' WHERE client_id = $client_id";
        } else {
            // Insert new client
            $sql = "INSERT INTO clients (name, email, phone, address, created_at) VALUES ('$name', '$email', '$phone', '$address', NOW())";
        }
        
        if (mysqli_query($conn, $sql)) {
            $action = $is_edit ? 'updated' : 'added';
            header("Location: client.php?msg=Client+$action+successfully");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $is_edit ? 'Edit Client' : 'Add New Client'; ?> - Travel Tour Management System</title>
<style>
/* ===== Base Styles ===== */
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f6f7fb;
    margin: 0;
    padding: 0;
}
.main-content {
    margin-left: 260px;
    padding: 20px;
    background: #f8f9fa;
    min-height: 100vh;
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

/* ===== Form Styles ===== */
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
    box-shadow: 0 0 0 2px rgba(0,120,215,0.2);
}
.form-group textarea {
    resize: vertical;
    min-height: 80px;
}

/* ===== Buttons ===== */
.btn {
    background: #0078d7;
    color: #fff;
    padding: 12px 24px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    font-size: 14px;
    cursor: pointer;
    transition: background 0.3s;
    display: inline-block;
    text-align: center;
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
.btn-delete {
    background: #dc3545;
    margin-right: 10px;
}
.btn-delete:hover {
    background: #c82333;
}

/* ===== Button Group ===== */
.button-group {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 30px;
}
.button-group.left {
    justify-content: flex-start;
}
.button-group .right-actions {
    display: flex;
    gap: 10px;
}

/* ===== Mobile Responsive ===== */
@media (max-width: 768px) {
    .main-content { 
        margin-left: 0; 
        padding: 10px; 
    }
    .container { 
        margin: 20px auto; 
        padding: 20px; 
    }
    .button-group {
        flex-direction: column;
        gap: 10px;
    }
    .button-group .right-actions {
        width: 100%;
        justify-content: space-between;
    }
    .btn {
        flex: 1;
        text-align: center;
    }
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
    
<main class="main-content">
    <div class="container">
        <h1><?php echo $is_edit ? 'Edit Client' : 'Add New Client'; ?></h1>

        <!-- Client Form -->
        <form method="post" action="">
            <div class="form-group">
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" 
                       value="<?php echo htmlspecialchars($client['name']); ?>" 
                       required maxlength="100">
            </div>

            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" 
                       value="<?php echo htmlspecialchars($client['email']); ?>" 
                       required maxlength="100">
            </div>

            <div class="form-group">
                <label for="phone">Phone Number *</label>
                <input type="text" id="phone" name="phone" 
                       value="<?php echo htmlspecialchars($client['phone']); ?>" 
                       required maxlength="20">
            </div>

            <div class="form-group">
                <label for="address">Address</label>
                <textarea id="address" name="address" maxlength="255"><?php echo htmlspecialchars($client['address']); ?></textarea>
            </div>

            <div class="button-group">
                <div class="left">
                    <a href="client.php" class="btn btn-cancel">Cancel</a>
                </div>
                <div class="right-actions">
                    <?php if ($is_edit): ?>
                        <a href="del_client.php?id=<?php echo $client_id; ?>" 
                           class="btn btn-delete" 
                           onclick="return confirm('Are you sure you want to delete this client? This action cannot be undone.');">
                            Delete
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn">
                        <?php echo $is_edit ? 'Update Client' : 'Add Client'; ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</main>
</body>
</html>