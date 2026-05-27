<?php
// Enable errors for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/includes/dbconnect.php';

// Check DB connection
if (!isset($mysqli) || !$mysqli instanceof mysqli) {
    die("DB connection error.");
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: reservation.php?message=Invalid reservation ID");
    exit;
}

$reservation_id = intval($_GET['id']);

// Prepare DELETE
$sql = "DELETE FROM reservations WHERE reservation_id = ?";
$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    die("Error preparing query: " . $mysqli->error);
}

$stmt->bind_param("i", $reservation_id);

if ($stmt->execute()) {
    header("Location: reservation.php?message=deleted");
    exit;
} else {
    header("Location: reservation.php?message=Delete failed");
    exit;
}
?>