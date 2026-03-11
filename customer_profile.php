<?php
session_start();

header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Allow both admin and staff access
$is_admin = isset($_SESSION["admin_logged_in"]) && $_SESSION["admin_logged_in"] === true;
$is_staff = isset($_SESSION["staff_logged_in"]) && $_SESSION["staff_logged_in"] === true;

if (!$is_admin && !$is_staff) {
    header("Location: admin_login.php");
    exit();
}

$dashboard_link = $is_admin ? "admin_dashboard.php" : "Dashboard.php";

include("database.php");

$errorMessage = "";
$successMessage = "";

// Get Customer ID from URL
if (!isset($_GET['id']) && !isset($_GET['ID'])) {
    header("Location: customer.php");
    exit();
}

$Customer_ID = intval($_GET['id'] ?? $_GET['ID']);

// Fetch customer data
$sql = "SELECT * FROM customer WHERE Customer_ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $Customer_ID);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

if (!$customer) {
    header("Location: customer.php");
    exit();
}

// Fetch customer vehicles
$vehicles_sql = "SELECT * FROM vehicle WHERE Customer_ID = ? ORDER BY Vehicle_ID DESC";
$vehicles_stmt = $conn->prepare($vehicles_sql);
$vehicles_stmt->bind_param("i", $Customer_ID);
$vehicles_stmt->execute();
$vehicles_result = $vehicles_stmt->get_result();
$vehicles = [];
while ($vehicle = $vehicles_result->fetch_assoc()) {
    $vehicles[] = $vehicle;
}
$vehicles_stmt->close();

// Handle adding new vehicle
if (isset($_POST['add_vehicle'])) {
    $Brand = trim($_POST['Brand'] ?? "");
    $Model = trim($_POST['Model'] ?? "");
    $PlateNumber = trim($_POST['PlateNumber'] ?? "");

    if (empty($Brand) || empty($Model) || empty($PlateNumber)) {
        $errorMessage = "All vehicle fields are required.";
    } else {
        // Check if vehicle with same plate number already exists
        $check_sql = "SELECT Vehicle_ID FROM vehicle WHERE PlateNumber = ? AND Customer_ID != ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("si", $PlateNumber, $Customer_ID);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            $errorMessage = "This plate number already exists for another customer.";
        } else {
            // Insert new vehicle
            $insert_sql = "INSERT INTO vehicle (Customer_ID, Brand, Model, PlateNumber) VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("isss", $Customer_ID, $Brand, $Model, $PlateNumber);

            if ($insert_stmt->execute()) {
                $successMessage = "Vehicle added successfully!";
                // Refresh vehicles list
                $vehicles_stmt = $conn->prepare($vehicles_sql);
                $vehicles_stmt->bind_param("i", $Customer_ID);
                $vehicles_stmt->execute();
                $vehicles_result = $vehicles_stmt->get_result();
                $vehicles = [];
                while ($vehicle = $vehicles_result->fetch_assoc()) {
                    $vehicles[] = $vehicle;
                }
                $vehicles_stmt->close();
                // Clear form fields
                $_POST['Brand'] = $_POST['Model'] = $_POST['PlateNumber'] = "";
            } else {
                $errorMessage = "Error adding vehicle: " . $conn->error;
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Profile - <?php echo htmlspecialchars($customer['FullName']); ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg></svg>">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: #f0f3ff;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            padding: 20px 30px;
            box-shadow: 0 3px 12px rgba(10, 67, 180, 0.35);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .header-actions a, .header-actions button {
            color: white;
            text-decoration: none;
            padding: 9px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            border: 1.5px solid rgba(255, 255, 255, 0.4);
            transition: all 0.3s ease;
            background-color: rgba(255, 255, 255, 0.15);
            cursor: pointer;
        }

        .header-actions a:hover, .header-actions button:hover {
            background-color: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.6);
        }

        .container {
            flex: 1;
            max-width: 1200px;
            margin: 30px auto;
            width: 100%;
            padding: 0 20px;
        }

        .profile-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(10, 67, 180, 0.1);
            margin-bottom: 30px;
        }

        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #e0e7ff;
            padding-bottom: 20px;
        }

        .profile-header h2 {
            font-size: 24px;
            color: #0a43b4;
        }

        .profile-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            background: #f8f9ff;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #0a43b4;
        }

        .info-label {
            font-weight: 600;
            color: #0a43b4;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 16px;
            color: #333;
            word-break: break-word;
        }

        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .vehicles-section h3 {
            font-size: 20px;
            color: #0a43b4;
            margin-bottom: 20px;
            border-bottom: 2px solid #e0e7ff;
            padding-bottom: 10px;
        }

        .vehicle-list {
            margin-bottom: 30px;
        }

        .vehicle-card {
            background: #f8f9ff;
            border: 1.5px solid #e0e7ff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }

        .vehicle-card:hover {
            border-color: #0a43b4;
            box-shadow: 0 3px 12px rgba(10, 67, 180, 0.1);
        }

        .vehicle-info {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
        }

        .vehicle-detail {
            display: flex;
            flex-direction: column;
        }

        .vehicle-detail-label {
            font-size: 12px;
            font-weight: 600;
            color: #0a43b4;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .vehicle-detail-value {
            font-size: 16px;
            color: #333;
            font-weight: 500;
        }

        .no-vehicles {
            background: #e8f4f8;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            color: #0a43b4;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .form-section {
            background: #f8f9ff;
            padding: 25px;
            border-radius: 10px;
            border: 2px solid #e0e7ff;
            margin-top: 20px;
        }

        .form-section h4 {
            font-size: 18px;
            color: #0a43b4;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #0a43b4;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1.5px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #0a43b4;
            box-shadow: 0 0 0 3px rgba(10, 67, 180, 0.1);
        }

        .form-columns {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 15px;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background-color: #0a43b4;
            color: white;
        }

        .btn-primary:hover {
            background-color: #083399;
            box-shadow: 0 4px 12px rgba(10, 67, 180, 0.3);
        }

        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .edit-button {
            background-color: #17a2b8;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .edit-button:hover {
            background-color: #138496;
        }

        @media (max-width: 768px) {
            .profile-info-grid {
                grid-template-columns: 1fr;
            }

            .form-columns {
                grid-template-columns: 1fr;
            }

            .vehicle-info {
                grid-template-columns: 1fr;
            }

            header {
                flex-direction: column;
                gap: 15px;
            }

            .header-actions {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>Customer Profile</h1>
        <div class="header-actions">
            <a href="<?php echo $dashboard_link; ?>">Dashboard</a>
            <a href="customer.php">Back to Customers</a>
        </div>
    </header>

    <div class="container">
        <?php if (!empty($successMessage)): ?>
            <div class="message success"><?php echo htmlspecialchars($successMessage); ?></div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="message error"><?php echo htmlspecialchars($errorMessage); ?></div>
        <?php endif; ?>

        <!-- Customer Profile Section -->
        <div class="profile-section">
            <div class="profile-header">
                <h2><?php echo htmlspecialchars($customer['FullName']); ?></h2>
                <a href="edit_customer.php?id=<?php echo $Customer_ID; ?>" class="edit-button">Edit Profile</a>
            </div>

            <div class="profile-info-grid">
                <div class="info-item">
                    <div class="info-label">Phone Number</div>
                    <div class="info-value"><?php echo htmlspecialchars($customer['PhoneNumber'] ?? 'N/A'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($customer['Email'] ?? 'N/A'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Address</div>
                    <div class="info-value"><?php echo htmlspecialchars($customer['Address'] ?? 'N/A'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Total Vehicles</div>
                    <div class="info-value"><?php echo count($vehicles); ?></div>
                </div>
            </div>
        </div>

        <!-- Vehicles Section -->
        <div class="profile-section">
            <div class="vehicles-section">
                <h3>Registered Vehicles (<?php echo count($vehicles); ?>)</h3>

                <div class="vehicle-list">
                    <?php if (empty($vehicles)): ?>
                        <div class="no-vehicles">
                            No vehicles registered for this customer yet.
                        </div>
                    <?php else: ?>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <div class="vehicle-card">
                                <div class="vehicle-info">
                                    <div class="vehicle-detail">
                                        <div class="vehicle-detail-label">Brand</div>
                                        <div class="vehicle-detail-value"><?php echo htmlspecialchars($vehicle['Brand'] ?? 'N/A'); ?></div>
                                    </div>
                                    <div class="vehicle-detail">
                                        <div class="vehicle-detail-label">Model</div>
                                        <div class="vehicle-detail-value"><?php echo htmlspecialchars($vehicle['Model']); ?></div>
                                    </div>
                                    <div class="vehicle-detail">
                                        <div class="vehicle-detail-label">Plate Number</div>
                                        <div class="vehicle-detail-value"><?php echo htmlspecialchars($vehicle['PlateNumber']); ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add New Vehicle Form -->
            <div class="form-section">
                <h4>Add New Vehicle</h4>
                <form method="POST" action="">
                    <div class="form-columns">
                        <div class="form-group">
                            <label for="Brand">Brand *</label>
                            <input type="text" id="Brand" name="Brand" 
                                   value="<?php echo htmlspecialchars($_POST['Brand'] ?? ''); ?>" 
                                   placeholder="e.g., Toyota, Honda, BMW" required>
                        </div>
                        <div class="form-group">
                            <label for="Model">Model *</label>
                            <input type="text" id="Model" name="Model" 
                                   value="<?php echo htmlspecialchars($_POST['Model'] ?? ''); ?>" 
                                   placeholder="e.g., Camry, Civic, 3 Series" required>
                        </div>
                        <div class="form-group">
                            <label for="PlateNumber">Plate Number *</label>
                            <input type="text" id="PlateNumber" name="PlateNumber" 
                                   value="<?php echo htmlspecialchars($_POST['PlateNumber'] ?? ''); ?>" 
                                   placeholder="e.g., ABC-1234" required>
                        </div>
                    </div>

                    <div class="button-group">
                        <button type="submit" name="add_vehicle" class="btn btn-primary">Add Vehicle</button>
                        <a href="customer.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
