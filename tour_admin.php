<?php
session_start();
include_once __DIR__ . '/includes/dbconnect.php';

// Initialize filter variables
$place_filter = isset($_GET['place']) ? $_GET['place'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

// Build SQL query with filter
$sql = "SELECT * FROM tours";
$conditions = [];
$params = [];

if (!empty($place_filter) && $place_filter !== 'all') {
    $conditions[] = "place = ?";
    $params[] = $place_filter;
}

if (!empty($category_filter) && $category_filter !== 'all') {
    $conditions[] = "category = ?";
    $params[] = $category_filter;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY tour_id DESC";

// Prepare and execute query
if ($params) {
    $stmt = mysqli_prepare($conn, $sql);
    $types = str_repeat('s', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
} else {
    $res = mysqli_query($conn, $sql);
}

$tours = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $tours[] = $row;
    }
} else {
    die("SQL Error: " . mysqli_error($conn));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Available Tours - Admin</title>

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

.wrapper{ max-width:1300px; margin:30px auto; padding:0 20px }
.card{
    background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05);
    padding:24px; margin-bottom:20px
}
h1{ font-size:24px; color:#2c3e50; margin-bottom:16px }
table{ width:100%; border-collapse:collapse }
th,td{ padding:12px; border-bottom:1px solid #f0f2f5; text-align:left }
th{
    font-size:12px; color:#7f8c8d;
    text-transform:uppercase; letter-spacing:.5px; background:#f8f9fa
}
.meta{ font-size:12px; color:#7f8c8d }
.topbar{ display:flex; justify-content:space-between; align-items:center; margin-bottom:16px }
a{ color:#3498db; text-decoration:none }
a:hover{ text-decoration:underline }

.btn {
    padding:10px 16px;
    background:#3498db;
    color:white;
    text-decoration:none;
    border-radius:6px;
    font-size:14px;
    margin-left:6px;
}
.btn:hover{
    background:#2980b9;
}

.edit-btn {
    padding:6px 10px;
    background:#27ae60;
    color:white;
    border-radius:5px;
    text-decoration:none;
    font-size:13px;
}
.edit-btn:hover {
    background:#1e874b;
}

.delete-btn {
    padding:6px 10px;
    background:#e74c3c;
    color:white;
    border-radius:5px;
    text-decoration:none;
    font-size:13px;
}
.delete-btn:hover {
    background:#c0392b;
}

/* Filter styles */
.filter-section {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    padding: 20px;
    margin-bottom: 20px;
}

.filter-form {
    display: flex;
    gap: 15px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.filter-group label {
    font-size: 14px;
    color: #2c3e50;
    font-weight: 600;
}

.filter-group select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 14px;
    min-width: 180px;
}

.filter-btns {
    display: flex;
    gap: 10px;
}

.filter-btn {
    padding: 8px 16px;
    background: #27ae60;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

.filter-btn:hover {
    background: #1e874b;
}

.reset-btn {
    padding: 8px 16px;
    background: #7f8c8d;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
}

.reset-btn:hover {
    background: #666;
}

/* Badge styles */
.category-badge {
    display: inline-block;
    padding: 4px 8px;
    background: #f1f5f9;
    color: #64748b;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
}

.place-badge {
    display: inline-block;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
}

.place-north { background: #dbeafe; color: #1e40af; }
.place-south { background: #fce7f3; color: #831843; }
.place-east { background: #dcfce7; color: #166534; }
.place-west { background: #fef3c7; color: #92400e; }
.place-abroad { background: #e0e7ff; color: #3730a3; }

.count-badge {
    background: #f8f9fa;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 12px;
    color: #7f8c8d;
    margin-left: 10px;
}
</style>

</head>
<body>

<!-- SIDEBAR -->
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

<div class="wrapper" style="margin-left:260px;">

    <div class="topbar">
        <h1>Available Tours</h1>
        <div>
            <a href="add_tour_admin.php" class="btn">+ Add Tour</a>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="filter-section">
        <h2 style="font-size:18px;margin-bottom:12px;">Filter Tours</h2>
        <form method="GET" action="" class="filter-form">
            <div class="filter-group">
                <label for="category">Category:</label>
                <select name="category" id="category">
                    <option value="all" <?php echo $category_filter === '' || $category_filter === 'all' ? 'selected' : ''; ?>>All Categories</option>
                    <option value="adventure" <?php echo $category_filter === 'adventure' ? 'selected' : ''; ?>>Adventure</option>
                    <option value="nature" <?php echo $category_filter === 'nature' ? 'selected' : ''; ?>>Nature</option>
                    <option value="cultural" <?php echo $category_filter === 'cultural' ? 'selected' : ''; ?>>Cultural</option>
                    <option value="beach" <?php echo $category_filter === 'beach' ? 'selected' : ''; ?>>Beach</option>
                    <option value="luxury" <?php echo $category_filter === 'luxury' ? 'selected' : ''; ?>>Luxury</option>
                    <option value="family" <?php echo $category_filter === 'family' ? 'selected' : ''; ?>>Family</option>
                    <option value="hiking" <?php echo $category_filter === 'hiking' ? 'selected' : ''; ?>>Hiking</option>
                    <option value="city tour" <?php echo $category_filter === 'city tour' ? 'selected' : ''; ?>>City Tour</option>
                    <option value="international" <?php echo $category_filter === 'international' ? 'selected' : ''; ?>>International</option>
                    <option value="other" <?php echo $category_filter === 'other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="filter-group">
                <label for="place">Place:</label>
                <select name="place" id="place">
                    <option value="all" <?php echo $place_filter === '' || $place_filter === 'all' ? 'selected' : ''; ?>>All Places</option>
                    <option value="north" <?php echo $place_filter === 'north' ? 'selected' : ''; ?>>North</option>
                    <option value="south" <?php echo $place_filter === 'south' ? 'selected' : ''; ?>>South</option>
                    <option value="east" <?php echo $place_filter === 'east' ? 'selected' : ''; ?>>East</option>
                    <option value="west" <?php echo $place_filter === 'west' ? 'selected' : ''; ?>>West</option>
                    <option value="abroad" <?php echo $place_filter === 'abroad' ? 'selected' : ''; ?>>Abroad</option>
                </select>
            </div>
            <div class="filter-btns">
                <button type="submit" class="filter-btn">Apply Filter</button>
                <a href="tour_admin.php" class="reset-btn">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 style="font-size:18px;margin-bottom:12px;">
            All Tours
            <span class="count-badge"><?php echo count($tours); ?> tours</span>
        </h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Destination</th>
                    <th>Category</th>
                    <th>Place</th>
                    <th>Price</th>
                    <th>Duration</th>
                    <th>Edit</th>
                    <th>Delete</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($tours): ?>
                <?php foreach ($tours as $t): ?>
                    <tr>
                        <td><?php echo (int)$t['tour_id']; ?></td>
                        <td><?php echo htmlspecialchars($t['name']); ?></td>
                        <td><?php echo htmlspecialchars($t['destination']); ?></td>
                        <td>
                            <span class="category-badge">
                                <?php echo htmlspecialchars(ucfirst($t['category'])); ?>
                            </span>
                        </td>
                        <td>
                            <span class="place-badge place-<?php echo htmlspecialchars($t['place']); ?>">
                                <?php echo htmlspecialchars(ucfirst($t['place'])); ?>
                            </span>
                        </td>
                        <td><?php echo 'Rs ' . number_format($t['price']); ?></td>
                        <td><?php echo (int)$t['duration'] . " days"; ?></td>

                        <td>
                            <a class="edit-btn" href="edit_tour_admin.php?id=<?php echo $t['tour_id']; ?>">
                                Edit
                            </a>
                        </td>

                        <td>
                            <a class="delete-btn"
                               href="delete_tour_admin.php?id=<?php echo $t['tour_id']; ?>"
                               onclick="return confirm('Are you sure you want to delete this tour?');">
                                Delete
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>
                <tr><td colspan="9">No tours found.</td></tr>
            <?php endif; ?>
            </tbody>

        </table>
    </div>

</div>

</body>
</html>