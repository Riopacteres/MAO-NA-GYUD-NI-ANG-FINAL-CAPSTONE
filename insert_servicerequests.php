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

$dashboard_link = $is_admin ? "admin_dashboard.php" : "Dashboard.php";

include("database.php");

$errorMessage = "";

if (isset($_POST['submit'])) {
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

            $Part_ID = null;
            // Handle part selection and stock checking
            if (!empty($PartName)) {
                // Get Part_ID and check stock
                $part_sql = "SELECT Part_ID, QuantityInStock FROM inventorypart WHERE PartName = ? AND QuantityInStock > 0";
                $part_stmt = $conn->prepare($part_sql);
                $part_stmt->bind_param("s", $PartName);
                $part_stmt->execute();
                $part_result = $part_stmt->get_result();

                if ($part_result->num_rows == 0) {
                    throw new Exception("Part '$PartName' is not available or out of stock.");
                }

                $part_data = $part_result->fetch_assoc();
                $Part_ID = $part_data['Part_ID'];

                // Decrease stock quantity
                $update_stock_sql = "UPDATE inventorypart SET QuantityInStock = QuantityInStock - 1 WHERE Part_ID = ?";
                $update_stmt = $conn->prepare($update_stock_sql);
                $update_stmt->bind_param("i", $Part_ID);
                $update_stmt->execute();
                $update_stmt->close();

                $part_stmt->close();
            }

            // Insert service request
            $sql = "INSERT INTO servicerequests (Customer_ID, Vehicle_ID, Description, AppointmentDate, Status, ServiceHistory, Part_ID, User_ID) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iissssii", $Customer_ID, $Vehicle_ID, $Description, $AppointmentDate, $Status, $ServiceHistory, $Part_ID, $User_ID);

            if (!$stmt->execute()) {
                throw new Exception("Error creating service request: " . $conn->error);
            }
            $stmt->close();

            $conn->commit();
            header("Location: servicerequests.php?success=Service%20request%20added%20successfully");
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
if (!$cust_query) {
    $errorMessage = "Error fetching customers: " . mysqli_error($conn);
}

// Fetch vehicles for dropdown (we'll use JS to filter by customer)
$veh_sql = "SELECT v.Vehicle_ID, v.Customer_ID, v.Model, v.PlateNumber, c.FullName 
            FROM vehicle v 
            LEFT JOIN customer c ON v.Customer_ID = c.Customer_ID 
            ORDER BY v.Model ASC";
$veh_query = mysqli_query($conn, $veh_sql);
$vehicles_js = [];
if ($veh_query) {
    while ($row = mysqli_fetch_assoc($veh_query)) {
        $vehicles_js[] = $row;
    }
} else {
    $errorMessage = "Error fetching vehicles: " . mysqli_error($conn);
}


// Fetch parts for dropdown (only parts with stock > 0)
$part_sql = "SELECT Part_ID, PartName, QuantityInStock FROM inventorypart WHERE QuantityInStock > 0 ORDER BY PartName ASC";
$part_query = mysqli_query($conn, $part_sql);
if (!$part_query) {
    $errorMessage = "Error fetching parts: " . mysqli_error($conn);
}

// Fetch staff/users for dropdown
$user_sql = "SELECT User_ID, FullName FROM user ORDER BY FullName ASC";
$user_query = mysqli_query($conn, $user_sql);
if (!$user_query) {
    $errorMessage = "Error fetching staff: " . mysqli_error($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Service Request</title>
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

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (min-width: 600px) {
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

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .required-note {
            font-size: 12px;
            color: #999;
            margin-top: 20px;
            text-align: center;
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
    <h1>Add New Service Request</h1>
    <div class="header-actions">
      <a href="servicerequests.php" class="btn-back">← Back to Service Requests</a>
    </div>
  </header>

  <main>
    <div class="form-container">
      <h2>Service Request Information</h2>
      <p>Fill in the service request details below.</p>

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
                while ($cust = mysqli_fetch_assoc($cust_query)): 
            ?>
              <option value="<?php echo htmlspecialchars($cust['Customer_ID']); ?>"<?php echo (isset($_POST['Customer_ID']) && $_POST['Customer_ID'] == $cust['Customer_ID']) ? ' selected' : ''; ?>>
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
          <select id="Vehicle_ID" name="Vehicle_ID" required disabled>
            <option value="">-- Select a Customer first --</option>
          </select>
        </div>

        <div class="form-group">
          <label for="Description">Description *</label>
          <textarea id="Description" name="Description" placeholder="Describe the service request..." required></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="AppointmentDate">Appointment Date *</label>
            <input type="datetime-local" id="AppointmentDate" name="AppointmentDate" required>
          </div>

          <div class="form-group">
            <label for="Status">Status *</label>
            <select id="Status" name="Status" required>
              <option value="">-- Select Status --</option>
              <option value="Pending">Pending</option>
              <option value="In Progress">In Progress</option>
              <option value="Completed">Completed</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="ServiceHistory">Service History</label>
          <textarea type="text" id="ServiceHistory" name="ServiceHistory" placeholder="Previous service history "></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="PartName">Part Name</label>
            <div id="parts-container">
              <div class="part-row" style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                <select name="PartName[]" style="flex: 1;">
                  <option value="">-- Select Part --</option>
                  <?php
                  if ($part_query && mysqli_num_rows($part_query) > 0) {
                      mysqli_data_seek($part_query, 0); // Reset query pointer
                      while ($part = mysqli_fetch_assoc($part_query)):
                  ?>
                    <option value="<?php echo htmlspecialchars($part['PartName']); ?>">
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
              <option value="">-- Select Staff --</option>
              <?php
              if ($user_query && mysqli_num_rows($user_query) > 0) {
                while ($user = mysqli_fetch_assoc($user_query)) {
                  echo '<option value="' . htmlspecialchars($user['User_ID']) . '">' . htmlspecialchars($user['FullName']) . '</option>';
                }
              } else {
                echo '<option value="">No staff available</option>';
              }
              ?>
            </select>
          </div>
        </div>

        <div class="button-group">
          <button type="submit" name="submit" class="submit-btn">💾 Save Service Request</button>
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
    const vehiclesData = <?php echo json_encode($vehicles_js); ?>;
    const previousVehicle = <?php echo intval($_POST['Vehicle_ID'] ?? 0); ?>;
    document.addEventListener('DOMContentLoaded', function() {
      const partsContainer = document.getElementById('parts-container');
      const addPartBtn = document.getElementById('add-part-btn');
      let partCount = 1;
      
      // customer -> vehicle dependent dropdown
      const custSelect = document.getElementById('Customer_ID');
      const vehSelect = document.getElementById('Vehicle_ID');

      custSelect.addEventListener('change', function() {
        const custId = parseInt(this.value);
        // reset vehicle options
        vehSelect.innerHTML = '<option value="">-- Select a Vehicle --</option>';
        if (!custId) {
          vehSelect.disabled = true;
          return;
        }
        const matches = vehiclesData.filter(v => parseInt(v.Customer_ID) === custId);
        if (matches.length) {
          matches.forEach(v => {
            const o = document.createElement('option');
            o.value = v.Vehicle_ID;
            o.textContent = v.Model + ' - ' + v.PlateNumber;
            if (v.Vehicle_ID == previousVehicle) {
              o.selected = true;
            }
            vehSelect.appendChild(o);
          });
          vehSelect.disabled = false;
        } else {
          const o = document.createElement('option');
          o.textContent = 'No vehicles available';
          o.disabled = true;
          vehSelect.appendChild(o);
          vehSelect.disabled = true;
        }
      });

      // If form was posted back, keep previous selection
      if (custSelect.value) {
        custSelect.dispatchEvent(new Event('change'));
      }


      // Function to create a new part row
      function createPartRow() {
        const partRow = document.createElement('div');
        partRow.className = 'part-row';
        partRow.style.cssText = 'display: flex; align-items: center; gap: 10px; margin-bottom: 10px;';

        const select = document.createElement('select');
        select.name = 'PartName[]';
        select.style.cssText = 'flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;';

        const optionDefault = document.createElement('option');
        optionDefault.value = '';
        optionDefault.textContent = '-- Select Part --';
        select.appendChild(optionDefault);

        // Clone options from the first select
        const firstSelect = partsContainer.querySelector('select');
        if (firstSelect) {
          Array.from(firstSelect.options).forEach(option => {
            if (option.value !== '') { // Skip the default option
              const newOption = document.createElement('option');
              newOption.value = option.value;
              newOption.textContent = option.textContent;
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
