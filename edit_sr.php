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

$errorMessage = "";
$successMessage = "";

// Get SR ID from URL or POST
if (!isset($_GET['id']) && !isset($_GET['ID'])) {
    header("Location: servicerequests.php");
    exit();
}

$SR_ID = intval($_GET['id'] ?? $_GET['ID']);

// Fetch service request data
$sql = "SELECT sr.*, c.FullName as CustomerName, v.Model, v.PlateNumber, p.PartName
        FROM servicerequests sr
        LEFT JOIN customer c ON sr.Customer_ID = c.Customer_ID
        LEFT JOIN vehicle v ON sr.Vehicle_ID = v.Vehicle_ID
        LEFT JOIN inventorypart p ON sr.Part_ID = p.Part_ID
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $Customer_ID = intval(trim($_POST['Customer_ID'] ?? ""));
    $Vehicle_ID = intval(trim($_POST['Vehicle_ID'] ?? ""));
    $Description = trim($_POST['Description'] ?? "");
    $AppointmentDate = trim($_POST['AppointmentDate'] ?? "");
    $Status = trim($_POST['Status'] ?? "");
    $ServiceHistory = trim($_POST['ServiceHistory'] ?? "") ?: null;
    $User_ID = !empty(trim($_POST['User_ID'] ?? "")) ? intval(trim($_POST['User_ID'])) : null;

    // Process part names: may be array due to multiple selection
    $PartName = "";
    $selectedParts = [];
    if (isset($_POST['PartName'])) {
        if (is_array($_POST['PartName'])) {
            foreach ($_POST['PartName'] as $part) {
                $part = trim($part);
                if (!empty($part)) {
                    $selectedParts[] = $part;
                }
            }
            $PartName = !empty($selectedParts) ? $selectedParts[0] : "";
        } else {
            $PartName = trim($_POST['PartName']);
            if ($PartName !== "") {
                $selectedParts[] = $PartName;
            }
        }
    }

    if (!$Customer_ID || !$Vehicle_ID || empty($Description) || empty($AppointmentDate) || empty($Status)) {
        $errorMessage = "All required fields must be filled. Please select a valid customer and vehicle.";
    } else {
        // Start transaction
        $conn->begin_transaction();

        try {
            // Verify the Vehicle_ID actually exists
            $check_sql = "SELECT Vehicle_ID FROM vehicle WHERE Vehicle_ID = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $Vehicle_ID);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows == 0) {
                throw new Exception("Invalid vehicle selected. Vehicle ID $Vehicle_ID does not exist in the system.");
            }
            $check_stmt->close();

            $new_Part_ID = null;
            $old_Part_ID = $sr['Part_ID'];

            // Handle part changes and stock management
            if (!empty($PartName)) {
                // Get Part_ID for the new part and check stock
                $part_sql = "SELECT Part_ID, QuantityInStock FROM inventorypart WHERE PartName = ? AND QuantityInStock > 0";
                $part_stmt = $conn->prepare($part_sql);
                $part_stmt->bind_param("s", $PartName);
                $part_stmt->execute();
                $part_result = $part_stmt->get_result();

                if ($part_result->num_rows == 0) {
                    throw new Exception("Part '$PartName' is not available or out of stock.");
                }

                $part_data = $part_result->fetch_assoc();
                $new_Part_ID = $part_data['Part_ID'];
                $part_stmt->close();

                // If changing to a different part, handle stock adjustments
                if ($old_Part_ID != $new_Part_ID) {
                    // Return stock to old part if there was one
                    if ($old_Part_ID !== null) {
                        $return_stock_sql = "UPDATE inventorypart SET QuantityInStock = QuantityInStock + 1 WHERE Part_ID = ?";
                        $return_stmt = $conn->prepare($return_stock_sql);
                        $return_stmt->bind_param("i", $old_Part_ID);
                        $return_stmt->execute();
                        $return_stmt->close();
                    }

                    // Decrease stock from new part
                    $decrease_stock_sql = "UPDATE inventorypart SET QuantityInStock = QuantityInStock - 1 WHERE Part_ID = ?";
                    $decrease_stmt = $conn->prepare($decrease_stock_sql);
                    $decrease_stmt->bind_param("i", $new_Part_ID);
                    $decrease_stmt->execute();
                    $decrease_stmt->close();
                }
                // If same part, no stock changes needed
            } else {
                // No part selected now, return stock to old part if there was one
                if ($old_Part_ID !== null) {
                    $return_stock_sql = "UPDATE inventorypart SET QuantityInStock = QuantityInStock + 1 WHERE Part_ID = ?";
                    $return_stmt = $conn->prepare($return_stock_sql);
                    $return_stmt->bind_param("i", $old_Part_ID);
                    $return_stmt->execute();
                    $return_stmt->close();
                }
            }

            // Update service request
            $sql = "UPDATE servicerequests SET Customer_ID = ?, Vehicle_ID = ?, Description = ?, AppointmentDate = ?, Status = ?, ServiceHistory = ?, Part_ID = ?, User_ID = ? WHERE SR_ID = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iissssiii", $Customer_ID, $Vehicle_ID, $Description, $AppointmentDate, $Status, $ServiceHistory, $new_Part_ID, $User_ID, $SR_ID);

            if (!$stmt->execute()) {
                throw new Exception("Error updating service request: " . $conn->error);
            }
            $stmt->close();

            $conn->commit();
            header("Location: servicerequests.php?success=Service%20request%20updated%20successfully");
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $errorMessage = "Error: " . $e->getMessage();
        }
    }
}

// Fetch customers for dropdown
$cust_sql = "SELECT Customer_ID, FullName FROM customer ORDER BY FullName ASC";
$cust_query = mysqli_query($conn, $cust_sql);

// Fetch vehicles for dropdown
$veh_sql = "SELECT v.Vehicle_ID, v.Model, v.PlateNumber, c.FullName FROM vehicle v
            LEFT JOIN customer c ON v.Customer_ID = c.Customer_ID
            ORDER BY v.Model ASC";
$veh_query = mysqli_query($conn, $veh_sql);

// Fetch parts for dropdown (only parts with stock > 0)
$part_sql = "SELECT Part_ID, PartName, QuantityInStock FROM inventorypart WHERE QuantityInStock > 0 ORDER BY PartName ASC";
$part_query = mysqli_query($conn, $part_sql);

// Fetch staff/users for dropdown
$user_sql = "SELECT User_ID, FullName FROM user ORDER BY FullName ASC";
$user_query = mysqli_query($conn, $user_sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Service Request</title>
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

        

        /* ---- MAIN ---- */
        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .form-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 700px;
        }

        .form-container h2 {
            color: #0a43b4;
            font-size: 26px;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .form-container p {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid #dde4f5;
            border-radius: 8px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #0a43b4;
            box-shadow: 0 0 0 4px rgba(10, 67, 180, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 600;
        }

        .error {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

        .submit-btn,
        .cancel-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.25s ease;
            flex: 1;
        }

        .submit-btn {
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(10, 67, 180, 0.3);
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

        .required-note {
            text-align: center;
            margin-top: 20px;
            font-size: 12px;
            color: #666;
            font-style: italic;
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

            .form-container {
                padding: 30px 20px;
            }

            .button-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>Edit Service Request</h1>
        <div class="header-actions">
            <a href="servicerequests.php" class="btn-back">← Back to Service Requests</a>
        </div>
    </header>

    <main>
        <div class="form-container">
            <h2>Update Service Request</h2>
            <p>Modify the service request details below.</p>

            <?php if (!empty($errorMessage)): ?>
                <div class="message error">✗ <?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="Customer_ID">Customer Name *</label>
                    <select id="Customer_ID" name="Customer_ID" required>
                        <option value="">-- Select a Customer --</option>
                        <?php
                        if ($cust_query && mysqli_num_rows($cust_query) > 0) {
                            mysqli_data_seek($cust_query, 0); // Reset pointer
                            while ($cust = mysqli_fetch_assoc($cust_query)):
                        ?>
                            <option value="<?php echo htmlspecialchars($cust['Customer_ID']); ?>" <?php echo ($cust['Customer_ID'] == $sr['Customer_ID']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cust['FullName']); ?>
                            </option>
                        <?php
                            endwhile;
                        } else {
                        ?>
                            <option value="">No customers available</option>
                        <?php
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="Vehicle_ID">Vehicle *</label>
                    <select id="Vehicle_ID" name="Vehicle_ID" required>
                        <option value="">-- Select a Vehicle --</option>
                        <?php
                        if ($veh_query && mysqli_num_rows($veh_query) > 0) {
                            mysqli_data_seek($veh_query, 0); // Reset pointer
                            while ($veh = mysqli_fetch_assoc($veh_query)):
                        ?>
                            <option value="<?php echo htmlspecialchars($veh['Vehicle_ID']); ?>" <?php echo ($veh['Vehicle_ID'] == $sr['Vehicle_ID']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($veh['Model'] . " - " . $veh['PlateNumber'] . " (" . ($veh['FullName'] ?? "No Owner") . ")"); ?>
                            </option>
                        <?php
                            endwhile;
                        } else {
                        ?>
                            <option value="">No vehicles available</option>
                        <?php
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="Description">Description *</label>
                    <textarea id="Description" name="Description" placeholder="Describe the service request..." required><?php echo htmlspecialchars($sr['Description']); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="AppointmentDate">Appointment Date *</label>
                        <?php
                        $appointmentValue = '';
                        if (!empty($sr['AppointmentDate'])) {
                            $appointmentValue = date('Y-m-d\TH:i', strtotime($sr['AppointmentDate']));
                        }
                        ?>
                        <input type="datetime-local" id="AppointmentDate" name="AppointmentDate" value="<?php echo htmlspecialchars($appointmentValue); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="Status">Status *</label>
                        <select id="Status" name="Status" required>
                            <option value="">-- Select Status --</option>
                            <option value="Pending" <?php echo ($sr['Status'] == 'Pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="In Progress" <?php echo ($sr['Status'] == 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                            <option value="Completed" <?php echo ($sr['Status'] == 'Completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="Cancelled" <?php echo ($sr['Status'] == 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="ServiceHistory">Service History</label>
                    <textarea id="ServiceHistory" name="ServiceHistory" placeholder="Previous service history (optional)"><?php echo htmlspecialchars($sr['ServiceHistory'] ?? ''); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="PartName">Part Name</label>
                        <div id="parts-container">
                            <div class="part-row" style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                                <select name="PartName[]" style="flex: 1;">
                                    <option value="">-- Select Part (Optional) --</option>
                                    <?php
                                    if ($part_query && mysqli_num_rows($part_query) > 0) {
                                        mysqli_data_seek($part_query, 0); // Reset pointer
                                        while ($part = mysqli_fetch_assoc($part_query)):
                                    ?>
                                        <option value="<?php echo htmlspecialchars($part['PartName']); ?>" <?php echo ($part['PartName'] == $sr['PartName']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($part['PartName'] . " (Stock: " . $part['QuantityInStock'] . ")"); ?>
                                        </option>
                                    <?php
                                        endwhile;
                                    } else {
                                    ?>
                                        <option value="">No parts available</option>
                                    <?php
                                    }
                                    ?>
                                </select>
                                <button type="button" class="remove-part-btn" style="background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; display: none;">Remove</button>
                            </div>
                        </div>
                        <button type="button" id="add-part-btn" style="background: #1055df; color: white; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; margin-top: 10px;">+ Add Another Part</button>
                    </div>

                    <div class="form-group">
                        <label for="User_ID">Staff Assigned</label>
                        <select id="User_ID" name="User_ID">
                            <option value="">Select Staff (Optional)</option>
                            <?php
                            if ($user_query && mysqli_num_rows($user_query) > 0) {
                                mysqli_data_seek($user_query, 0); // Reset query pointer
                                while ($user = mysqli_fetch_assoc($user_query)) {
                                    $selected = ($user['User_ID'] == ($sr['User_ID'] ?? '')) ? 'selected' : '';
                                    echo '<option value="' . htmlspecialchars($user['User_ID']) . '" ' . $selected . '>' . htmlspecialchars($user['FullName']) . '</option>';
                                }
                            } else {
                                echo '<option value="">No staff available</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="button-group">
                    <button type="submit" name="submit" class="submit-btn">💾 Update Service Request</button>
                    <a href="servicerequests.php" class="cancel-btn">Cancel</a>
                </div>

                <div class="required-note">* Required fields</div>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Car Air Conditioning Shop Management System</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const partsContainer = document.getElementById('parts-container');
            const addPartBtn = document.getElementById('add-part-btn');
            let partCount = 1;

            // Function to create a new part row
            function createPartRow(selectedPart = '') {
                const partRow = document.createElement('div');
                partRow.className = 'part-row';
                partRow.style.cssText = 'display: flex; align-items: center; gap: 10px; margin-bottom: 10px;';

                const select = document.createElement('select');
                select.name = 'PartName[]';
                select.style.cssText = 'flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;';

                const optionDefault = document.createElement('option');
                optionDefault.value = '';
                optionDefault.textContent = '-- Select Part (Optional) --';
                select.appendChild(optionDefault);

                // Clone options from the first select
                const firstSelect = partsContainer.querySelector('select');
                if (firstSelect) {
                    Array.from(firstSelect.options).forEach(option => {
                        if (option.value !== '') { // Skip the default option
                            const newOption = document.createElement('option');
                            newOption.value = option.value;
                            newOption.textContent = option.textContent;
                            if (option.value === selectedPart) {
                                newOption.selected = true;
                            }
                            select.appendChild(newOption);
                        }
                    });
                }

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'remove-part-btn';
                removeBtn.textContent = 'Remove';
                removeBtn.style.cssText = 'background: #dc3545; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer;';

                removeBtn.addEventListener('click', function() {
                    partsContainer.removeChild(partRow);
                    partCount--;
                    updateRemoveButtons();
                });

                partRow.appendChild(select);
                partRow.appendChild(removeBtn);

                return partRow;
            }

            // Function to update remove button visibility
            function updateRemoveButtons() {
                const partRows = partsContainer.querySelectorAll('.part-row');
                partRows.forEach((row, index) => {
                    const removeBtn = row.querySelector('.remove-part-btn');
                    if (partRows.length > 1) {
                        removeBtn.style.display = 'block';
                    } else {
                        removeBtn.style.display = 'none';
                    }
                });
            }

            // Add part button click handler
            addPartBtn.addEventListener('click', function() {
                const newPartRow = createPartRow();
                partsContainer.appendChild(newPartRow);
                partCount++;
                updateRemoveButtons();
            });

            // Initial setup
            updateRemoveButtons();
        });
    </script>
</body>
</html>