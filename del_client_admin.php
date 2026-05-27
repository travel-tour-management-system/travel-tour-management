<?php
// ==========================================
// DELETE CLIENT PAGE
// ==========================================
// ➤ This page deletes a specific client from the database.
// ➤ It is called when you click the "Delete" link in client.php.
// ➤ Example URL: del_client.php?id=5
// ==========================================


// ------------------------------------------
// 1️⃣ Show all errors (for learning/debugging)
// ------------------------------------------
// This will display warnings and errors directly on the page.
// It’s very useful while developing, but later you can turn it off.
error_reporting(E_ALL);
ini_set('display_errors', 1);


// ------------------------------------------
// 2️⃣ Start session
// ------------------------------------------
// This allows you to store or check user information (like who’s logged in).
// For this delete operation, it’s optional — but we keep it for consistency.
session_start();


// ------------------------------------------
// 3️⃣ Connect to the database
// ------------------------------------------
// We include the database connection file (so we can use $conn).
require_once __DIR__ . '/includes/dbconnect.php';


// ------------------------------------------
// 4️⃣ Check if an ID was provided in the URL
// ------------------------------------------
// The URL must contain something like ?id=3
// If it’s missing, we show an error and stop the script.
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    // No valid ID passed
    die("❌ Invalid client ID.");
}

// Save the ID in a variable and make sure it's an integer (extra safety)
$client_id = (int) $_GET['id'];


// ------------------------------------------
// 5️⃣ Check if the client actually exists
// ------------------------------------------
// This avoids deleting something that doesn’t exist.
$check_sql = "SELECT * FROM clients WHERE client_id = ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "i", $client_id);
mysqli_stmt_execute($check_stmt);
$result = mysqli_stmt_get_result($check_stmt);

// If no record found, show an error and stop.
if (mysqli_num_rows($result) === 0) {
    die("⚠️ Client not found. Nothing to delete.");
}


// ------------------------------------------
// 6️⃣ Delete the client securely
// ------------------------------------------
// Use prepared statements to prevent SQL injection.
$sql = "DELETE FROM clients WHERE client_id = ?";
$stmt = mysqli_prepare($conn, $sql);

// "i" means the parameter is an integer
mysqli_stmt_bind_param($stmt, "i", $client_id);

// Execute the statement
if (mysqli_stmt_execute($stmt)) {
    // ✅ Successfully deleted
    // Redirect the user back to the clients page
    header("Location: client_admin.php?message=deleted");
    exit; // always call exit after header redirect
} else {
    // ❌ Something went wrong
    echo "Error deleting client: " . mysqli_error($conn);
}


// ------------------------------------------
// 7️⃣ Close the database connection (optional)
// ------------------------------------------
// Good habit — frees up resources.
mysqli_close($conn);

?>