<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// DB Connection - Ensure this path is correct
include_once __DIR__ . '/includes/dbconnect.php';
$conn = $mysqli;

if (!$conn) {
    die("Database connection error: Could not connect to the database.");
}

$user_id = $_SESSION['user_id'];
$expense_id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
$expense = null;
$error = '';

// Define labels consistent with expenses.php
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

$payment_method_labels = [
    'cash' => 'Cash',
    'bank_transfer' => 'Bank Transfer',
    'credit_card' => 'Credit Card',
    'cheque' => 'Cheque',
];

/* --------------------------
   Handle Form Submission (Update)
----------------------------*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validate and Sanitize Input
    $expense_date = $_POST['expense_date'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'N/A';
    
    // Receipt handling variables
    $new_receipt_file = $_FILES['receipt_file'] ?? null;
    $existing_receipt_file = $_POST['existing_receipt_file'] ?? '';
    $receipt_path = $existing_receipt_file; // Start by assuming the path will be the existing one
    
    // 2. Handle File Upload
    if ($new_receipt_file && $new_receipt_file['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/receipts/'; 
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = pathinfo($new_receipt_file['name'], PATHINFO_EXTENSION);
        $safe_filename = 'receipt_' . $expense_id . '_' . time() . '.' . $file_extension;
        $destination = $upload_dir . $safe_filename;

        if (move_uploaded_file($new_receipt_file['tmp_name'], $destination)) {
            $receipt_path = $destination;
            
            // OPTIONAL: Delete the old file if it exists and a new file was successfully uploaded
            if (!empty($existing_receipt_file) && file_exists($existing_receipt_file)) {
                @unlink($existing_receipt_file);
            }
        } else {
            $error = "File upload failed. Check directory permissions.";
        }
    }
    
    // 3. Prepare SQL
    if (!$error) {
        $stmt = $conn->prepare("UPDATE expenses SET 
            expense_date = ?, category = ?, description = ?, amount = ?, 
            payment_method = ?, receipt_file = ? 
            WHERE expense_id = ?");
        
        if ($stmt) {
            $stmt->bind_param("sssdssi", $expense_date, $category, $description, $amount, $payment_method, $receipt_path, $expense_id);
            
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: expenses.php?success=updated");
                exit;
            } else {
                $error = "Database update failed: " . $stmt->error;
            }
        } else {
            $error = "SQL prepare failed: " . $conn->error;
        }
    }
}

/* --------------------------
   Fetch Expense Data
----------------------------*/
if ($expense_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM expenses WHERE expense_id = ?");
    $stmt->bind_param("i", $expense_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $expense = $result->fetch_assoc();
    $stmt->close();

    if (!$expense) {
        // Expense not found
        header('Location: expenses.php');
        exit;
    }
} else {
    // No ID provided
    header('Location: expenses.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Expense</title>
    <style>
        /* CSS styles here (assuming it's the same as in expenses.php for consistency) */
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

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg-light);
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .edit-form-card {
            background: var(--card-bg);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
        }

        .card-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 25px;
            color: var(--secondary-color);
            border-bottom: 1px solid #eee;
            padding-bottom: 10px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            color: var(--secondary-color);
            margin-bottom: 8px;
            font-weight: 600;
        }

        .form-group input[type="date"],
        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group input[type="file"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-cancel {
            background: #95a5a6;
            color: white;
        }

        .btn-cancel:hover {
            background: #7f8c8d;
        }

        .alert-error {
            padding: 12px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
            background: #ffebee;
            color: #d32f2f;
            border: 1px solid #ffcdd2;
        }

        .form-text.text-muted {
            font-size: 0.85em;
            color: var(--light-text);
            margin-top: 5px;
            display: block;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="edit-form-card">
        <div class="card-title">Edit Expense #<?= $expense['expense_id']; ?></div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="edit_expense.php?id=<?= $expense_id; ?>" enctype="multipart/form-data">
            
            <div class="form-group">
                <label for="expense_date">Date</label>
                <input type="date" id="expense_date" name="expense_date" value="<?= htmlspecialchars($expense['expense_date'] ?? date('Y-m-d')); ?>" required>
            </div>

            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <?php 
                    $current_category = $expense['category'] ?? '';
                    foreach ($category_labels as $key => $label): ?>
                        <option value="<?= $key; ?>" <?= $current_category === $key ? 'selected' : ''; ?>>
                            <?= $label; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="description">Description/Item</label>
                <textarea id="description" name="description" rows="3" required><?= htmlspecialchars($expense['description'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-group">
                <label for="amount">Amount (Rs)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?= htmlspecialchars($expense['amount'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <input type="text" id="payment_method" name="payment_method" 
                       value="<?= htmlspecialchars($expense['payment_method'] ?? 'N/A'); ?>"
                       placeholder="e.g., UPI, Company Card, Personal Cash"
                       required>
            </div>
            <div class="form-group">
                <label for="receipt_file">Receipt File (Optional - Upload New)</label>
                <?php 
                // Use 'receipt_file' consistently for retrieval
                $current_receipt_path = $expense['receipt_file'] ?? '';
                
                if (!empty($current_receipt_path) && $current_receipt_path !== 'N/A' && $current_receipt_path !== '-'): 
                    // Convert server path to web path for display
                    $filename = basename($current_receipt_path);
                    $base_url = '/intern/receipts/'; // Adjust this if the project name is different
                    $public_url = $base_url . $filename;
                ?>
                    <p style="margin-top: 0; margin-bottom: 10px; font-size: 0.9em;">
                        Current File: <a href="<?= htmlspecialchars($public_url); ?>" target="_blank"><?= htmlspecialchars($filename); ?></a>
                    </p>
                <?php endif; ?>

                <input type="file" id="receipt_file" name="receipt_file">
                <small class="form-text text-muted">Upload a new receipt file to replace the current one.</small>
                
                <input type="hidden" name="existing_receipt_file" value="<?= htmlspecialchars($current_receipt_path); ?>">
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="window.location.href='expenses.php';">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Expense</button>
            </div>
        </form>

    </div>
</div>
</body>
</html>