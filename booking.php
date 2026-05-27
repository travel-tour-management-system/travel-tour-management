<?php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';

/* ============================================================
   FLASH MESSAGE
============================================================ */
function flash($msg = null){
    if($msg === null){
        if(!empty($_SESSION['flash'])){
            $tmp = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $tmp;
        }
        return null;
    }
    $_SESSION['flash'] = $msg;
}

function e($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

/* ============================================================
   DRIVER STATUS HELPERS
============================================================ */
function setDriverStatus($conn, $driver_id, $status){
    if(!$driver_id) return;
    $stmt = $conn->prepare("UPDATE drivers SET status=? WHERE driver_id=?");
    if($stmt){
        $stmt->bind_param("si", $status, $driver_id);
        $stmt->execute();
        $stmt->close();
    }
}

function getOldDriver($conn, $booking_id){
    $stmt = $conn->prepare("SELECT driver_id FROM bookings WHERE booking_id=?");
    if(!$stmt) return null;
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $res ? $res['driver_id'] : null;
}

/* ============================================================
   INVOICE HELPERS
============================================================ */
function invoiceExists($conn, $booking_id){
    $stmt = $conn->prepare("SELECT invoice_id FROM invoices WHERE booking_id=? LIMIT 1");
    if(!$stmt) return false;
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $exists = ($res && $res->num_rows > 0);
    $stmt->close();
    return $exists;
}

function generateInvoiceNumber($conn){
    $tries = 0;
    do {
        $invoice_number = "INV-" . date("Y") . "-" . rand(10000,99999);
        $stmt = $conn->prepare("SELECT invoice_id FROM invoices WHERE invoice_number=? LIMIT 1");
        if(!$stmt) return $invoice_number;
        $stmt->bind_param("s", $invoice_number);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = ($res && $res->num_rows > 0);
        $stmt->close();
        $tries++;
    } while($exists && $tries < 5);

    return $invoice_number;
}

function createInvoice($conn, $booking_id){
    if(invoiceExists($conn, $booking_id)) return;

    $stmt = $conn->prepare("SELECT total_price FROM bookings WHERE booking_id=? LIMIT 1");
    if(!$stmt) return;
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if(!$row) return;

    $amount = (float)$row['total_price'];
    $invoice_number = generateInvoiceNumber($conn);

    $stmt = $conn->prepare("
        INSERT INTO invoices (booking_id, invoice_number, amount_due, amount_paid, payment_status, created_at)
        VALUES (?, ?, ?, 0.00, 'unpaid', NOW())
    ");
    if(!$stmt) return;
    $stmt->bind_param("isd", $booking_id, $invoice_number, $amount);
    $stmt->execute();
    $stmt->close();
}

/* ============================================================
   HANDLE POST ACTIONS
============================================================ */
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    if(isset($_POST['action'])){
        $action = $_POST['action'];
        $booking_id = (int)($_POST['booking_id'] ?? 0);
        
        if($action === 'update_status'){
            $status = ($_POST['status'] === 'confirmed') ? 'confirmed' : 'cancelled';
            $oldDriver = getOldDriver($conn, $booking_id);

            if($status === 'cancelled' && $oldDriver){
                setDriverStatus($conn, $oldDriver, "available");
            }

            $stmt = $conn->prepare("UPDATE bookings SET status=? WHERE booking_id=?");
            if($stmt){
                $stmt->bind_param("si", $status, $booking_id);
                $stmt->execute();
                $stmt->close();
            }

            if($status === 'confirmed' && !invoiceExists($conn, $booking_id)){
                createInvoice($conn, $booking_id);
            }

            flash("Booking #$booking_id status updated.");
            
        } elseif($action === 'edit'){
            $client_id = (int)$_POST['client_id'];
            $tour_id = (int)$_POST['tour_id'];
            $driver_id = (isset($_POST['driver_id']) && $_POST['driver_id'] !== '') ? (int)$_POST['driver_id'] : null;
            $participants = max(1, (int)$_POST['participants']);

            $oldDriver = getOldDriver($conn, $booking_id);

            // Get tour price
            $stmt = $conn->prepare("SELECT price FROM tours WHERE tour_id=? LIMIT 1");
            if($stmt){
                $stmt->bind_param("i", $tour_id);
                $stmt->execute();
                $res = $stmt->get_result();
                if($res->num_rows > 0){
                    $price = $res->fetch_assoc()['price'];
                    $total = $price * $participants;

                    // Update booking
                    if ($driver_id === null) {
                        $stmt = $conn->prepare("UPDATE bookings SET client_id=?, tour_id=?, participants=?, total_price=?, driver_id=NULL WHERE booking_id=?");
                        if($stmt){
                            $stmt->bind_param("iiidi", $client_id, $tour_id, $participants, $total, $booking_id);
                            $stmt->execute();
                            $stmt->close();
                        }
                    } else {
                        $stmt = $conn->prepare("UPDATE bookings SET client_id=?, tour_id=?, participants=?, total_price=?, driver_id=? WHERE booking_id=?");
                        if($stmt){
                            $stmt->bind_param("iiidii", $client_id, $tour_id, $participants, $total, $driver_id, $booking_id);
                            $stmt->execute();
                            $stmt->close();
                        }
                    }

                    // Update driver status
                    if($oldDriver != $driver_id){
                        if($oldDriver) setDriverStatus($conn, $oldDriver, "available");
                        if($driver_id) setDriverStatus($conn, $driver_id, "on tour");
                    }

                    flash("Booking #$booking_id updated.");
                }
                $stmt->close();
            }
            
        } elseif($action === 'delete'){
            $oldDriver = getOldDriver($conn, $booking_id);

            $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id=?");
            if($stmt){
                $stmt->bind_param("i", $booking_id);
                $stmt->execute();
                $stmt->close();
            }

            if($oldDriver){
                setDriverStatus($conn, $oldDriver, "available");
            }

            flash("Booking #$booking_id deleted.");
        }
        
        header("Location: booking.php");
        exit;
    }
}

/* ============================================================
   FETCH DATA FOR DISPLAY
============================================================ */
$clients = $conn->query("SELECT * FROM clients ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$tours   = $conn->query("SELECT * FROM tours ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$drivers = $conn->query("SELECT * FROM drivers ORDER BY driver_name")->fetch_all(MYSQLI_ASSOC);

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

$message = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Management</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
            display: flex;
        }
        
        /* Sidebar Styles */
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

        .logo {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo-icon {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .logo-text {
            font-size: 20px;
            font-weight: 700;
            color: #60a5fa;
        }

        .nav-menu {
            padding: 20px 0;
        }

        .nav-item {
            padding: 14px 25px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(96, 165, 250, 0.1);
            border-left-color: #60a5fa;
            color: #60a5fa;
        }

        .nav-icon {
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .header h1 {
            color: #333;
            margin-bottom: 5px;
        }
        
        /* Message */
        .message {
            padding: 12px 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        /* Table */
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #495057;
            border-bottom: 2px solid #dee2e6;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }
        
        tr:hover {
            background-color: #f8f9fa;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .confirmed { background: #d4edda; color: #155724; }
        .cancelled { background: #f8d7da; color: #721c24; }
        
        .driver-status {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .available { background: #d4edda; color: #155724; }
        .on-tour { background: #fff3cd; color: #856404; }
        .inactive { background: #e2e3e5; color: #383d41; }
        
        /* Buttons */
        .btn {
            padding: 6px 12px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            margin: 2px;
            transition: all 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .btn-whatsapp {
            background: #25D366;
            color: white;
        }
        
        .btn-edit {
            background: #007bff;
            color: white;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-status {
            background: #6c757d;
            color: white;
            padding: 4px 8px;
        }
        
        .btn-dashboard {
            background: #28a745;
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ced4da;
            border-radius: 4px;
        }
        
        .modal-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }
        
        .modal-actions .btn {
            flex: 1;
            padding: 10px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            .main-content {
                margin-left: 200px;
                padding: 15px;
            }
        }
        
        @media (max-width: 576px) {
            .sidebar {
                width: 60px;
            }
            .logo {
                font-size: 1rem;
                padding: 15px 5px;
            }
            .logo:after {
                content: "TM";
            }
            .nav-item a span {
                display: none;
            }
            .main-content {
                margin-left: 60px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">Tour Manager</div>
        <nav class="nav-menu">
            <a href="dashboard_tour.php">Dashboard</a>
           <a href="tours.php">Tours</a>
            <a href="reservation.php">Reservation</a>
            <a href="booking.php "class="active">Bookings</a>
            
            <div class="nav-item"><a href="logout.php">Logout</a></div>
        </nav>
    </aside>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Booking Management</h1>
            <p>Manage all tour bookings and driver assignments</p>
        </div>
        
        <a href="dashboard_tour.php" class="btn-dashboard">← Back to Dashboard</a>
        
        <?php if($message): ?>
            <div class="message"><?= e($message) ?></div>
        <?php endif; ?>
        
        <div class="table-container">
            <h3>All Bookings</h3>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Tour</th>
                        <th>Driver</th>
                        <th>Participants</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($bookings as $b): ?>
                    <tr>
                        <td><strong>#<?= e($b['booking_id']) ?></strong></td>
                        <td><?= e($b['client_name']) ?></td>
                        <td><?= e($b['tour_name']) ?></td>
                        <td>
                            <?php if(!empty($b['driver_name'])): ?>
                                <div><?= e($b['driver_name']) ?></div>
                                <?php 
                                    $ds = $b['driver_status'] ?? 'available';
                                    $cls = str_replace(' ', '-', strtolower($ds));
                                ?>
                                <span class="driver-status <?= e($cls) ?>">
                                    <?= e(ucfirst($ds)) ?>
                                </span>
                            <?php else: ?>
                                <span style="color: #999;">Not Assigned</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($b['participants']) ?></td>
                        <td><strong>Rs <?= number_format($b['total_price'], 2) ?></strong></td>
                        <td>
                            <span class="status-badge <?= e($b['status']) ?>">
                                <?= e(ucfirst($b['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                                <!-- WhatsApp -->
                                <?php if(!empty($b['driver_phone'])): 
                                    $driverPhone = "230" . preg_replace('/\D/', '', $b['driver_phone']);
                                    $msg = "Booking #" . $b['booking_id'] . " - " . $b['client_name'];
                                    $whatsappUrl = "https://wa.me/$driverPhone?text=" . urlencode($msg);
                                ?>
                                    <a href="<?= $whatsappUrl ?>" target="_blank" class="btn btn-whatsapp">
                                        WhatsApp
                                    </a>
                                <?php endif; ?>
                                
                                <!-- Status Update -->
                                <form method="post" style="display: inline;">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="booking_id" value="<?= e($b['booking_id']) ?>">
                                    <select name="status" onchange="this.form.submit()" class="btn btn-status">
                                        <option value="confirmed" <?= $b['status']==='confirmed' ? 'selected' : '' ?>>Confirm</option>
                                        <option value="cancelled" <?= $b['status']==='cancelled' ? 'selected' : '' ?>>Cancel</option>
                                    </select>
                                </form>
                                
                                <!-- Edit Button -->
                                <button class="btn btn-edit" 
                                    onclick="openEditModal(
                                        '<?= e($b['booking_id']) ?>',
                                        '<?= e($b['client_id']) ?>',
                                        '<?= e($b['tour_id']) ?>',
                                        '<?= e($b['driver_id'] ?? '') ?>',
                                        '<?= e($b['participants']) ?>'
                                    )">
                                    Edit
                                </button>
                                
                                <!-- Delete Button -->
                                <form method="post" onsubmit="return confirm('Delete booking #<?= e($b['booking_id']) ?>?');" style="display: inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="booking_id" value="<?= e($b['booking_id']) ?>">
                                    <button type="submit" class="btn btn-delete">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <?php if(empty($bookings)): ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 30px; color: #999;">
                                No bookings found
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div class="modal" id="editModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Booking #<span id="modalBookingId"></span></h3>
            </div>
            
            <form method="post" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_booking_id" name="booking_id">
                
                <div class="form-group">
                    <label>Client:</label>
                    <select id="edit_client" name="client_id" required>
                        <?php foreach($clients as $c): ?>
                            <option value="<?= e($c['client_id']) ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Tour:</label>
                    <select id="edit_tour" name="tour_id" required>
                        <?php foreach($tours as $t): ?>
                            <option value="<?= e($t['tour_id']) ?>"><?= e($t['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Driver:</label>
                    <select id="edit_driver" name="driver_id">
                        <option value="">No Driver</option>
                        <?php foreach($drivers as $d): 
                            $status = strtolower(trim($d['status'] ?? ''));
                            $disabled = ($status === 'on tour' || $status === 'inactive');
                        ?>
                            <option value="<?= e($d['driver_id']) ?>" <?= $disabled ? 'disabled' : '' ?>>
                                <?= e($d['driver_name']) ?> (<?= e($d['vehicle'] ?? 'No vehicle') ?>)
                                <?php if($status): ?> - <?= e(ucfirst($status)) ?><?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Participants:</label>
                    <input type="number" id="edit_participants" name="participants" min="1" required>
                </div>
                
                <div class="modal-actions">
                    <button type="submit" class="btn btn-edit">Save Changes</button>
                    <button type="button" class="btn btn-delete" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openEditModal(bookingId, clientId, tourId, driverId, participants) {
            document.getElementById('modalBookingId').textContent = bookingId;
            document.getElementById('edit_booking_id').value = bookingId;
            document.getElementById('edit_client').value = clientId;
            document.getElementById('edit_tour').value = tourId;
            document.getElementById('edit_driver').value = driverId || '';
            document.getElementById('edit_participants').value = participants;
            
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditModal();
            }
        });
        
        // Auto-focus first field when modal opens
        document.addEventListener('DOMContentLoaded', function() {
            const editModal = document.getElementById('editModal');
            if (editModal) {
                editModal.addEventListener('shown', function() {
                    document.getElementById('edit_client').focus();
                });
            }
        });
    </script>
</body>
</html>