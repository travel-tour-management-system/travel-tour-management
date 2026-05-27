<?php
session_start();

// DB Connection
include_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

if (!$conn) {
    die("Database connection error");
}

// Handle form submissions
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $setting_type = $_POST['setting_type'] ?? '';
    
    if ($setting_type === 'company') {
        // Company settings
        $company_name = $conn->real_escape_string($_POST['company_name']);
        $company_email = $conn->real_escape_string($_POST['company_email']);
        $company_phone = $conn->real_escape_string($_POST['company_phone']);
        $company_address = $conn->real_escape_string($_POST['company_address']);
        
        // Update or insert company settings
        $conn->query("DELETE FROM settings WHERE setting_key IN ('company_name', 'company_email', 'company_phone', 'company_address')");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES 
            ('company_name', '$company_name'),
            ('company_email', '$company_email'),
            ('company_phone', '$company_phone'),
            ('company_address', '$company_address')
        ");
        
        $success_message = "Company settings updated successfully!";
    }
    
    if ($setting_type === 'tax') {
        // Tax settings
        $tax_rate = floatval($_POST['tax_rate']);
        $tax_enabled = isset($_POST['tax_enabled']) ? 1 : 0;
        
        $conn->query("DELETE FROM settings WHERE setting_key IN ('tax_rate', 'tax_enabled')");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES 
            ('tax_rate', '$tax_rate'),
            ('tax_enabled', '$tax_enabled')
        ");
        
        $success_message = "Tax settings updated successfully!";
    }
    
    if ($setting_type === 'payment') {
        // Payment settings
        $currency = $conn->real_escape_string($_POST['currency']);
        $payment_terms = $conn->real_escape_string($_POST['payment_terms']);
        
        $conn->query("DELETE FROM settings WHERE setting_key IN ('currency', 'payment_terms')");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES 
            ('currency', '$currency'),
            ('payment_terms', '$payment_terms')
        ");
        
        $success_message = "Payment settings updated successfully!";
    }
    
    if ($setting_type === 'email') {
        // Email settings
        $smtp_host = $conn->real_escape_string($_POST['smtp_host']);
        $smtp_port = $conn->real_escape_string($_POST['smtp_port']);
        $smtp_username = $conn->real_escape_string($_POST['smtp_username']);
        $smtp_password = $conn->real_escape_string($_POST['smtp_password']);
        $email_enabled = isset($_POST['email_enabled']) ? 1 : 0;
        
        $conn->query("DELETE FROM settings WHERE setting_key IN ('smtp_host', 'smtp_port', 'smtp_username', 'smtp_password', 'email_enabled')");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES 
            ('smtp_host', '$smtp_host'),
            ('smtp_port', '$smtp_port'),
            ('smtp_username', '$smtp_username'),
            ('smtp_password', '$smtp_password'),
            ('email_enabled', '$email_enabled')
        ");
        
        $success_message = "Email settings updated successfully!";
    }
    
    if ($setting_type === 'booking') {
        // Booking settings
        $min_participants = intval($_POST['min_participants']);
        $max_participants = intval($_POST['max_participants']);
        $advance_booking_days = intval($_POST['advance_booking_days']);
        $cancellation_hours = intval($_POST['cancellation_hours']);
        
        $conn->query("DELETE FROM settings WHERE setting_key IN ('min_participants', 'max_participants', 'advance_booking_days', 'cancellation_hours')");
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES 
            ('min_participants', '$min_participants'),
            ('max_participants', '$max_participants'),
            ('advance_booking_days', '$advance_booking_days'),
            ('cancellation_hours', '$cancellation_hours')
        ");
        
        $success_message = "Booking settings updated successfully!";
    }
}

// Fetch current settings
function getSetting($conn, $key, $default = '') {
    $key_safe = $conn->real_escape_string($key);
    $result = $conn->query("SELECT setting_value FROM settings WHERE setting_key = '$key_safe' LIMIT 1");
    if ($result && $row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }
    return $default;
}

// Company settings
$company_name = getSetting($conn, 'company_name', 'Travel & Tour Co.');
$company_email = getSetting($conn, 'company_email', 'info@traveltour.com');
$company_phone = getSetting($conn, 'company_phone', '+1234567890');
$company_address = getSetting($conn, 'company_address', '123 Main Street, City, Country');

// Tax settings
$tax_rate = getSetting($conn, 'tax_rate', '15');
$tax_enabled = getSetting($conn, 'tax_enabled', '1');

// Payment settings
$currency = getSetting($conn, 'currency', 'Rs');
$payment_terms = getSetting($conn, 'payment_terms', 'Due upon receipt');

// Email settings
$smtp_host = getSetting($conn, 'smtp_host', 'smtp.mailtrap.io');
$smtp_port = getSetting($conn, 'smtp_port', '587');
$smtp_username = getSetting($conn, 'smtp_username', '');
$smtp_password = getSetting($conn, 'smtp_password', '');
$email_enabled = getSetting($conn, 'email_enabled', '1');

// Booking settings
$min_participants = getSetting($conn, 'min_participants', '1');
$max_participants = getSetting($conn, 'max_participants', '50');
$advance_booking_days = getSetting($conn, 'advance_booking_days', '7');
$cancellation_hours = getSetting($conn, 'cancellation_hours', '24');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>System Settings</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f7fa;
    color: #333;
}

.container {
    display: flex;
    min-height: 100vh;
}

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

/* Main Content */
.main-content {
    margin-left: 260px;
    flex: 1;
    padding: 30px;
}

.header {
    background: white;
    padding: 20px 30px;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    color: #2c3e50;
    font-size: 26px;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #3498db;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.card-title {
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 20px;
    color: #2c3e50;
    padding-bottom: 10px;
    border-bottom: 2px solid #3498db;
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #666;
    font-size: 14px;
}

.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="number"],
.form-group input[type="password"],
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
    transition: 0.3s;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #3498db;
    outline: none;
}

.form-group textarea {
    resize: vertical;
    min-height: 80px;
}

.checkbox-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.checkbox-group input[type="checkbox"] {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.checkbox-group label {
    margin: 0;
    cursor: pointer;
}

.btn {
    padding: 12px 25px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
    transition: 0.3s;
}

.btn-primary {
    background: #3498db;
    color: white;
}

.btn-primary:hover {
    background: #2980b9;
}

.btn-success {
    background: #27ae60;
    color: white;
}

.btn-success:hover {
    background: #229954;
}

.alert {
    padding: 15px 20px;
    border-radius: 5px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.full-width {
    grid-column: 1 / -1;
}
</style>
</head>

<body>
<div class="sidebar">
    <h2>admin</h2>
    <a href="dashboard_admin.php">Dashboard</a>
    <a href="tour_admin.php">Tours</a>
    <a href="booking_admin.php">Booking</a>
    <a href="client_admin.php">Clients</a>
    <a href="payment.php">payment</a>
    <a href="employee_management_admin.php">Employee</a>
    <a href="settings.php" class="active">settings</a>
    <a href="logout.php" style="margin-top:20px;">Logout</a>
</div>
<div class="container">
    <main class="main-content">

        <header class="header">
            <h1>System Settings</h1>
            <div class="user-avatar">AD</div>
        </header>

        <?php if ($success_message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <!-- Company Information -->
        <div class="card">
            <div class="card-title">Company Information</div>
            <form method="POST">
                <input type="hidden" name="setting_type" value="company">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="company_name">Company Name</label>
                        <input type="text" id="company_name" name="company_name" value="<?= htmlspecialchars($company_name) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="company_email">Company Email</label>
                        <input type="email" id="company_email" name="company_email" value="<?= htmlspecialchars($company_email) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="company_phone">Company Phone</label>
                        <input type="text" id="company_phone" name="company_phone" value="<?= htmlspecialchars($company_phone) ?>" required>
                    </div>
                    <div class="form-group full-width">
                        <label for="company_address">Company Address</label>
                        <textarea id="company_address" name="company_address" required><?= htmlspecialchars($company_address) ?></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save Company Settings</button>
            </form>
        </div>

        <!-- Tax Settings -->
        <div class="card">
            <div class="card-title">Tax Configuration</div>
            <form method="POST">
                <input type="hidden" name="setting_type" value="tax">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="tax_rate">Tax Rate (%)</label>
                        <input type="number" id="tax_rate" name="tax_rate" step="0.01" min="0" max="100" value="<?= htmlspecialchars($tax_rate) ?>" required>
                    </div>
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="tax_enabled" name="tax_enabled" value="1" <?= $tax_enabled == '1' ? 'checked' : '' ?>>
                            <label for="tax_enabled">Enable Tax on Invoices</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save Tax Settings</button>
            </form>
        </div>

        <!-- Payment Settings -->
        <div class="card">
            <div class="card-title">Payment Settings</div>
            <form method="POST">
                <input type="hidden" name="setting_type" value="payment">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="currency">Currency Symbol</label>
                        <input type="text" id="currency" name="currency" value="<?= htmlspecialchars($currency) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="payment_terms">Payment Terms</label>
                        <input type="text" id="payment_terms" name="payment_terms" value="<?= htmlspecialchars($payment_terms) ?>" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save Payment Settings</button>
            </form>
        </div>

        <!-- Email/SMTP Settings -->
        <div class="card">
            <div class="card-title">Email Configuration (SMTP)</div>
            <form method="POST">
                <input type="hidden" name="setting_type" value="email">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="smtp_host">SMTP Host</label>
                        <input type="text" id="smtp_host" name="smtp_host" value="<?= htmlspecialchars($smtp_host) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="smtp_port">SMTP Port</label>
                        <input type="number" id="smtp_port" name="smtp_port" value="<?= htmlspecialchars($smtp_port) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="smtp_username">SMTP Username</label>
                        <input type="text" id="smtp_username" name="smtp_username" value="<?= htmlspecialchars($smtp_username) ?>">
                    </div>
                    <div class="form-group">
                        <label for="smtp_password">SMTP Password</label>
                        <input type="password" id="smtp_password" name="smtp_password" value="<?= htmlspecialchars($smtp_password) ?>">
                    </div>
                    <div class="form-group full-width">
                        <div class="checkbox-group">
                            <input type="checkbox" id="email_enabled" name="email_enabled" value="1" <?= $email_enabled == '1' ? 'checked' : '' ?>>
                            <label for="email_enabled">Enable Email Notifications</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save Email Settings</button>
            </form>
        </div>

        <!-- Booking Settings -->
        <div class="card">
            <div class="card-title">Booking Policies</div>
            <form method="POST">
                <input type="hidden" name="setting_type" value="booking">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="min_participants">Minimum Participants</label>
                        <input type="number" id="min_participants" name="min_participants" min="1" value="<?= htmlspecialchars($min_participants) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="max_participants">Maximum Participants</label>
                        <input type="number" id="max_participants" name="max_participants" min="1" value="<?= htmlspecialchars($max_participants) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="advance_booking_days">Advance Booking (Days)</label>
                        <input type="number" id="advance_booking_days" name="advance_booking_days" min="0" value="<?= htmlspecialchars($advance_booking_days) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="cancellation_hours">Cancellation Notice (Hours)</label>
                        <input type="number" id="cancellation_hours" name="cancellation_hours" min="0" value="<?= htmlspecialchars($cancellation_hours) ?>" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">Save Booking Settings</button>
            </form>
        </div>

    </main>

</div>

</body>
</html>
