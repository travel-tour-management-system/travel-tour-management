<?php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';

function e($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

/* ============================================================
   FETCH DATA FOR DISPLAY ONLY
============================================================ */
$bookings = $conn->query("
    SELECT b.*,
           c.name AS client_name,
           t.name AS tour_name,
           d.driver_name,
           d.phone AS driver_phone,
           d.vehicle AS driver_vehicle,
           d.status AS driver_status
    FROM bookings b
    JOIN clients c ON b.client_id=c.client_id
    JOIN tours t ON b.tour_id=t.tour_id
    LEFT JOIN drivers d ON b.driver_id=d.driver_id
    ORDER BY b.created_at DESC
")->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html>
<head>
<title>Bookings</title>
<meta charset="utf-8">
<style>
body{font-family:Arial,Helvetica,sans-serif;margin:20px;}
table{width:100%;border-collapse:collapse;}
th,td{padding:8px;border:1px solid #ddd;text-align:left;vertical-align:middle;}
th{background:#f5f5f5;}
.status-badge {padding:5px 10px;border-radius:12px;font-size:12px;font-weight:700;color:white;display:inline-block;}
.status-available{background:green;}
.status-on-tour{background:orange;}
.status-inactive{background:gray;}
.btn{padding:6px 10px;color:white;border:none;border-radius:4px;cursor:pointer;margin-right:6px;}
.btn:hover{opacity:0.9;}
</style>
</head>
<body>

<h1>Bookings</h1>
<a href="dashboard_admin.php"><button class="btn" style="background:#008CBA;">Return to Dashboard</button></a>

<h2>Booking List</h2>

<table>
<tr>
    <th>ID</th>
    <th>Client</th>
    <th>Tour</th>
    <th>Driver</th>
    <th>Driver Status</th>
    <th>Vehicle</th>
    <th>Phone</th>
    <th>Participants</th>
    <th>Total (Rs)</th>
    <th>Status</th>
</tr>

<?php foreach($bookings as $b): ?>
<tr>
    <td><?= e($b['booking_id']) ?></td>
    <td><?= e($b['client_name']) ?></td>
    <td><?= e($b['tour_name']) ?></td>
    <td><?= e($b['driver_name'] ?: '—') ?></td>

    <td>
        <?php if(!empty($b['driver_name'])): 
            $ds = $b['driver_status'] ?? 'available';
            $cls = 'status-' . str_replace(' ', '-', strtolower($ds));
        ?>
            <span class="status-badge <?= e($cls) ?>"><?= e(ucfirst($ds)) ?></span>
        <?php else: ?>
            —
        <?php endif; ?>
    </td>

    <td><?= e($b['driver_vehicle'] ?: '—') ?></td>
    <td><?= e($b['driver_phone'] ?: '—') ?></td>
    <td><?= e($b['participants']) ?></td>
    <td><?= number_format($b['total_price'],2) ?></td>
    <td><?= e($b['status']) ?></td>
</tr>
<?php endforeach; ?>
</table>

</body>
</html>
