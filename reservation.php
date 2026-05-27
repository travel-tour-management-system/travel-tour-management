<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
include 'includes/dbconnect.php';

// === PAGINATION ===
$limit = 6; 
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// === SORTING ===
$allowed_sort = ['reservation_id','client_name','tour_name','reservation_status','reserved_at','confirmed_at'];
$sort = isset($_GET['sort']) && in_array($_GET['sort'], $allowed_sort) ? $_GET['sort'] : 'reservation_id';
$order = (isset($_GET['order']) && $_GET['order'] === 'asc') ? 'ASC' : 'DESC';

// === FETCH RESERVATIONS ===
$query = "
    SELECT 
        r.reservation_id,
        c.name AS client_name,
        t.name AS tour_name,
        r.reserved_seats,
        r.price_per_seat,
        r.total_amount,
        r.payment_status,
        r.reservation_status,
        r.remark,
        r.reserved_at,
        r.confirmed_at
    FROM reservations r
    JOIN clients c ON r.client_id = c.client_id
    JOIN tours t ON r.tour_id = t.tour_id
    ORDER BY $sort $order
    LIMIT $limit OFFSET $offset
";
$result = mysqli_query($conn, $query);

// Count total rows
$count_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM reservations");
$total_rows = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_rows / $limit);

// Arrow toggle
$next_order = ($order === 'ASC') ? 'desc' : 'asc';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reservations</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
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

/* Main content */
.main-content {
    margin-left: 250px;
    padding: 20px;
    background: #f8f9fa;
}

/* Table */
table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 6px;
    overflow: hidden;
}

th {
    background: #e9ecef;      /* white gray */
    color: #007bff;           /* blue text */
    padding: 12px;
    font-size: 15px;
    text-align: left;
}

td {
    padding: 10px;
    border-bottom: 1px solid #ddd;
}

.sort-link {
    text-decoration: none;
    color: #007bff;
}

.action-btn {
    padding: 5px 8px;
    border-radius: 4px;
    color: white;
    text-decoration: none;
    font-size: 13px;
}
.view-btn { background: #17a2b8; }
.edit-btn { background: #27ae60; }
.delete-btn { background: #dc3545; }

/* Status colors */
.status-confirmed { color: green; font-weight: bold; }
.status-pending { color: orange; font-weight: bold; }
.status-cancelled { color: red; font-weight: bold; }

/* Pagination */
.pagination {
    margin-top: 20px;
    text-align: center;
}
.pagination a {
    padding: 6px 12px;
    margin: 0 2px;
    background: #ddd;
    border-radius: 4px;
    text-decoration: none;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.6);
}
.modal-content {
    width: 40%;
    background: white;
    margin: 10% auto;
    padding: 20px;
    border-radius: 8px;
}
.close {
    float: right;
    cursor: pointer;
    font-size: 22px;
}
</style>
</head>

<body>

<div class="sidebar">
    <h2>Tour Manager</h2>
    <a href="dashboard_tour.php">Dashboard</a>
    <a href="tour.php">Tours</a>
    <a class="active">Reservation</a>
    <a href="booking.php">Booking</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main-content">

<h1>Reservations</h1>
<div style="
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    margin-bottom: 20px;
">

    <!-- LEFT: New Reservation button -->
    <a href="add_reservation.php" 
       style="padding:10px 15px; background:#28a745; color:white;
              border-radius:5px; text-decoration:none;">
        + New Reservation
    </a>

    <!-- RIGHT: Filters -->
    <form method="GET" style="display:flex; gap:10px; align-items:center;">
        <input type="text" name="client" placeholder="Client name" 
               value="<?= $_GET['client'] ?? '' ?>" style="padding:7px;">

        <input type="text" name="tour" placeholder="Tour name" 
               value="<?= $_GET['tour'] ?? '' ?>" style="padding:7px;">

        <select name="status" style="padding:7px;">
            <option value="">All Status</option>
            <option value="pending"   <?= isset($_GET['status']) && $_GET['status']=='pending'?'selected':'' ?>>Pending</option>
            <option value="confirmed" <?= isset($_GET['status']) && $_GET['status']=='confirmed'?'selected':'' ?>>Confirmed</option>
            <option value="cancelled" <?= isset($_GET['status']) && $_GET['status']=='cancelled'?'selected':'' ?>>Cancelled</option>
        </select>

        <button type="submit" style="padding:7px 12px;">Filter</button>
    </form>

</div>

<table>
<tr>
    <th><a class="sort-link" href="?sort=reservation_id&order=<?= $next_order ?>">ID <?= ($sort=='reservation_id') ? ($order=='ASC'?'↑':'↓') : '' ?>
    </a></th>
    <th><a class="sort-link" href="?sort=client_name&order=<?= $next_order ?>">Client <?= ($sort=='client_name') ? ($order=='ASC'?'↑':'↓') : '' ?>
    </a></th>
    <th><a class="sort-link" href="?sort=tour_name&order=<?= $next_order ?>">Tour <?= ($sort=='tour_name') ? ($order=='ASC'?'↑':'↓') : '' ?>
    </a></th>
    <th><a class="sort-link" href="?sort=reservation_status&order=<?= $next_order ?>">Status <?= ($sort=='reservation_status') ? ($order=='ASC'?'↑':'↓') : '' ?>
    </a></th>
    <th>Remark</th>
    <th><a class="sort-link" href="?sort=reserved_at&order=<?= $next_order ?>">Reserved At <?= ($sort=='reserved_at') ? ($order=='ASC'?'↑':'↓') : '' ?>
    </a></th>
    <th><a class="sort-link" href="?sort=confirmed_at&order=<?= $next_order ?>">Confirmed At <?= ($sort=='confirmed_at') ? ($order=='ASC'?'↑':'↓') : '' ?>
    </a></th>
    <th>Actions</th>
</tr>

<?php while ($row = mysqli_fetch_assoc($result)): ?>

<tr>
    <td><?= $row['reservation_id'] ?></td>
    <td><?= $row['client_name'] ?></td>
    <td><?= $row['tour_name'] ?></td>

    <td class="
        <?= ($row['reservation_status']=='confirmed')?'status-confirmed':''; ?>
        <?= ($row['reservation_status']=='pending')?'status-pending':''; ?>
        <?= ($row['reservation_status']=='cancelled')?'status-cancelled':''; ?>
    "><?= ucfirst($row['reservation_status']) ?></td>

    <td><?= $row['remark'] ? $row['remark'] : "<i>Unknown</i>" ?></td>

    <td><?= $row['reserved_at'] ?></td>
    <td><?= $row['confirmed_at'] ? $row['confirmed_at'] : "<i>Not confirmed</i>" ?></td>

    <td>
    <div style="display:flex; flex-direction:column; gap:6px;">
        <a class="action-btn view-btn" onclick='openModal(<?= json_encode($row) ?>)'>View</a>
        <a class="action-btn edit-btn" href="edit_reservation.php?id=<?= $row['reservation_id'] ?>">Edit</a>
        <a class="action-btn delete-btn" onclick="return confirm("Delete?")' href="delete_reservation.php?id=<?= $row['reservation_id'] ?>">Delete</a>
    </div>
</td>
</tr>

<?php endwhile; ?>

</table>

<!-- Pagination -->
<div class="pagination">
<?php for($i=1;$i<=$total_pages;$i++): ?>
    <a href="?page=<?= $i ?>"><?= $i ?></a>
<?php endfor; ?>
</div>

</div>

<!-- Modal Popup -->
<div id="modal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h2>Reservation Details</h2>
        <div id="modal-body"></div>
    </div>
</div>

<script>
function openModal(data){
    document.getElementById('modal-body').innerHTML = `
        <strong>Client:</strong> ${data.client_name}<br>
        <strong>Tour:</strong> ${data.tour_name}<br>
        <strong>Seats:</strong> ${data.reserved_seats}<br>
        <strong>Price/Seat:</strong> ${data.price_per_seat}<br>
        <strong>Total Amount:</strong> ${data.total_amount}<br><br>
        <strong>Status:</strong> <span>${data.reservation_status}</span><br>
        <strong>Payment:</strong> ${data.payment_status}<br><br>
        <strong>Remark:</strong> ${data.remark || "No remark"}<br><br>
        <strong>Reserved At:</strong> ${data.reserved_at}<br>
        <strong>Confirmed At:</strong> ${data.confirmed_at || "Not confirmed"}
    `;
    document.getElementById('modal').style.display = 'block';
}
function closeModal(){
    document.getElementById('modal').style.display='none';
}
</script>

</body>
</html>