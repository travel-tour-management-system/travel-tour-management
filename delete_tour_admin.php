<?php
session_start();
include_once __DIR__ . '/includes/dbconnect.php';

if (!isset($_GET['id'])) {
    die("Missing tour ID.");
}

$tour_id = intval($_GET['id']);

$sql = "DELETE FROM tours WHERE tour_id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("i", $tour_id);

if ($stmt->execute()) {
    header("Location: tour_admin.php?msg=Tour+deleted+successfully");
    exit();
} else {
    die("Delete failed: " . $stmt->error);
}
?>
