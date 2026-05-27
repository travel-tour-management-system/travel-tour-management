
<?php 
error_reporting(E_ALL); 
ini_set('display_errors', 1); 
session_start(); 
require_once __DIR__ . '/includes/dbconnect.php'; 

// Pagination setup
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Sorting setup
$allowed_sort = ['client_id', 'name', 'email', 'phone', 'address', 'created_at'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $allowed_sort) ? $_GET['sort'] : 'created_at';
$order = (isset($_GET['order']) && $_GET['order'] === 'asc') ? 'asc' : 'desc';

// Determine next order & arrow direction
$next_order = $order === 'asc' ? 'desc' : 'asc';
$arrow_up = ' ▲';
$arrow_down = ' ▼';

// Search setup
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = '';

if ($search !== '') {
    $search_esc = mysqli_real_escape_string($conn, $search);
    $search_sql = "WHERE name LIKE '%$search_esc%' OR email LIKE '%$search_esc%' OR phone LIKE '%$search_esc%'";
}

// Count total clients
$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM clients $search_sql");
$total_row = mysqli_fetch_assoc($total_result);
$total_clients = $total_row['total'];
$total_pages = max(1, ceil($total_clients / $limit));

// Fetch clients
$sql = "SELECT client_id, name, email, phone, address, created_at 
        FROM clients 
        $search_sql 
        ORDER BY $sort $order 
        LIMIT $limit OFFSET $offset";

$result = mysqli_query($conn, $sql);
$clients = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Clients - Travel Tour Management System</title>

<style>
/* --- GLOBAL RESET --- */
body {
    margin: 0;
    font-family: Arial, Helvetica, sans-serif;
    background: #f4f6f9;
}

/* --- SIDEBAR (from employee page) --- */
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

/* --- MAIN CONTENT --- */
.main-content {
    margin-left: 260px;
    padding: 20px;
    min-height: 100vh;
}

/* --- ORIGINAL PAGE STYLES FROM YOUR CODE (UNCHANGED) --- */
.container {
    max-width: 1100px;
    margin: 40px auto;
    background: #fff;
    border-radius: 10px;
    padding: 20px 30px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}
h1 { margin-top: 0; color: #333; }

.alert { padding: 10px 15px; border-radius: 6px; margin-bottom: 20px; }
.alert-success { background: #d4edda; color: #155724; }
.alert-error { background: #f8d7da; color: #721c24; }

/* Search bar */
.search-bar { display: flex; justify-content: flex-end; margin-bottom: 15px; }
.search-bar input { padding: 8px 12px; border: 1px solid #ccc; border-radius: 6px 0 0 6px; width: 220px; }
.search-bar button { background: #0078d7; color: white; border: none; padding: 8px 14px; border-radius: 0 6px 6px 0; cursor: pointer; }
.search-bar button:hover { background: #005ea3; }

/* Table */
.table-container { overflow-x: auto; }
.table { width: 100%; border-collapse: collapse; min-width: 800px; }
.table th, .table td { padding: 12px 10px; border-bottom: 1px solid #ddd; text-align: left; white-space: nowrap; }
.table th { background: #f1f3f5; font-weight: 600; color: #333; }
.table tr:hover { background: #f9f9f9; }

.btn { background: #0078d7; color: #fff; padding: 8px 14px; border: none; border-radius: 6px; text-decoration: none; font-size: 13px; }
.btn:hover { background: #005ea3; }

.btn-danger { background: #d9534f; }
.btn-danger:hover { background: #b52b27; }

/* Pagination */
.pagination { text-align: center; margin-top: 20px; }
.pagination a { padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; margin: 0 3px; text-decoration: none; color: #0078d7; }
.pagination a.active { background: #0078d7; color: white; font-weight: bold; }
</style>

</head>
<body>

<!-- SIDEBAR FROM EMPLOYEE PAGE -->
<div class="sidebar">
    <h2>admin</h2>
    <a href="dashboard_admin.php">Dashboard</a>
    <a href="tour_admin.php" >Tours</a>
    <a href="booking_admin.php" >Booking</a>
    <a href="client_admin.php"class="active">Clients</a>
    <a href="payment.php" >payment</a>
    <a href="employee_management_admin.php">Employee</a>
    <a href="settings.php">settings</a>
    <a href="logout.php" style="margin-top:20px;">Logout</a>
</div>


<!-- MAIN PAGE CONTENT -->
<div class="main-content">
<div class="container">

<h1>Clients</h1>

<!-- Alerts -->
<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_GET['msg']); ?></div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($_GET['error']); ?></div>
<?php endif; ?>

<!-- Search bar -->
<form method="get" class="search-bar" action="">
    <input type="text" name="search" placeholder="Search name, email, phone..." value="<?php echo htmlspecialchars($search); ?>">
    <button type="submit">Search</button>
</form>

<!-- Deleted Message -->
<?php if (isset($_GET['message']) && $_GET['message'] === 'deleted'): ?>
<div id="alertMessage" style="
    background:#d4edda; color:#155724; padding:10px 15px;
    border-radius:5px; margin-bottom:15px; font-weight:500;">
    ✅ Client deleted successfully!
</div>
<script>
setTimeout(() => {
    const msg = document.getElementById('alertMessage');
    if (msg) { msg.style.opacity = '0'; setTimeout(() => msg.remove(), 500); }
}, 3000);
</script>
<?php endif; ?>

<!-- TABLE -->
<div class="table-container">
<table class="table">
<thead>
<tr>
<?php
$columns = [
    'client_id' => 'ID',
    'name' => 'Name',
    'email' => 'Email',
    'phone' => 'Phone',
    'address' => 'Address',
    'created_at' => 'Created'
];

foreach ($columns as $col => $label):
    $link = "?sort=$col&order=" . ($sort === $col && $order === 'asc' ? 'desc' : 'asc');
    if ($search) $link .= "&search=" . urlencode($search);

    $arrow = ($sort === $col) ? ($order === 'asc' ? $arrow_up : $arrow_down) : '';
?>
<th><a href="<?php echo $link; ?>"><?php echo $label . $arrow; ?></a></th>
<?php endforeach; ?>

<th>Actions</th>
</tr>
</thead>

<tbody>
<?php if ($clients): ?>
<?php foreach ($clients as $c): ?>
<tr>
    <td><?= htmlspecialchars($c['client_id']); ?></td>
    <td><?= htmlspecialchars($c['name'] ?: 'Unknown'); ?></td>
    <td><?= htmlspecialchars($c['email'] ?: 'Unknown'); ?></td>
    <td><?= htmlspecialchars($c['phone'] ?: 'Unknown'); ?></td>
    <td><?= htmlspecialchars($c['address'] ?: 'Unknown'); ?></td>
    <td><?= htmlspecialchars(date('Y-m-d', strtotime($c['created_at']))); ?></td>
    <td>
        <a href="edit_client_admin.php?id=<?= $c['client_id']; ?>" class="btn">Edit</a>
        <a href="del_client_admin.php?id=<?= $c['client_id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this client?');">Delete</a>
    </td>
</tr>
<?php endforeach; ?>
<?php else: ?>
<tr><td colspan="7" style="text-align:center;">No clients found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>

<!-- Pagination -->
<div class="pagination">
<?php 
for ($i = 1; $i <= $total_pages; $i++): ?>
    <a href="?page=<?= $i; ?>&sort=<?= $sort; ?>&order=<?= $order; ?>&search=<?= urlencode($search); ?>" 
       class="<?= $i == $page ? 'active' : ''; ?>">
       <?= $i; ?>
    </a>
<?php endfor; ?>
</div>

<div style="text-align:center; margin-top:30px;">
    <a href="add_client_admin.php" class="btn">+ New Client</a>
</div>

</div>
</div>

</body>
</html>