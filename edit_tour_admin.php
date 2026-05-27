<?php
session_start();
include_once __DIR__ . '/includes/dbconnect.php';

if (!isset($_GET['id'])) {
    die("Tour ID missing.");
}

$tour_id = (int)$_GET['id'];
$message = '';
$message_type = ''; // success or error

// Fetch current tour data
$sql = "SELECT * FROM tours WHERE tour_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $tour_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Tour not found.");
}

$tour = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $destination = trim($_POST['destination']);
    $price = trim($_POST['price']);
    $duration = trim($_POST['duration']);
    $description = trim($_POST['description']);
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $place = isset($_POST['place']) ? trim($_POST['place']) : '';

    // Basic validation
    if (empty($name) || empty($destination) || empty($price) || empty($duration) || empty($category) || empty($place)) {
        $message = "Please fill all required fields.";
        $message_type = 'error';
    } elseif (!is_numeric($price) || !is_numeric($duration)) {
        $message = "Price and Duration must be numbers.";
        $message_type = 'error';
    } else {
        $update_sql = "UPDATE tours SET name=?, destination=?, price=?, duration=?, description=?, category=?, place=? WHERE tour_id=?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ssdisssi", $name, $destination, $price, $duration, $description, $category, $place, $tour_id);

        if ($update_stmt->execute()) {
            $message = "Tour updated successfully.";
            $message_type = 'success';
            // Refresh tour data
            $tour['name'] = $name;
            $tour['destination'] = $destination;
            $tour['price'] = $price;
            $tour['duration'] = $duration;
            $tour['description'] = $description;
            $tour['category'] = $category;
            $tour['place'] = $place;
        } else {
            $message = "Error updating tour: " . $conn->error;
            $message_type = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Tour - Admin</title>
<style>
/* Full page centering */
body {
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
    background:#f5f7fa;
    color:#333;
    margin:0;
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    flex-direction:column;
}

/* Centered top message */
.message {
    padding: 10px 20px;
    border-radius: 8px;
    font-weight: bold;
    margin-bottom: 20px;
    text-align: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    opacity: 1;
    transition: opacity 0.5s ease;
}

.message.success { background: #27ae60; color:white; }
.message.error { background: #e74c3c; color:white; }

/* Edit form styling */
form {
    background:#fff;
    padding:20px;
    border-radius:10px;
    box-shadow:0 2px 10px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 500px;
}

input[type=text], input[type=number], textarea, select {
    width:100%;
    padding:10px;
    margin:10px 0;
    border:1px solid #ccc;
    border-radius:5px;
    font-size:14px;
    font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;
}

button {
    padding:10px 16px;
    background:#3498db;
    color:white;
    border:none;
    border-radius:5px;
    cursor:pointer;
    display:block;
    width:100%;
    font-size:16px;
}

button:hover {
    background:#2980b9;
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

/* Form row for side-by-side fields */
.form-row {
    display: flex;
    gap: 10px;
}

.form-row > div {
    flex: 1;
}

/* Cancel link */
.cancel-link {
    display: inline-block;
    text-align: center;
    margin-top: 10px;
    color: #666;
    text-decoration: none;
    width: 100%;
}

.cancel-link:hover {
    text-decoration: underline;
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

<?php if ($message): ?>
    <div class="message <?php echo $message_type; ?>" id="message"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<form method="post">
    <h1 style="text-align:center; margin-bottom:15px;">Edit Tour</h1>

    <label>Name *</label>
    <input type="text" name="name" value="<?php echo htmlspecialchars($tour['name']); ?>" required>

    <label>Destination *</label>
    <input type="text" name="destination" value="<?php echo htmlspecialchars($tour['destination']); ?>" required>

    <label>Price (Rs) *</label>
    <input type="number" name="price" value="<?php echo htmlspecialchars($tour['price']); ?>" step="0.01" required>

    <label>Duration (days) *</label>
    <input type="number" name="duration" value="<?php echo htmlspecialchars($tour['duration']); ?>" required>

    <div class="form-row">
        <div>
            <label>Category *</label>
            <select name="category" required>
                <option value="">Select Category</option>
                <option value="adventure" <?php echo $tour['category'] == 'adventure' ? 'selected' : ''; ?>>Adventure</option>
                <option value="nature" <?php echo $tour['category'] == 'nature' ? 'selected' : ''; ?>>Nature</option>
                <option value="cultural" <?php echo $tour['category'] == 'cultural' ? 'selected' : ''; ?>>Cultural</option>
                <option value="beach" <?php echo $tour['category'] == 'beach' ? 'selected' : ''; ?>>Beach</option>
                <option value="luxury" <?php echo $tour['category'] == 'luxury' ? 'selected' : ''; ?>>Luxury</option>
                <option value="family" <?php echo $tour['category'] == 'family' ? 'selected' : ''; ?>>Family</option>
                <option value="hiking" <?php echo $tour['category'] == 'hiking' ? 'selected' : ''; ?>>Hiking</option>
                <option value="city tour" <?php echo $tour['category'] == 'city tour' ? 'selected' : ''; ?>>City Tour</option>
                <option value="international" <?php echo $tour['category'] == 'international' ? 'selected' : ''; ?>>International</option>
                <option value="other" <?php echo $tour['category'] == 'other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div>
            <label>Place *</label>
            <select name="place" required>
                <option value="">Select Place</option>
                <option value="north" <?php echo $tour['place'] == 'north' ? 'selected' : ''; ?>>North</option>
                <option value="south" <?php echo $tour['place'] == 'south' ? 'selected' : ''; ?>>South</option>
                <option value="east" <?php echo $tour['place'] == 'east' ? 'selected' : ''; ?>>East</option>
                <option value="west" <?php echo $tour['place'] == 'west' ? 'selected' : ''; ?>>West</option>
                <option value="abroad" <?php echo $tour['place'] == 'abroad' ? 'selected' : ''; ?>>Abroad</option>
            </select>
        </div>
    </div>

    <label>Description</label>
    <textarea name="description"><?php echo htmlspecialchars($tour['description']); ?></textarea>

    <button type="submit">Update Tour</button>
    <a href="tour_admin.php" class="cancel-link">Cancel</a>
</form>

<script>
// Auto-hide message after 3 seconds
setTimeout(() => {
    const msg = document.getElementById('message');
    if(msg){
        msg.style.opacity = '0';
        setTimeout(() => msg.remove(), 500);
    }
}, 3000);
</script>

</body>
</html>