<?php
session_start();
include_once __DIR__ . '/includes/dbconnect.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name         = trim($_POST['name']);
    $destination  = trim($_POST['destination']);
    $price        = floatval($_POST['price']);
    $duration     = intval($_POST['duration']);
    $description  = trim($_POST['description']);
    $category     = isset($_POST['category']) ? trim($_POST['category']) : '';
    $place        = isset($_POST['place']) ? trim($_POST['place']) : '';

    if ($name === "" || $destination === "" || $price <= 0 || $duration <= 0 || $category === "" || $place === "") {
        $message = "All fields are required and must be valid.";
    } else {

        $sql = "INSERT INTO tours (name, destination, price, duration, description, category, place)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $message = "Prepare failed: " . $conn->error;
        } else {
            $stmt->bind_param("ssdisss", $name, $destination, $price, $duration, $description, $category, $place);

            if ($stmt->execute()) {
                // show message on same page instead of redirect
                $message = "Tour added successfully!";
            } else {
                $message = "Error: " . $stmt->error;
            }
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add New Tour - Admin</title>

<style>
* { margin:0; padding:0; box-sizing:border-box }
body{
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
    background:#f5f7fa;
    color:#333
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

.sidebar a {
    display:block;
    padding:12px 20px;
    text-decoration:none;
    color:#ddd;
    transition:.3s;
}
.sidebar a:hover, .sidebar a.active {
    background:#495057;
    color:white;
}
.sidebar h2 { text-align:center; margin-bottom:20px; }

.wrapper{ max-width:650px; margin:30px auto; padding:0 20px; margin-left:260px; }
.card{
    background:#fff;
    padding:24px;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}
h1{ margin-bottom:16px; font-size:24px; color:#2c3e50; }
label{ display:block; margin-bottom:6px; font-weight:bold; }
input, textarea, select {
    width:100%;
    padding:10px;
    margin-bottom:16px;
    border:1px solid #ccc;
    border-radius:6px;
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
    font-size:14px;
}
button{
    padding:10px 16px;
    background:#3498db;
    color:white;
    border:none;
    border-radius:6px;
    cursor:pointer;
    font-size:14px;
}
button:hover{
    background:#2980b9;
}
.error { 
    color:red; 
    margin-bottom:10px; 
    font-weight:bold; 
}
.success { 
    color:green; 
    margin-bottom:10px; 
    font-weight:bold; 
}
.cancel-link {
    margin-left: 10px;
    color: #666;
    text-decoration: none;
}
.cancel-link:hover {
    text-decoration: underline;
}
.form-row {
    display: flex;
    gap: 15px;
    margin-bottom: 16px;
}
.form-row > div {
    flex: 1;
}
</style>
</head>
<body>

<div class="sidebar">
    <h2>admin</h2>
    <a href="dashboard_admin.php">Dashboard</a>
    <a href="tour_admin.php" class="active">Tours</a>
    <a href="booking_admin.php">Booking</a>
    <a href="client_admin.php">Clients</a>
    <a href="payment.php">payment</a>
    <a href="delete_employee.php">Employee</a>
    <a href="settings.php">settings</a>
    <a href="logout.php" style="margin-top:20px;">Logout</a>
</div>

<div class="wrapper">
    <div class="card">
        <h1>Add New Tour</h1>

        <?php if ($message): ?>
            <p class="<?php echo strpos($message, 'successfully') !== false ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        <form method="POST">

            <label for="name">Tour Name</label>
            <input type="text" name="name" required>

            <label for="destination">Destination</label>
            <input type="text" name="destination" required>

            <div class="form-row">
                <div>
                    <label for="price">Price (Rs)</label>
                    <input type="number" name="price" step="0.01" required>
                </div>
                <div>
                    <label for="duration">Duration (Days)</label>
                    <input type="number" name="duration" min="1" required>
                </div>
            </div>

            <div class="form-row">
                <div>
                    <label for="category">Category</label>
                    <select name="category" required>
                        <option value="">Select Category</option>
                        <option value="adventure">Adventure</option>
                        <option value="nature">Nature</option>
                        <option value="cultural">Cultural</option>
                        <option value="beach">Beach</option>
                        <option value="luxury">Luxury</option>
                        <option value="family">Family</option>
                        <option value="hiking">Hiking</option>
                        <option value="city tour">City Tour</option>
                        <option value="international">International</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label for="place">Place</label>
                    <select name="place" required>
                        <option value="">Select Place</option>
                        <option value="north">North</option>
                        <option value="south">South</option>
                        <option value="east">East</option>
                        <option value="west">West</option>
                        <option value="abroad">Abroad</option>
                    </select>
                </div>
            </div>

            <label for="description">Description</label>
            <textarea name="description" rows="4" required></textarea>

            <button type="submit">Add Tour</button>
            <a href="tour_admin.php" class="cancel-link">Cancel</a>
        </form>
    </div>
</div>

</body>
</html>