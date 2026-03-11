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

include("database.php");

$errorMessage = "";
$successMessage = "";

if (isset($_POST['submit'])) {
    $FullName = trim($_POST['FullName'] ?? "");
    $PhoneNumber = trim($_POST['PhoneNumber'] ?? "");
    $Email = trim($_POST['Email'] ?? "");
    $Address = trim($_POST['Address'] ?? "");
    $Brands = $_POST['Brand'] ?? [];
    $Models = $_POST['Model'] ?? [];
    $PlateNumbers = $_POST['PlateNumber'] ?? [];

    if (empty($FullName) || empty($PhoneNumber) || empty($Email) || empty($Address)) {
        $errorMessage = "Customer information is required";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert customer
            $sql = "INSERT INTO customer (FullName, PhoneNumber, Email, Address) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $FullName, $PhoneNumber, $Email, $Address);
            $stmt->execute();
            $customer_id = $conn->insert_id;
            $stmt->close();
            
            // Insert vehicles if provided
            $vehiclesInserted = 0;
            for ($i = 0; $i < count($Brands); $i++) {
                $brand = trim($Brands[$i] ?? "");
                $model = trim($Models[$i] ?? "");
                $plate = trim($PlateNumbers[$i] ?? "");
                
                // Skip empty vehicle entries
                if (empty($brand) && empty($model) && empty($plate)) {
                    continue;
                }
                
                // Validate that all fields are filled for each vehicle
                if (empty($brand) || empty($model) || empty($plate)) {
                    throw new Exception("All fields must be filled for Vehicle " . ($i + 1));
                }
                
                $vehicle_sql = "INSERT INTO vehicle (Customer_ID, Brand, Model, PlateNumber) VALUES (?, ?, ?, ?)";
                $vehicle_stmt = $conn->prepare($vehicle_sql);
                $vehicle_stmt->bind_param("isss", $customer_id, $brand, $model, $plate);
                $vehicle_stmt->execute();
                $vehicle_stmt->close();
                $vehiclesInserted++;
            }
            
            $conn->commit();
            
            $message = "Customer added successfully";
            if ($vehiclesInserted > 0) {
                $message .= " with $vehiclesInserted vehicle" . ($vehiclesInserted > 1 ? "s" : "");
            }
            
            header("Location: customer.php?status=success&message=" . urlencode($message));
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $errorMessage = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Customer</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #0a43b4;
            --primary-hover: #edeff2;
            --primary-light: #e5e9f5;
            --bg-gradient: linear-gradient(135deg, #f0f3ff, #ffffff);
            --text-dark: #333333;
            --text-label: #555555;
            --border-color: #d0d6e2;
            --white: #ffffff;
            --shadow: 0 10px 30px rgba(0,0,0,0.15);
            --error-color: #f8d7da;
        }

        * {
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg-gradient);
            display: flex;
            flex-direction: column;
        }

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
        }

        header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 700;
            letter-spacing: 0.5px;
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
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
}

        main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .form-wrapper {
            background: var(--white);
            width: 100%;
            max-width: 500px;
            padding: 40px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            border: 1px solid #e8ecf5;
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-wrapper h2 {
            text-align: center;
            color: var(--primary-color);
            margin-bottom: 30px;
            font-weight: 700;
            letter-spacing: -0.5px;
            font-size: 22px;
        }

        .input-field {
            margin-bottom: 22px;
            position: relative;
        }

        .input-field label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--text-label);
            font-weight: 500;
        }

        .input-field input {
            width: 100%;
            padding: 14px 16px;
            border-radius: 10px;
            border: 1.5px solid var(--border-color);
            font-size: 15px;
            font-family: 'Poppins', sans-serif;
            color: var(--text-dark);
            outline: none;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .input-field input:focus {
            border-color: var(--primary-color);
            background: var(--white);
            box-shadow: 0 0 0 4px rgba(10, 67, 180, 0.1);
        }

        .form-buttons {
            display: flex;
            gap: 12px;
            margin-top: 28px;
        }

        input[type="submit"],
        .btn {
            flex: 1;
            padding: 16px 20px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        input[type="submit"] {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 4px 6px rgba(10, 67, 180, 0.2);
        }

        input[type="submit"]:hover {
            background: linear-gradient(135deg, #052a78, #0a43b4);
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(10, 67, 180, 0.3);
        }

        input[type="submit"]:active {
            transform: translateY(0);
        }

        .btn-cancel {
            background: var(--primary-light);
            color: var(--primary-color);
            border: 1.5px solid var(--border-color);
        }

        .btn-cancel:hover {
            background: #e0e6ff;
            border-color: var(--primary-color);
        }

        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
            text-align: center;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-error {
            background: var(--error-color);
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        footer {
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            text-align: center;
            padding: 16px 0;
            font-size: 13px;
            box-shadow: 0 -3px 12px rgba(10, 67, 180, 0.15);
        }

        @media (max-width: 720px) {
            header h1 {
                font-size: 20px;
            }

            main {
                padding: 20px 15px;
            }

            .form-wrapper {
                padding: 30px 20px;
            }

            .form-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>Add New Customer & Vehicle</h1>
         <div class="header-actions">
      <a href="vehicle.php" class="btn-back">← Back to Vehicles</a>
    </div>
    </header>

    <main>
        <div class="form-wrapper">
            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($errorMessage); ?></div>
            <?php endif; ?>

            <h2>Customer & Vehicle Information</h2>

            <form method="POST" action="">
                <div class="input-field">
                    <label for="FullName">Full Name *</label>
                    <input type="text" id="FullName" name="FullName" autocomplete="name" placeholder="Enter full name" required>
                </div>

                <div class="input-field">
                    <label for="PhoneNumber">Phone Number *</label>
                    <input type="tel" id="PhoneNumber" name="PhoneNumber" autocomplete="tel" placeholder="Enter phone number" required>
                </div>

                <div class="input-field">
                    <label for="Email">Email *</label>
                    <input type="email" id="Email" name="Email" autocomplete="email" placeholder="Enter email address" required>
                </div>

                <div class="input-field">
                    <label for="Address">Address *</label>
                    <input type="text" id="Address" name="Address" autocomplete="street-address" placeholder="Enter address" required>
                </div>

                <h3 style="margin-top: 30px; margin-bottom: 15px; color: var(--primary-color); font-size: 18px; font-weight: 600;">Vehicle Information</h3>

                <div id="vehicles-container">
                    <div class="vehicle-entry" style="border: 1px solid #e0e6ff; border-radius: 8px; padding: 15px; margin-bottom: 15px; background: #f8f9ff;">
                        <h4 style="margin: 0 0 10px 0; color: var(--primary-color); font-size: 14px; font-weight: 600;">Vehicle 1</h4>
                        <div class="input-field">
                            <label for="Brand_0">Vehicle Brand</label>
                            <input type="text" id="Brand_0" name="Brand[]" placeholder="e.g., Toyota">
                        </div>

                        <div class="input-field">
                            <label for="Model_0">Vehicle Model</label>
                            <input type="text" id="Model_0" name="Model[]" placeholder="e.g., Camry">
                        </div>

                        <div class="input-field">
                            <label for="PlateNumber_0">Plate Number</label>
                            <input type="text" id="PlateNumber_0" name="PlateNumber[]" placeholder="e.g., ABC-1234">
                        </div>
                        <button type="button" class="remove-vehicle-btn" style="background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 12px; display: none;" onclick="removeVehicle(this)">Remove</button>
                    </div>
                </div>

                <button type="button" id="add-vehicle-btn" style="background: var(--primary-color); color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; font-weight: 600; margin-bottom: 20px;">+ Add Another Vehicle</button>

                <div class="form-buttons">
                    <input type="submit" name="submit" value=" Save Customer">
                    <a href="customer.php" class="btn btn-cancel"> Cancel</a>
                </div>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; <?php echo date("Y"); ?> Car Air Conditioning Shop Management System</p>
    </footer>

    <script>
        let vehicleCount = 1;

        document.getElementById('add-vehicle-btn').addEventListener('click', function() {
            const container = document.getElementById('vehicles-container');
            const vehicleEntry = document.createElement('div');
            vehicleEntry.className = 'vehicle-entry';
            vehicleEntry.style.cssText = 'border: 1px solid #e0e6ff; border-radius: 8px; padding: 15px; margin-bottom: 15px; background: #f8f9ff;';

            vehicleEntry.innerHTML = `
                <h4 style="margin: 0 0 10px 0; color: var(--primary-color); font-size: 14px; font-weight: 600;">Vehicle ${vehicleCount + 1}</h4>
                <div class="input-field">
                    <label for="Brand_${vehicleCount}">Vehicle Brand</label>
                    <input type="text" id="Brand_${vehicleCount}" name="Brand[]" placeholder="e.g., Toyota">
                </div>
                <div class="input-field">
                    <label for="Model_${vehicleCount}">Vehicle Model</label>
                    <input type="text" id="Model_${vehicleCount}" name="Model[]" placeholder="e.g., Camry">
                </div>
                <div class="input-field">
                    <label for="PlateNumber_${vehicleCount}">Plate Number</label>
                    <input type="text" id="PlateNumber_${vehicleCount}" name="PlateNumber[]" placeholder="e.g., ABC-1234">
                </div>
                <button type="button" class="remove-vehicle-btn" style="background: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 12px;" onclick="removeVehicle(this)">Remove</button>
            `;

            container.appendChild(vehicleEntry);
            vehicleCount++;

            // Show remove button on first vehicle if there are multiple vehicles
            updateRemoveButtons();
        });

        function removeVehicle(button) {
            const vehicleEntry = button.parentElement;
            vehicleEntry.remove();
            vehicleCount--;

            // Update vehicle numbers
            updateVehicleNumbers();

            // Update remove buttons visibility
            updateRemoveButtons();
        }

        function updateVehicleNumbers() {
            const vehicleEntries = document.querySelectorAll('.vehicle-entry');
            vehicleEntries.forEach((entry, index) => {
                const h4 = entry.querySelector('h4');
                h4.textContent = `Vehicle ${index + 1}`;
            });
        }

        function updateRemoveButtons() {
            const vehicleEntries = document.querySelectorAll('.vehicle-entry');
            const removeButtons = document.querySelectorAll('.remove-vehicle-btn');

            if (vehicleEntries.length > 1) {
                removeButtons.forEach(btn => btn.style.display = 'inline-block');
            } else {
                removeButtons.forEach(btn => btn.style.display = 'none');
            }
        }
    </script>
</body>
</html>