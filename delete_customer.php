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

$customer_id = $_GET["id"] ?? null;

if (!$customer_id) {
    header("Location: customer.php");
    exit();
}

// Verify customer exists before deleting
$verify_sql = "SELECT Customer_ID, FullName FROM customer WHERE Customer_ID = ?";
$verify_stmt = $conn->prepare($verify_sql);
$verify_stmt->bind_param("i", $customer_id);
$verify_stmt->execute();
$verify_result = $verify_stmt->get_result();

if ($verify_result->num_rows === 0) {
    // Customer not found
    header("Location: customer.php");
    exit();
}

$customer_data = $verify_result->fetch_assoc();
$verify_stmt->close();

// Check if customer has associated vehicles
$check_vehicles_sql = "SELECT COUNT(*) as vehicle_count FROM vehicle WHERE Customer_ID = ?";
$check_veh_stmt = $conn->prepare($check_vehicles_sql);
$check_veh_stmt->bind_param("i", $customer_id);
$check_veh_stmt->execute();
$check_veh_result = $check_veh_stmt->get_result();
$vehicle_data = $check_veh_result->fetch_assoc();
$check_veh_stmt->close();

// Check if customer has associated service requests
$check_sr_sql = "SELECT COUNT(*) as sr_count FROM servicerequests WHERE Customer_ID = ?";
$check_sr_stmt = $conn->prepare($check_sr_sql);
$check_sr_stmt->bind_param("i", $customer_id);
$check_sr_stmt->execute();
$check_sr_result = $check_sr_stmt->get_result();
$sr_data = $check_sr_result->fetch_assoc();
$check_sr_stmt->close();

if ($vehicle_data['vehicle_count'] > 0 || $sr_data['sr_count'] > 0) {
    // Customer has associated records - offer cascade delete option
    $message = "Customer has associated records: ";
    $items = [];
    if ($vehicle_data['vehicle_count'] > 0) {
        $items[] = $vehicle_data['vehicle_count'] . " vehicle(s)";
    }
    if ($sr_data['sr_count'] > 0) {
        $items[] = $sr_data['sr_count'] . " service request(s)";
    }
    $message .= implode(" and ", $items) . ". ";

    // Check if force delete was requested
    if (isset($_GET['force']) && $_GET['force'] === 'true') {
        // Perform cascade delete
        $conn->begin_transaction();

        try {
            // Delete service requests first (due to foreign key constraints)
            $delete_sr_sql = "DELETE FROM servicerequests WHERE Customer_ID = ?";
            $delete_sr_stmt = $conn->prepare($delete_sr_sql);
            $delete_sr_stmt->bind_param("i", $customer_id);
            $delete_sr_stmt->execute();
            $delete_sr_stmt->close();

            // Delete vehicles
            $delete_veh_sql = "DELETE FROM vehicle WHERE Customer_ID = ?";
            $delete_veh_stmt = $conn->prepare($delete_veh_sql);
            $delete_veh_stmt->bind_param("i", $customer_id);
            $delete_veh_stmt->execute();
            $delete_veh_stmt->close();

            // Delete customer
            $delete_cust_sql = "DELETE FROM customer WHERE Customer_ID = ?";
            $delete_cust_stmt = $conn->prepare($delete_cust_sql);
            $delete_cust_stmt->bind_param("i", $customer_id);
            $delete_cust_stmt->execute();
            $delete_cust_stmt->close();

            $conn->commit();
            header("Location: customer.php?success=Customer%20and%20all%20associated%20records%20deleted%20successfully");
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            header("Location: customer.php?error=Failed%20to%20delete%20customer%20and%20associated%20records");
            exit();
        }
    } else {
        // Show warning with option to force delete
        $message .= "Click 'Force Delete' to remove customer and all associated records.";
        header("Location: customer.php?error=" . urlencode($message) . "&force_delete_id=" . $customer_id);
        exit();
    }
}

// Delete the customer
$delete_sql = "DELETE FROM customer WHERE Customer_ID = ?";
$delete_stmt = $conn->prepare($delete_sql);
$delete_stmt->bind_param("i", $customer_id);

if ($delete_stmt->execute()) {
    // Deletion successful
    header("Location: customer.php?success=Customer%20deleted%20successfully");
    exit();
} else {
    // Deletion failed
    header("Location: customer.php?error=Failed%20to%20delete%20customer");
    exit();
}

$delete_stmt->close();
$conn->close();
?>