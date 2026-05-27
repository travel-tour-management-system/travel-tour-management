<?php
// Travel Tour Management System - Tour Manager Dashboard
session_start();

// Simple logout handler: redirect to the work/FINAL index when requested
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    // Destroy session
    session_unset();
    session_destroy();

    // Redirect to login/home
    header('Location: /intern/');
    exit();
}
// Connect to database
include_once __DIR__ . '/includes/dbconnect.php';

// Default values
$stats = [
    'total_tours' => 0,
    'active_bookings' => 0,
    'pending_bookings' => 0,
    'confirmed_bookings' => 0,
    'total_revenue' => 0,
    'monthly_revenue' => 0
];

$recent_bookings = [];
$upcoming_tours = [];
$booking_trends = ['labels' => [], 'data' => []];

// Fetch data from database
if (isset($conn) && $conn) {
    // Total tours
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tours");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['total_tours'] = (int)$row['cnt']; }

    // Active bookings (confirmed)
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE status = 'confirmed'");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['active_bookings'] = (int)$row['cnt']; }

    // Pending bookings
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE status = 'pending'");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['pending_bookings'] = (int)$row['cnt']; }

    // Confirmed bookings
    $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE status = 'confirmed'");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['confirmed_bookings'] = (int)$row['cnt']; }

    // Total revenue
    $res = mysqli_query($conn, "SELECT SUM(total_price) AS total FROM bookings WHERE status = 'confirmed'");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['total_revenue'] = (float)($row['total'] ?? 0); }

    // Monthly revenue
    $month = date('n'); $year = date('Y');
    $res = mysqli_query($conn, "SELECT SUM(total_price) AS total FROM bookings WHERE MONTH(created_at) = $month AND YEAR(created_at) = $year AND status = 'confirmed'");
    if ($res) { $row = mysqli_fetch_assoc($res); $stats['monthly_revenue'] = (float)($row['total'] ?? 0); }

    // Recent bookings with client and tour details
    $sql = "SELECT b.booking_id, b.participants, b.total_price, b.status, b.created_at,
                   c.name AS client_name, c.email AS client_email, c.phone AS client_phone,
                   t.name AS tour_name, t.destination, t.price AS tour_price
            FROM bookings b
            LEFT JOIN clients c ON b.client_id = c.client_id
            LEFT JOIN tours t ON b.tour_id = t.tour_id
            ORDER BY b.created_at DESC
            LIMIT 8";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $recent_bookings[] = [
                'id' => $row['booking_id'],
                'client_name' => $row['client_name'],
                'client_email' => $row['client_email'],
                'client_phone' => $row['client_phone'],
                'tour_name' => $row['tour_name'],
                'destination' => $row['destination'],
                'participants' => $row['participants'],
                'total_price' => $row['total_price'],
                'tour_price' => $row['tour_price'],
                'status' => $row['status'],
                'created_at' => $row['created_at']
            ];
        }
    }

    // Upcoming tours - MODIFIED: Added category and place fields
    $upcoming_tours = [];
    $sql = "SELECT tour_id, name, destination, category, place, price, duration, created_at,
                   (SELECT COUNT(*) FROM bookings WHERE tour_id = tours.tour_id AND status = 'confirmed') AS confirmed_bookings
            FROM tours
            ORDER BY created_at DESC
            LIMIT 6";
    $res = mysqli_query($conn, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $upcoming_tours[] = [
                'id' => $row['tour_id'],
                'name' => $row['name'],
                'destination' => $row['destination'],
                'category' => $row['category'],
                'place' => $row['place'],
                'price' => $row['price'],
                'duration' => (int)$row['duration'],
                'created_at' => $row['created_at'],
                'confirmed_bookings' => (int)$row['confirmed_bookings']
            ];
        }
    }

    // Booking trends for chart (last 6 months)
    $booking_trends = ['labels' => [], 'data' => []];
    for ($i = 5; $i >= 0; $i--) {
        $date = date('Y-m', strtotime("-$i months"));
        $month_name = date('M Y', strtotime("-$i months"));
        $year_month = date('Y-m', strtotime("-$i months"));
        
        list($year, $month) = explode('-', $year_month);
        $res = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM bookings WHERE YEAR(created_at) = $year AND MONTH(created_at) = $month");
        $count = 0;
        if ($res) { 
            $row = mysqli_fetch_assoc($res); 
            $count = (int)($row['cnt'] ?? 0); 
        }
        
        $booking_trends['labels'][] = $month_name;
        $booking_trends['data'][] = $count;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tour Manager Dashboard - Travel Tour System</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8fafc;
            color: #334155;
            line-height: 1.6;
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
            margin-left: 260px;
            flex: 1;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 25px 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #0f172a;
            font-size: 28px;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .user-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border-left: 4px solid;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px -4px rgba(0,0,0,0.15);
        }

        .stat-card.tours { border-left-color: #3b82f6; }
        .stat-card.bookings { border-left-color: #10b981; }
        .stat-card.pending { border-left-color: #f59e0b; }
        .stat-card.revenue { border-left-color: #8b5cf6; }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .stat-title {
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .stat-icon.tours { background: #dbeafe; color: #3b82f6; }
        .stat-icon.bookings { background: #dcfce7; color: #10b981; }
        .stat-icon.pending { background: #fef3c7; color: #f59e0b; }
        .stat-icon.revenue { background: #f3e8ff; color: #8b5cf6; }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 5px;
        }

        .stat-change {
            font-size: 13px;
            color: #10b981;
            font-weight: 600;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f1f5f9;
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
        }

        .view-all {
            color: #3b82f6;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.3s;
        }

        .view-all:hover {
            color: #1d4ed8;
        }

        /* Tables */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 14px 12px;
            background: #f8fafc;
            color: #64748b;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
        }

        .table td {
            padding: 16px 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        .table tr:hover {
            background: #f8fafc;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.confirmed {
            background: #dcfce7;
            color: #166534;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.cancelled {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Tour Items - MODIFIED for new layout */
        .tour-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .tour-item:last-child {
            border-bottom: none;
        }

        .tour-info h4 {
            color: #0f172a;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .tour-meta {
            font-size: 13px;
            color: #64748b;
        }

        .tour-stats {
            text-align: right;
        }

        .tour-revenue {
            font-weight: 700;
            color: #10b981;
            font-size: 16px;
        }

        .tour-bookings {
            font-size: 12px;
            color: #64748b;
        }

        /* Badge styles for category and place */
        .category-badge {
            padding: 4px 10px;
            background: #f1f5f9;
            color: #64748b;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .place-badge {
            padding: 4px 10px;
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

        /* Chart Container */
        .chart-container {
            height: 300px;
            position: relative;
            margin-top: 10px;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-top: 25px;
        }

        .action-btn {
            background: white;
            border: 2px solid #e2e8f0;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }

        .action-btn:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.15);
        }

        .action-icon {
            font-size: 32px;
            margin-bottom: 10px;
            color: #3b82f6;
        }

        .action-text {
            font-weight: 600;
            color: #0f172a;
        }

        /* Responsive */
        @media (max-width: 1200px) {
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

        /* User Menu Dropdown */
        .user-menu-dropdown {
            position: absolute;
            top: 60px;
            right: 0;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            min-width: 180px;
            display: none;
            overflow: hidden;
            z-index: 1000;
        }

        .user-menu-dropdown a {
            display: block;
            padding: 12px 16px;
            text-decoration: none;
            color: #334155;
            font-size: 14px;
            font-weight: 500;
            transition: background 0.3s;
        }

        .user-menu-dropdown a:hover {
            background: #f1f5f9;
        }
    </style>
</head>
<body>
    <div class="container">
        
        <div class="sidebar">
            <h2>Tour Manager</h2>

            <a href="dashboard_tour.php" class="active">Dashboard</a>
            <a href="tour.php">Tours</a>
            <a href="reservation.php">Reservation</a>
            <a href="booking.php">Booking</a>
            <a href="logout.php" style="margin-top:20px;">Logout</a>
        </div>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <h1>Tour Manager Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar" id="userAvatar" tabindex="0">
                        TM
                    </div>
                    <div class="user-menu-dropdown" id="userMenuDropdown">
                        <a href="logout.php" role="menuitem">Log Out</a>
                    </div>
                </div>
            </header>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card tours">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Total Tours</div>
                            <div class="stat-value"><?php echo $stats['total_tours']; ?></div>
                            <div class="stat-change">+12% from last month</div>
                        </div>
                    </div>
                </div>

                <div class="stat-card bookings">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Active Bookings</div>
                            <div class="stat-value"><?php echo $stats['active_bookings']; ?></div>
                            <div class="stat-change">+8% from last week</div>
                        </div>
                    </div>
                </div>

                <div class="stat-card pending">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Pending Bookings</div>
                            <div class="stat-value"><?php echo $stats['pending_bookings']; ?></div>
                            <div class="stat-change">Requires attention</div>
                        </div>
                    </div>
                </div>

                <div class="stat-card revenue">
                    <div class="stat-header">
                        <div>
                            <div class="stat-title">Monthly Revenue</div>
                            <div class="stat-value">Rs <?php echo number_format($stats['monthly_revenue']); ?></div>
                            <div class="stat-change">+15% from last month</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Left Column -->
                <div>
                    <!-- Recent Bookings -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">Recent Bookings</h2>
                            <a href="bookings.php" class="view-all">View All →</a>
                        </div>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Client</th>
                                    <th>Tour</th>
                                    <th>Participants</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_bookings as $booking): ?>
                                <tr>
                                    <td><strong>#<?php echo $booking['id']; ?></strong></td>
                                    <td>
                                        <div><strong><?php echo htmlspecialchars($booking['client_name']); ?></strong></div>
                                        <div style="font-size: 12px; color: #64748b;"><?php echo htmlspecialchars($booking['client_email']); ?></div>
                                    </td>
                                    <td>
                                        <div><strong><?php echo htmlspecialchars($booking['tour_name']); ?></strong></div>
                                        <div style="font-size: 12px; color: #64748b;"><?php echo htmlspecialchars($booking['destination']); ?></div>
                                    </td>
                                    <td><?php echo $booking['participants']; ?> people</td>
                                    <td><strong>Rs <?php echo number_format($booking['total_price']); ?></strong></td>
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

                    <!-- Booking Trends Chart -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">Booking Trends</h2>
                        </div>
                        <div class="chart-container">
                            <canvas id="bookingChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div>
                    <!-- Upcoming Tours - MODIFIED: Now shows only Tour Name, Destination, Category, Place -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">Upcoming Tours</h2>
                            <a href="tour.php" class="view-all">View All →</a>
                        </div>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Tour Name</th>
                                    <th>Destination</th>
                                    <th>Category</th>
                                    <th>Place</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($upcoming_tours as $tour): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($tour['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($tour['destination']); ?></td>
                                    <td>
                                        <span class="category-badge">
                                            <?php echo htmlspecialchars(ucfirst($tour['category'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="place-badge place-<?php echo htmlspecialchars($tour['place']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($tour['place'])); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">Quick Actions</h2>
                        </div>
                        <div class="quick-actions">
                            <a href="add_tour.php" class="action-btn">
                                <div class="action-icon">➕</div>
                                <div class="action-text">Add New Tour</div>
                            </a>
                            <a href="booking.php" class="action-btn">
                                <div class="action-icon">📝</div>
                                <div class="action-text">Update Booking</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Booking Trends Chart
        const bookingCtx = document.getElementById('bookingChart').getContext('2d');
        const bookingChart = new Chart(bookingCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($booking_trends['labels']); ?>,
                datasets: [{
                    label: 'Bookings',
                    data: <?php echo json_encode($booking_trends['data']); ?>,
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Navigation interactivity
        document.querySelectorAll('.nav-item').forEach(item => {
            item.addEventListener('click', function() {
                document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // User menu dropdown
        const avatar = document.getElementById('userAvatar');
        const menu = document.getElementById('userMenuDropdown');

        avatar.addEventListener('click', function(e) {
            e.stopPropagation();
            menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        });

        document.addEventListener('click', function() {
            menu.style.display = 'none';
        });
    </script>
</body>
</html>