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
    // In a real application, you might use a friendlier error page
    die("Database connection error: Could not connect to the database.");
}

$user_id = $_SESSION['user_id'];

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

// NOTE: This array is no longer used for the input field but is kept for potential consistency 
// or if used elsewhere in the application.
$payment_method_labels = [
    'cash' => 'Cash',
    'bank_transfer' => 'Bank Transfer',
    'credit_card' => 'Credit Card',
    'cheque' => 'Cheque',
];

// Define upload directory absolute server path
// This directory must be writable by the web server user.
$upload_dir = __DIR__ . '/receipts/'; 

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Validate and Sanitize Input
    $expense_date   = $_POST['expense_date'] ?? '';
    $category       = $_POST['category'] ?? '';
    $description    = $_POST['description'] ?? '';
    $amount         = floatval($_POST['amount'] ?? 0);
    // Payment method collected from the new text input
    $payment_method = $_POST['payment_method'] ?? 'N/A'; 
    
    // Default receipt path to N/A (will be updated if a file is uploaded)
    $receipt_path   = 'N/A'; 
    
    // Basic validation
    if (empty($expense_date) || empty($category) || empty($description) || $amount <= 0) {
        // Redirect to main page with a generic error
        header('Location: expenses.php?error=1');
        exit;
    }
    
    // --- START: Receipt File Upload Handling ---
    if (isset($_FILES['receipt_file']) && $_FILES['receipt_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES['receipt_file']['tmp_name'];
        $file_name     = $_FILES['receipt_file']['name'];
        
        // Sanitize file name base
        $sanitized_filename = basename($file_name);
        
        // Generate a unique filename 
        $extension = pathinfo($sanitized_filename, PATHINFO_EXTENSION);
        $new_file_name = uniqid('receipt_') . '_' . $user_id . '.' . $extension;
        
        // $dest_path holds the complete server path
        $dest_path = $upload_dir . $new_file_name;

        // Check if upload directory exists, if not, try to create it
        if (!is_dir($upload_dir)) {
            // Attempt to create the directory with read/write permissions
            if (!mkdir($upload_dir, 0777, true)) {
                error_log("Failed to create upload directory: $upload_dir");
            }
        }

        // Move the file from the temporary location to the final destination
        if (move_uploaded_file($file_tmp_path, $dest_path)) {
            // SUCCESS: Store the COMPLETE SERVER PATH in the database
            $receipt_path = $dest_path; 
        } else {
            // Log file move failure 
            error_log("Failed to move uploaded file for user $user_id. Check directory permissions for $upload_dir.");
        }
    }
    // --- END: Receipt File Upload Handling ---
    
    // 2. Prepare SQL statement for insertion (7 columns)
    $sql = "INSERT INTO expenses (expense_date, category, description, amount, payment_method, receipt_file, recorded_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    
    // Binding parameters: s(date), s(category), s(description), d(amount), s(payment_method), s(receipt_path), i(user_id)
    $stmt->bind_param("sssdssi", $expense_date, $category, $description, $amount, $payment_method, $receipt_path, $user_id);

    // 3. Execute and redirect
    if ($stmt->execute()) {
        $stmt->close();
        header('Location: expenses.php?success=1'); // success=1 for added
        exit;
    } else {
        $stmt->close();
        // Log the actual MySQL error for debugging
        error_log("Database insertion failed: " . $conn->error); 
        header('Location: expenses.php?error=1');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Expense</title>
    <style>
        /* Shared Modal Styles for Popup Effect */
        :root { --primary-color: #3498db; --secondary-color: #2c3e50; }
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7); /* Dark semi-transparent background */
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-50px) scale(0.9) }
            to { opacity: 1; transform: translateY(0) scale(1) }
        }

        .modal-title {
            font-size: 24px;
            color: var(--secondary-color);
            margin-bottom: 25px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }

        /* Form Controls */
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
            font-weight: 600;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; transition: border-color 0.3s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }

        .form-actions {
            display: flex; justify-content: flex-end; gap: 10px; margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;
        }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; text-decoration: none; display: inline-block; font-size: 14px; font-weight: 600; cursor: pointer; transition: background 0.3s; }
        .btn-primary { background: var(--primary-color); color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-cancel { background: #95a5a6; color: white; }
        .btn-cancel:hover { background: #7f8c8d; }
    </style>
</head>
<body>

<div class="modal-overlay">
    <div class="modal-content">
        <h2 class="modal-title">Add New Expense Record</h2>

        <form method="POST" action="add_expense.php" enctype="multipart/form-data">
            
            <div class="form-group">
                <label for="expense_date">Expense Date</label>
                <input type="date" id="expense_date" name="expense_date" value="<?= date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($category_labels as $key => $label): ?>
                        <option value="<?= $key; ?>"><?= $label; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="description">Description/Item</label>
                <textarea id="description" name="description" rows="3" required></textarea>
            </div>
            
            <div class="form-group">
                <label for="amount">Amount (Rs)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0.01" required>
            </div>
            
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <input type="text" id="payment_method" name="payment_method" 
                       value="N/A" 
                       placeholder="e.g., UPI, Company Card, Personal Cash" 
                       required>
            </div>
            <div class="form-group">
                <label for="receipt_file">Receipt File Upload (Optional)</label>
                <input type="file" id="receipt_file" name="receipt_file" accept=".pdf, .jpg, .jpeg, .png">
                <small style="display: block; margin-top: 5px; color: #888;">Accepted formats: PDF, JPG, PNG. **Complete server path** will be stored upon successful upload.</small>
            </div>

            <div class="form-actions">
                <button type="button" class="btn btn-cancel" onclick="window.location.href='expenses.php';">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Expense</button>
            </div>
        </form>

    </div>
</div>

</body>
</html>