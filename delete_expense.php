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

$expense_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($expense_id > 0) {
    // 1. Prepare SQL statement for deletion (Securely)
    $sql = "DELETE FROM expenses WHERE expense_id = ?";
    $stmt = $conn->prepare($sql);
    
    // 'i' for integer (expense_id)
    $stmt->bind_param("i", $expense_id);

    // 2. Execute and redirect (vanish effect)
    if ($stmt->execute()) {
        $stmt->close();
        header('Location: expenses.php?success=deleted'); // success=deleted for delete
        exit;
    } else {
        $stmt->close();
        header('Location: expenses.php?error=1');
        exit;
    }
} else {
    // No ID provided error
    header('Location: expenses.php?error=1');
    exit;
}
?>