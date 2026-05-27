<?php
// check_payroll.php
session_start();
require_once __DIR__ . '/includes/dbconnect.php';

// Only accept AJAX requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get POST data
$user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
$month = isset($_POST['month']) ? trim($_POST['month']) : '';
$year = isset($_POST['year']) ? intval($_POST['year']) : 0;

// Validate inputs
if ($user_id <= 0 || empty($month) || $year <= 0) {
    echo json_encode(['exists' => false]);
    exit();
}

// Check for existing payroll
$conn = $mysqli;
$stmt = $conn->prepare("
    SELECT payroll_id 
    FROM payroll 
    WHERE user_id = ? 
    AND LOWER(month) = LOWER(?) 
    AND year = ?
");
$stmt->bind_param("isi", $user_id, $month, $year);
$stmt->execute();
$result = $stmt->get_result();

$exists = $result->num_rows > 0;

// Get employee name for better response
$employeeName = '';
if ($exists) {
    $stmt2 = $conn->prepare("SELECT full_name FROM users WHERE user_id = ?");
    $stmt2->bind_param("i", $user_id);
    $stmt2->execute();
    $stmt2->bind_result($employeeName);
    $stmt2->fetch();
    $stmt2->close();
}

$stmt->close();

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'exists' => $exists,
    'employee_name' => $employeeName,
    'month' => $month,
    'year' => $year
]);
?>