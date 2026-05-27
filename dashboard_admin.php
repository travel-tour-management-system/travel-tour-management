<?php
// Travel Tour Management System Dashboard
// Session management
session_start();

// Connect to database
// This file expects a working `/opt/lampp/htdocs/mywebsite/db_connect.php` which
// creates a `$conn` mysqli connection. If your table/column names differ, update
// the queries below accordingly.
include_once __DIR__ . '/includes/dbconnect.php';

// Default fallback values (in case queries fail or tables are named differently)
$stats = [
    'total_tours' => 0,
    'active_bookings' => 0,
    'total_customers' => 0,
    'monthly_revenue' => 0
];

// Ensure arrays exist even if DB connection/queries fail so templates don't warn
$recent_bookings = [];
$available_drivers = [];
$monthly_data = ['labels' => [], 'bookings' => []];

// Reasonable assumptions about schema:
// - `tours` table with `id`
// - `bookings` table with `id, customer_id, tour_id, date, amount, status`
// - `customers` table with `id, name`
// - `payments` table (optional) with `amount, payment_date`

// Fetch stats and data using schema from your database (bookings, clients, tours, drivers)
if (isset($conn) && $conn) {
    // total tours
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tours");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['total_tours'] = (int)$row['cnt']; }

    // active bookings (DB uses lowercase statuses: 'confirmed','pending','cancelled')
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE status IN ('confirmed','pending')");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['active_bookings'] = (int)$row['cnt']; }

    // total customers (table is `clients`)
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM clients");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['total_customers'] = (int)$row['cnt']; }

    // monthly revenue — sum bookings.total_price using created_at
    $month = date('n'); $year = date('Y');
    $res = mysqli_query($conn, "SELECT SUM(total_price) AS total FROM bookings WHERE MONTH(created_at) = $month AND YEAR(created_at) = $year");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['monthly_revenue'] = (float)($row['total'] ?? 0); }

    // Recent bookings (join clients and tours). Limit to 5.
    $recent_bookings = [];
    $sql = "SELECT b.booking_id AS id, COALESCE(c.name, '') AS customer, COALESCE(t.name, '') AS tour, b.created_at AS date, b.total_price AS amount, b.status AS status
            FROM bookings b
            LEFT JOIN clients c ON b.client_id = c.client_id
            LEFT JOIN tours t ON b.tour_id = t.tour_id
            ORDER BY b.created_at DESC
            LIMIT 5";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $recent_bookings[] = [
                'id' => $r['id'],
                'customer' => $r['customer'] ?: '—',
                'tour' => $r['tour'] ?: '—',
                'date' => $r['date'],
                'amount' => $r['amount'] !== null ? $r['amount'] : 0,
                'status' => $r['status'] ?: 'unknown'
            ];
        }
    }

    // Monthly bookings data for the last 11 months (labels and counts) using created_at
    $monthly_data = ['labels' => [], 'bookings' => []];
    $labels = [];
    $counts = [];
    for ($i = 11; $i >= 0; $i--) {
        $t = strtotime("-$i months");
        $labels[] = date('M', $t);
        $year_i = date('Y', $t);
        $month_i = date('n', $t);
        $q = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE MONTH(created_at) = $month_i AND YEAR(created_at) = $year_i");
        $cnt = 0;
        if ($q) { $r = mysqli_fetch_assoc($q); $cnt = (int)($r['cnt'] ?? 0); }
        $counts[] = $cnt;
    }
    $monthly_data['labels'] = $labels;
    $monthly_data['bookings'] = $counts;

    // Available drivers — use drivers table columns (driver_id, driver_name, phone, vehicle, status)
    $available_drivers = [];
    $q = mysqli_query($conn, "SELECT driver_id AS id, driver_name AS name, phone, vehicle, status FROM drivers WHERE status = 'available' LIMIT 100");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $available_drivers[] = [
                'id' => $r['id'],
                'name' => $r['name'],
                'phone' => isset($r['phone']) ? $r['phone'] : '',
                'vehicle' => isset($r['vehicle']) ? $r['vehicle'] : '',
                'status' => isset($r['status']) && $r['status'] ? $r['status'] : 'available'
            ];
        }
    }

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Tour Management Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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

        .logo {
            padding: 0 20px 30px;
            font-size: 24px;
            font-weight: bold;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo-icon {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .nav-menu {
            margin-top: 30px;
        }

        .nav-item {
            padding: 15px 25px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.1);
            border-left-color: #3498db;
        }

        .nav-icon {
            font-size: 20px;
            width: 24px;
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
            font-size: 28px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-title {
            color: #7f8c8d;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.blue { background: #e3f2fd; color: #2196f3; }
        .stat-icon.green { background: #e8f5e9; color: #4caf50; }
        .stat-icon.orange { background: #fff3e0; color: #ff9800; }
        .stat-icon.purple { background: #f3e5f5; color: #9c27b0; }

        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-change {
            font-size: 12px;
            color: #27ae60;
        }

        .stat-change.negative {
            color: #e74c3c;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f5f7fa;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
        }

        .view-all {
            color: #3498db;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        /* Table */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            color: #7f8c8d;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .table td {
            padding: 15px 12px;
            border-bottom: 1px solid #f5f7fa;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-badge.confirmed {
            background: #d4edda;
            color: #155724;
        }

        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-badge.cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        /* Tour List */
        .tour-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f5f7fa;
        }

        .tour-item:last-child {
            border-bottom: none;
        }

        .tour-info h4 {
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .tour-meta {
            font-size: 12px;
            color: #7f8c8d;
        }

        .tour-stats {
            text-align: right;
        }

        .tour-revenue {
            font-weight: 600;
            color: #27ae60;
            font-size: 16px;
        }

        .tour-bookings {
            font-size: 12px;
            color: #7f8c8d;
        }

        .rating {
            color: #f39c12;
            font-size: 14px;
        }

        /* Chart Container */
        .chart-container {
            height: 300px;
            position: relative;
        }

        canvas {
            max-height: 300px;
        }

        /* Action Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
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

        /* Responsive */
        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }

            .main-content {
                margin-left: 70px;
            }

            .nav-item span {
                display: none;
            }

            .logo span {
                display: none;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    
/* --- User menu dropdown (added) --- */
.user-info { position: relative; }
.user-menu-dropdown {
    position: absolute;
    top: 48px;
    right: 0;
    background: #ffffff;
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    box-shadow: 0 8px 16px rgba(0,0,0,0.08);
    min-width: 160px;
    display: none;
    overflow: hidden;
    z-index: 1000;
}
.user-menu-dropdown a {
    display: block;
    padding: 10px 14px;
    text-decoration: none;
    color: #333333;
    font-size: 14px;
}
.user-menu-dropdown a:hover {
    background: #f5f5f5;
}

        
/* --- Beautify the AD icon (added) --- */
.user-avatar {
  background-color: #1abc9c;
  color: white;
  width: 42px;
  height: 42px;
  border-radius: 50%;
  display: flex;
  justify-content: center;
  align-items: center;
  font-weight: bold;
  cursor: pointer;
  transition: all 0.25s ease;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
  position: relative;
}

.user-avatar:hover,
.user-avatar:focus {
  background-color: #16a085;
  transform: scale(1.08);
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
}

.user-avatar:active {
  transform: scale(0.96);
  transition: transform 0.1s;
}

</style>
</head>
<body>
   <div class="sidebar">
    <h2>admin</h2>
    <a href="dashboard_admin.php"class="active">Dashboard</a>
    <a href="tour_admin.php" >Tours</a>
    <a href="booking_admin.php" >Booking</a>
    <a href="client_admin.php">Clients</a>
    <a href="payment.php" >payment</a>
    <a href="employee_management_admin.php">Employee</a>
    <a href="settings.php">settings</a>
    <a href="logout.php" style="margin-top:20px;">Logout</a>
</div>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <h1>Dashboard Overview</h1>
                <div class="user-info">
                    <div class="user-avatar" id="adminAvatar" tabindex="0" aria-haspopup="true" aria-expanded="false">AD</div>
                    <div class="user-menu-dropdown" id="userMenuDropdown" role="menu">
                        <a href="logout.php" role="menuitem">Log Out</a>
                    </div>
                </div>
            </header>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Tours</div>
                            <div class="stat-value"><?php echo $stats['total_tours']; ?></div>
                        </div>
                        
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Active Bookings</div>
                            <div class="stat-value"><?php echo $stats['active_bookings']; ?></div>
                        </div>
                        
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Customers</div>
                            <div class="stat-value"><?php echo $stats['total_customers']; ?></div>
                        </div>
                        
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Monthly Revenue</div>
                            <div class="stat-value">Rs <?php echo number_format($stats['monthly_revenue']); ?></div>
                        </div>
                        
                    </div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Bookings -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Recent Bookings</h2>
                        <a href="#" class="view-all">View All →</a>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Booking ID</th>
                                <th>Customer</th>
                                <th>Tour</th>
                                <th>Date</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_bookings as $booking): ?>
                            <tr>
                                <td><strong><?php echo $booking['id']; ?></strong></td>
                                <td><?php echo $booking['customer']; ?></td>
                                <td><?php echo $booking['tour']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($booking['date'])); ?></td>
                                <td><strong>Rs <?php echo number_format($booking['amount']); ?></strong></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower($booking['status']); ?>">
                                        <?php echo $booking['status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Available Drivers -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Available Drivers</h2>
                        <a href="#" class="view-all">View All →</a>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th>Vehicle</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($available_drivers)): ?>
                                <?php foreach ($available_drivers as $d): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($d['id']); ?></td>
                                    <td><?php echo htmlspecialchars($d['name']); ?></td>
                                    <td><?php echo htmlspecialchars($d['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($d['vehicle']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo strtolower(str_replace(' ', '-', $d['status'])); ?>">
                                            <?php echo htmlspecialchars($d['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5">No drivers available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Revenue Trend removed -->
        </main>
    </div>

    <script>
        // Revenue Trend removed — Chart.js and chart initialization removed.

        // Navigation interactivity
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');
            });
        });
    </script>

<script>
(function() {
    const avatar = document.getElementById('adminAvatar');
    const menu = document.getElementById('userMenuDropdown');
    if (!avatar || !menu) return;

    function setOpen(open) {
        menu.style.display = open ? 'block' : 'none';
        avatar.setAttribute('aria-expanded', String(open));
    }
    function toggle() {
        const isOpen = menu.style.display !== 'block';
        setOpen(isOpen);
    }

    avatar.addEventListener('click', function(e) {
        e.stopPropagation();
        toggle();
    });

    document.addEventListener('click', function() {
        setOpen(false);
    });

    avatar.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') setOpen(false);
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); }
    });
})();
</script>

</body>
</html>