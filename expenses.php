<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// DB Connection
include_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

if (!$conn) {
    die("Database connection error");
}

$user_id = $_SESSION['user_id'];

// Handle success/error messages
$success_msg = '';
$error_msg = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] == '1') {
        $success_msg = 'Expense added successfully!';
    } elseif ($_GET['success'] == 'updated') {
        $success_msg = 'Expense updated successfully!';
    } elseif ($_GET['success'] == 'deleted') {
        $success_msg = 'Expense deleted successfully!';
    }
}
if (isset($_GET['error'])) {
    $error_msg = 'An error occurred. Please try again.';
}

// Handle filters and search
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$amount_min = isset($_GET['amount_min']) ? $_GET['amount_min'] : '';
$amount_max = isset($_GET['amount_max']) ? $_GET['amount_max'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
// ADDED: Payment Method Filter
$payment_method_filter = isset($_GET['payment_method_filter']) ? $_GET['payment_method_filter'] : '';


// Build WHERE clause
$where_conditions = [];
$params = [];
$types = '';

if ($category_filter) {
    $where_conditions[] = "e.category = ?";
    $params[] = $category_filter;
    $types .= 's';
}

if ($payment_method_filter) {
    // ADDED: Payment Method filter condition
    $where_conditions[] = "e.payment_method = ?";
    $params[] = $payment_method_filter;
    $types .= 's';
}

if ($date_from) {
    $where_conditions[] = "e.expense_date >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if ($date_to) {
    $where_conditions[] = "e.expense_date <= ?";
    $params[] = $date_to;
    $types .= 's';
}

if ($amount_min !== '') {
    $where_conditions[] = "e.amount >= ?";
    $params[] = $amount_min;
    $types .= 'd';
}

if ($amount_max !== '') {
    $where_conditions[] = "e.amount <= ?";
    $params[] = $amount_max;
    $types .= 'd';
}

// Search for description
if ($search) {
    $where_conditions[] = "e.description LIKE ?";
    $search_param = "%$search%";
    $params[] = $search_param;
    $types .= 's';
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Fetch expenses with user names
$expenses = [];
$sql = "SELECT e.*, u.username, u.full_name 
        FROM expenses e 
        LEFT JOIN users u ON e.recorded_by = u.user_id 
        $where_clause 
        ORDER BY e.expense_date DESC, e.created_at DESC";
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $expenses[] = $row;
        }
        $stmt->close();
    }
} else {
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $expenses[] = $row;
        }
    }
}

// Calculate summary totals
$today = date('Y-m-d');
$month_start = date('Y-m-01');
$year_start = date('Y-01-01');

// Today's expenses
$q = $conn->query("SELECT SUM(amount) AS total FROM expenses WHERE expense_date = '$today'");
$today_total = $q->fetch_assoc()['total'] ?? 0;

// This month's expenses
$q = $conn->query("SELECT SUM(amount) AS total FROM expenses WHERE expense_date >= '$month_start'");
$month_total = $q->fetch_assoc()['total'] ?? 0;

// This year's expenses
$q = $conn->query("SELECT SUM(amount) AS total FROM expenses WHERE expense_date >= '$year_start'");
$year_total = $q->fetch_assoc()['total'] ?? 0;

// Category-wise totals
$category_totals = [];
$q = $conn->query("SELECT category, SUM(amount) AS total FROM expenses GROUP BY category ORDER BY total DESC");
while ($row = $q->fetch_assoc()) {
    $category_totals[] = $row;
}

// Category labels for display
$category_labels = [
    'fuel' => 'Fuel',
    'vehicle_maintenance' => 'Vehicle Maintenance',
    'office_supplies' => 'Office Supplies',
    'utilities' => 'Utilities',
    'marketing' => 'Marketing',
    'insurance' => 'Insurance',
    'staff_expenses' => 'Staff Expenses',
    'other' => 'Other'
];

// Payment method labels
$payment_method_labels = [
    'cash' => 'Cash',
    'bank_transfer' => 'Bank Transfer',
    'credit_card' => 'Credit Card',
    'cheque' => 'Cheque'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Expenses Management</title>

<style>
    :root {
        --sidebar-width: 260px;
        --primary-color: #3498db;
        --secondary-color: #2c3e50;
        --success-color: #27ae60;
        --danger-color: #e74c3c;
        --bg-light: #f5f7fa;
        --card-bg: white;
        --text-color: #333;
        --light-text: #666;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: var(--bg-light);
        color: var(--text-color);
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

.logo {
    padding: 0 20px 30px;
    font-size: 22px;
    font-weight: bold;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}


    .nav-menu {
        margin-top: 30px;
    }

    .nav-item {
        padding: 15px 25px;
        transition: 0.3s;
        border-left: 3px solid transparent;
    }

    .nav-item:hover,
    .nav-item.active {
        background: rgba(255,255,255,0.1);
        border-left-color: var(--primary-color);
    }

    .nav-item a {
        text-decoration: none;
        color: white;
        display: block;
        font-size: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    /* Main Content */
    .main-content {
        margin-left: 260px;
        flex: 1;
        padding: 30px;
    }

    .header {
        background: var(--card-bg);
        padding: 20px 30px;
        border-radius: 10px;
        margin-bottom: 30px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .header h1 {
        color: var(--secondary-color);
        font-size: 28px;
    }

    /* Buttons */
    .btn {
        background: var(--primary-color);
        color: white;
        padding: 10px 20px;
        border: none;
        border-radius: 6px;
        text-decoration: none;
        display: inline-block;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.3s, transform 0.1s;
    }

    .btn:hover {
        background: #2980b9;
    }

    .btn-success {
        background: var(--success-color);
    }

    .btn-success:hover {
        background: #229954;
    }

    .btn-danger {
        background: var(--danger-color);
    }

    .btn-danger:hover {
        background: #c0392b;
    }
    
    .btn-secondary {
        background: #95a5a6; /* Clear button color */
    }

    .btn-secondary:hover {
        background: #7f8c8d;
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 12px;
    }

    /* Summary Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px,1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: var(--card-bg);
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        border-left: 5px solid var(--primary-color);
    }

    .stat-title { 
        font-size: 14px; 
        color: var(--light-text); 
        margin-bottom: 5px;
        font-weight: 600;
    }

    .stat-value { 
        font-size: 30px; 
        font-weight: 700; 
        color: var(--secondary-color);
    }

    /* Filters Card & General Card */
    .card {
        background: var(--card-bg);
        padding: 25px;
        border-radius: 10px;
        margin-bottom: 25px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .card-title {
        font-size: 20px;
        font-weight: 600;
        margin-bottom: 20px;
        color: var(--secondary-color);
        padding-bottom: 10px;
        border-bottom: 1px solid #eee;
    }

    .filter-form {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px 20px;
        margin-bottom: 15px;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
    }

    .filter-group label {
        font-size: 13px;
        color: var(--light-text);
        margin-bottom: 5px;
        font-weight: 600;
    }

    .filter-group input,
    .filter-group select {
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
        transition: border-color 0.3s;
    }

    .filter-group input:focus,
    .filter-group select:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
    }

    .filter-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
        padding-top: 10px;
        border-top: 1px solid #eee;
    }

    .search-bar {
        display: flex;
        gap: 10px;
        margin-bottom: 15px;
    }

    .search-bar input {
        flex: 1;
        padding: 10px;
        border: 1px solid #ddd;
        border-radius: 6px;
        font-size: 14px;
    }

    .search-bar button {
        /* Reuses .btn styling */
    }

    /* Table */
    .table-container {
        overflow-x: auto;
    }

    .table {
        width: 100%;
        border-collapse: separate; /* Use separate for rounded corners */
        border-spacing: 0;
    }

    .table th, .table td {
        padding: 15px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }
    
    /* Rounded corners for table header */
    .table th:first-child { border-top-left-radius: 8px; }
    .table th:last-child { border-top-right-radius: 8px; }

    .table th {
        background: #eef1f5;
        font-size: 12px;
        text-transform: uppercase;
        font-weight: 700;
        color: var(--light-text);
        border-top: none;
    }

    .table tr:last-child td {
        border-bottom: none;
    }

    .table tbody tr:hover {
        background: #fcfdff;
    }

    /* Status/Badge Styles */
    .category-badge, .status-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        display: inline-block;
        white-space: nowrap;
    }

    /* Category Badges (as previously defined) */
    .category-badge.fuel { background: #fff3cd; color: #856404; }
    .category-badge.vehicle_maintenance { background: #d1ecf1; color: #0c5460; }
    .category-badge.office_supplies { background: #d4edda; color: #155724; }
    .category-badge.utilities { background: #cfe2ff; color: #084298; }
    .category-badge.marketing { background: #f8d7da; color: #721c24; }
    .category-badge.insurance { background: #e2e3e5; color: #41464b; }
    .category-badge.staff_expenses { background: #ffe0b2; color: #fb8c00; } /* Updated color */
    .category-badge.other { background: #e7d4f8; color: #6f42c1; }

    /* Action Links */
    .action-links {
        display: flex;
        gap: 15px;
    }

    .action-links a {
        color: var(--primary-color);
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        transition: color 0.2s;
    }

    .action-links a:hover {
        color: #2980b9;
    }

    .action-links .delete-link {
        color: var(--danger-color);
    }
    
    .action-links .delete-link:hover {
        color: #c0392b;
    }

.user-area { display: flex; align-items: center; gap: 12px; }
.user-avatar {
    min-width: 42px; height: 42px; border-radius: 50%;
    background: linear-gradient(135deg, #4dabf7 0%, #228be6 100%);
    color: white; display: flex; align-items: center; justify-content: center;
    font-weight: 700;
}
    /* Category Totals (re-styled to match general card look) */
    .category-totals {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 15px;
        margin-top: 10px;
    }

    .category-item {
        background: var(--bg-light);
        padding: 15px;
        border-radius: 6px;
        border-left: 4px solid var(--primary-color);
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .category-item-label {
        font-size: 12px;
        color: var(--light-text);
        margin-bottom: 5px;
        font-weight: 600;
    }

    .category-item-value {
        font-size: 18px;
        font-weight: 700;
        color: var(--secondary-color);
    }

    /* Alerts */
    .alert {
        padding: 12px 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 600;
    }

    .alert-success {
        background: #e8f5e9;
        color: #388e3c;
        border: 1px solid #c8e6c9;
    }

    .alert-error {
        background: #ffebee;
        color: #d32f2f;
        border: 1px solid #ffcdd2;
    }
</style>
</head>

<body>
<div class="container">

    <aside class="sidebar">
        <div class="logo">Accountant</div>

        <nav class="nav-menu">
            <div class="nav-item"><a href="dashboard_accountant.php">Dashboard</a></div>
            <div class="nav-item"><a href="invoice.php">Invoices</a></div>
            <div class="nav-item active"><a href="expenses.php">Expenses</a></div>
            <div class="nav-item"><a href="payments.php">Payments</a></div>
            <div class="nav-item"><a href="payroll.php">Payroll</a></div>
            <div class="nav-item"><a href="financial_overview.php">Financial Reports</a></div>
        </nav>
    </aside>

    <main class="main-content">

        <header class="header">
            <h1>Expenses Management</h1>
            <a href="add_expense.php" class="btn btn-success">+ Add Expense</a>
            <div class="user-area">
                <div class="user-avatar">AC</div>
            </div>
        </header>

        <?php if ($success_msg): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_msg); ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error_msg); ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-title">Today's Expenses</div>
                <div class="stat-value">Rs <?= number_format($today_total, 2); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-title">This Month</div>
                <div class="stat-value">Rs <?= number_format($month_total, 2); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-title">This Year</div>
                <div class="stat-value">Rs <?= number_format($year_total, 2); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-title">Total Records</div>
                <div class="stat-value"><?= count($expenses); ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-title">Filters & Search</div>
            
            <form method="GET" action="expenses.php">
                <div class="filter-form">
                    
                    <div class="filter-group">
                        <label>Category</label>
                        <select name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($category_labels as $key => $label): ?>
                                <option value="<?= $key; ?>" <?= $category_filter === $key ? 'selected' : ''; ?>>
                                    <?= $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Payment Method</label>
                        <select name="payment_method_filter">
                            <option value="">All Methods</option>
                            <option value="N/A" <?= $payment_method_filter === 'N/A' ? 'selected' : ''; ?>>N/A (Unspecified)</option>
                            <?php foreach ($payment_method_labels as $key => $label): ?>
                                <option value="<?= $key; ?>" <?= $payment_method_filter === $key ? 'selected' : ''; ?>>
                                    <?= $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Date From</label>
                        <input type="date" name="date_from" value="<?= htmlspecialchars($date_from); ?>">
                    </div>

                    <div class="filter-group">
                        <label>Date To</label>
                        <input type="date" name="date_to" value="<?= htmlspecialchars($date_to); ?>">
                    </div>

                    <div class="filter-group">
                        <label>Amount Min</label>
                        <input type="number" name="amount_min" step="0.01" value="<?= htmlspecialchars($amount_min); ?>" placeholder="0.00">
                    </div>

                    <div class="filter-group">
                        <label>Amount Max</label>
                        <input type="number" name="amount_max" step="0.01" value="<?= htmlspecialchars($amount_max); ?>" placeholder="0.00">
                    </div>
                </div>

                <div class="search-bar">
                    <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" placeholder="Search by description...">
                    <button type="submit" class="btn">Search</button>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn">Apply Filters</button>
                    <a href="expenses.php" class="btn btn-secondary">Clear Filters</a>
                </div>
            </form>
        </div>

        <?php if (!empty($category_totals)): ?>
        <div class="card">
            <div class="card-title">Expenses by Category</div>
            <div class="category-totals">
                <?php foreach ($category_totals as $cat): ?>
                    <div class="category-item">
                        <div class="category-item-label"><?= $category_labels[$cat['category']] ?? ucfirst($cat['category']); ?></div>
                        <div class="category-item-value">Rs <?= number_format($cat['total'], 2); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-title">All Expenses</div>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Payment Method</th>
                            <th>Receipt File</th> 
                            <th>Created By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($expenses)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 30px; color: #999;">
                                    No expenses found. <a href="add_expense.php" style="color: var(--primary-color);">Add your first expense</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($expenses as $exp): ?>
                                <tr>
                                    <td><?= $exp['expense_id']; ?></td>
                                    <td>
                                        <span class="category-badge <?= $exp['category']; ?>">
                                            <?= $category_labels[$exp['category']] ?? ucfirst($exp['category']); ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($exp['description']); ?></td>
                                    <td><strong>Rs <?= number_format($exp['amount'], 2); ?></strong></td>
                                    <td><?= date('M d, Y', strtotime($exp['expense_date'])); ?></td>
                                    <td><?= $payment_method_labels[$exp['payment_method'] ?? ''] ?? ucfirst($exp['payment_method'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php 
                                        // 1. Fetch the absolute server path from the correct column (It should be 'receipt_file' from previous discussion)
                                        $receipt_path = $exp['receipt_file'] ?? ''; 
                                        
                                        if (!empty($receipt_path) && $receipt_path !== 'N/A' && $receipt_path !== '-'): 
                                            // 2. Extract just the filename (e.g., 'receipt_123_1.pdf')
                                            $filename = basename($receipt_path); 
                                            
                                            // 3. Define the PUBLIC URL path to the receipts folder.
                                            // *** CRITICAL: Change '/intern/' if your project folder is named differently ***
                                            $base_url = '/intern/receipts/'; 
                                            
                                            // 4. Construct the public URL (This resolves the 'Not Found' error)
                                            $public_url = $base_url . $filename;
                                        ?>
                                            <a href="<?= htmlspecialchars($public_url); ?>" target="_blank">View Receipt</a>
                                        <?php else: ?>
                                            None
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($exp['full_name'] ?? $exp['username'] ?? 'N/A'); ?></td>
                                    <td>
                                        <div class="action-links">
                                            <a href="edit_expense.php?id=<?= $exp['expense_id']; ?>">Edit</a>
                                            <a href="delete_expense.php?id=<?= $exp['expense_id']; ?>" class="delete-link" 
                                               onclick="return confirm('Are you sure you want to delete this expense?');">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

</div>
</body>
</html>