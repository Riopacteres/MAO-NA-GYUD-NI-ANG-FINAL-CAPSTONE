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

include("database.php");

$message = "";
$messageType = "success";

// Get SR ID from URL
if (!isset($_GET['id'])) {
    header("Location: servicerequests.php");
    exit();
}

$SR_ID = intval($_GET['id']);

// Fetch service request details for confirmation
$sql = "SELECT sr.*, c.FullName, v.Model, v.PlateNumber FROM servicerequests sr
        LEFT JOIN customer c ON sr.Customer_ID = c.Customer_ID
        LEFT JOIN vehicle v ON sr.Vehicle_ID = v.Vehicle_ID
        WHERE sr.SR_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $SR_ID);
$stmt->execute();
$result = $stmt->get_result();
$sr = $result->fetch_assoc();
$stmt->close();

if (!$sr) {
    header("Location: servicerequests.php");
    exit();
}

// Handle deletion
if (isset($_POST['confirm_delete'])) {
    $delete_sql = "DELETE FROM servicerequests WHERE SR_ID = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->bind_param("i", $SR_ID);

    if ($delete_stmt->execute()) {
        $message = "Service request deleted successfully!";
        $messageType = "success";
        // Redirect after successful deletion
        header("Location: servicerequests.php?success=Service%20request%20deleted%20successfully");
        exit();
    } else {
        $message = "Error deleting service request: " . $conn->error;
        $messageType = "error";
    }
    $delete_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Service Request</title>
    <link rel="icon" href="data:image/svg+xml,<svg></svg>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
        }

        body {
            background-color: #f0f3ff;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ---- HEADER ---- */
        header {
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            padding: 18px 30px;
            box-shadow: 0 3px 12px rgba(10, 67, 180, 0.35);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        header h1 {
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
            flex: 1;
            min-width: 250px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .header-actions a {
            color: #fff;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
            border: 1.5px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .header-actions .btn-back:hover {
            background-color: rgba(255, 255, 255, 0.25);
        }

        .header-actions .btn-logout {
            background-color: #d11a2a;
            border-color: #d11a2a;
        }

        .header-actions .btn-logout:hover {
            background-color: #a31321;
            border-color: #a31321;
        }

        /* ---- MAIN ---- */
        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .delete-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 600px;
            text-align: center;
        }

        .delete-container h2 {
            color: #d11a2a;
            font-size: 26px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .delete-container p {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .service-details {
            background: #f8f9ff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            text-align: left;
        }

        .service-details h3 {
            color: #0a43b4;
            font-size: 16px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #e0e6ff;
        }

        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .detail-label {
            font-weight: 600;
            color: #555;
        }

        .detail-value {
            color: #333;
        }

        .warning-message {
            background: #fff3cd;
            color: #856404;
            padding: 16px;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            margin-bottom: 30px;
            font-weight: 600;
        }

        .button-group {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .delete-btn,
        .cancel-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
            flex: 1;
            max-width: 150px;
        }

        .delete-btn {
            background: #d11a2a;
            color: white;
        }

        .delete-btn:hover {
            background: #a31321;
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(209, 26, 42, 0.3);
        }

        .cancel-btn {
            background: #f0f0f0;
            color: #333;
            border: 1.5px solid #dde4f5;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .cancel-btn:hover {
            background: #e8e8e8;
        }

        .message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        /* ---- FOOTER ---- */
        footer {
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            text-align: center;
            padding: 14px 0;
            font-size: 13px;
        }

        @media (max-width: 720px) {
            header {
                flex-direction: column;
                gap: 12px;
            }

            header h1 {
                font-size: 18px;
            }

            main {
                padding: 20px 15px;
            }

            .delete-container {
                padding: 30px 20px;
            }

            .button-group {
                flex-direction: column;
            }

            .delete-btn,
            .cancel-btn {
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>Delete Service Request</h1>
        <div class="header-actions">
            <a href="servicerequests.php" class="btn-back">← Back to Service Requests</a>
            <a href="logout.php" class="btn-logout">Log Out</a>
        </div>
    </header>

    <main>
        <div class="delete-container">
            <h2>🗑 Delete Service Request</h2>
            <p>Are you sure you want to delete this service request? This action cannot be undone.</p>

            <?php if (!empty($message)): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="service-details">
                <h3>Service Request Details</h3>
                <div class="detail-row">
                    <span class="detail-label">SR ID:</span>
                    <span class="detail-value">#<?php echo htmlspecialchars($sr['SR_ID']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Customer:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($sr['FullName'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Vehicle:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($sr['Model'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($sr['Status']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Appointment Date:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($sr['AppointmentDate']); ?></span>
                </div>
            </div>

            <div class="warning-message">
                ⚠️ Warning: Deleting this service request will permanently remove all associated data. This action cannot be reversed.
            </div>

            <form method="POST">
                <div class="button-group">
                    <button type="submit" name="confirm_delete" class="delete-btn">🗑 Delete Service Request</button>
                    <a href="servicerequests.php" class="cancel-btn">Cancel</a>
                </div>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Car Air Conditioning Shop Management System</p>
    </footer>
</body>
</html>