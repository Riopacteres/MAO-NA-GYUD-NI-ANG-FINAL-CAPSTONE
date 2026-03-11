<?php
session_start();

header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Allow both admin and staff access
$is_admin = isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] === true;
$is_staff = isset($_SESSION["staff_logged_in"]) && $_SESSION["staff_logged_in"] === true;

if (!$is_admin && !$is_staff) {
    header("Location: login.php");
    exit();
}

include('database.php');

$part_id = $_GET["id"] ?? null;

if (!$part_id) {
    header("Location: inventorypart.php");
    exit();
}

// Verify part exists before deleting
$verify_sql = "SELECT Part_ID, PartName FROM inventorypart WHERE Part_ID = ?";
$verify_stmt = $conn->prepare($verify_sql);
$verify_stmt->bind_param("i", $part_id);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();

if ($verify_result->num_rows === 0) {
    // Part not found
    header("Location: inventorypart.php");
    exit();
}

$part_data = $verify_result->fetch_assoc();
$verify_stmt->close();

// Check if part is being used in any service requests
$check_usage_sql = "SELECT COUNT(*) as usage_count FROM servicerequests WHERE Part_ID = ?";
$check_stmt = $conn->prepare($check_usage_sql);
$check_stmt->bind_param("i", $part_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
$usage_data = $check_result->fetch_assoc();
$check_stmt->close();

if ($usage_data['usage_count'] > 0) {
    // Part is in use, cannot delete
    header("Location: inventorypart.php?error=Cannot%20delete%20part%20-%20it%20is%20currently%20used%20in%20service%20requests");
    exit();
}

// Delete the part
$delete_sql = "DELETE FROM inventorypart WHERE Part_ID = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("i", $part_id);

if ($delete_stmt->execute()) {
    // Deletion successful
    header("Location: inventorypart.php?success=Part%20deleted%20successfully");
    exit();
} else {
    // Deletion failed
    header("Location: inventorypart.php?error=Failed%20to%20delete%20part");
    exit();
}

$delete_stmt->close();
$conn->close();
?></content>
<parameter name="filePath">c:\xampp\htdocs\car air\delete_inventorypart.php