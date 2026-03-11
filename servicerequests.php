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

include('database.php');

// Pagination setup
$records_per_page = 10;
$current_page = max(1, intval($_GET['page'] ?? 1));
$offset = ($current_page - 1) * $records_per_page;

$search = trim($_GET['search'] ?? "");
$successMessage = isset($_GET['success']) ? urldecode($_GET['success']) : "";

$sql = "SELECT sr.*, c.FullName, v.Model, p.PartName, u.FullName as StaffName FROM servicerequests sr 
        LEFT JOIN customer c ON sr.Customer_ID = c.Customer_ID 
        LEFT JOIN vehicle v ON sr.Vehicle_ID = v.Vehicle_ID
        LEFT JOIN inventorypart p ON sr.Part_ID = p.Part_ID
        LEFT JOIN user u ON sr.User_ID = u.User_ID";

if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($conn, $search);
    $sql .= " WHERE c.FullName LIKE '%$search_escaped%' OR v.Model LIKE '%$search_escaped%' OR sr.Description LIKE '%$search_escaped%' OR sr.Status LIKE '%$search_escaped%'";
}

$count_sql = str_replace("SELECT sr.*, c.FullName, v.Model", "SELECT COUNT(*) as total", $sql);
$count_query = mysqli_query($conn, $count_sql);
$count_row = mysqli_fetch_assoc($count_query);
$total_requests = $count_row['total'];
$total_pages = ceil($total_requests / $records_per_page);

$sql .= " ORDER BY sr.SR_ID DESC LIMIT $records_per_page OFFSET $offset";
$query = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Requests</title>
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
            padding: 20px 30px;
            box-shadow: 0 3px 12px rgba(10, 67, 180, 0.35);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        header h1 {
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .page-title {
            font-size: 28px;
            color: #0a43b4;
            font-weight: 700;
            margin-bottom: 30px;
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

        .header-nav a {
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

        .header-nav .btn-primary {
            background-color: rgba(255, 255, 255, 0.25);
        }

        /* ---- MAIN ---- */
        main {
            flex: 1;
            padding: 40px 30px;
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        .success-message {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 14px 16px;
            border-radius: 8px;
            border-left: 4px solid #4caf50;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            flex: 1;
            min-width: 250px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid #dde4f5;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: #0a43b4;
            box-shadow: 0 0 0 4px rgba(10, 67, 180, 0.1);
        }

        .add-btn {
            padding: 10px 18px;
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            padding: 11px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            box-shadow: 0 3px 10px rgba(10, 67, 180, 0.25);
            transition: all 0.25s ease;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: linear-gradient(135deg, #052a78, #0a43b4);
            transform: translateY(-2px);
            box-shadow: 0 4px 14px rgba(10, 67, 180, 0.35);
        }

        .table-section {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 14px rgba(0, 0, 0, 0.07);
            border: 1px solid #e8ecf5;
            overflow-x: auto;
        }

        .stats {
            margin-bottom: 20px;
            padding: 0 0 15px 0;
            border-bottom: 1px solid #eef1f8;
            color: #666;
            font-size: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table thead tr {
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
        }

        table th {
            padding: 14px 16px;
            text-align: left;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        table td {
            padding: 14px 16px;
            font-size: 13px;
            border-bottom: 1px solid #eef1f8;
            color: #555;
        }

        table tbody tr:hover {
            background: #f8f9ff;
        }

        table tbody tr:last-child td {
            border-bottom: none;
        }

        .action-cell {
            font-size: 12px;
            white-space: nowrap;
        }

        .action-cell a {
            color: #0a43b4;
            text-decoration: none;
            margin-right: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .action-cell a:hover {
            color: #1560e8;
            text-decoration: underline;
        }

        .action-cell .delete-link {
            color: #d11a2a;
        }

        .action-cell .delete-link:hover {
            color: #a31321;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 12px;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-in-progress {
            background: #cfe2ff;
            color: #084298;
        }

        .status-completed {
            background: #d1e7dd;
            color: #0f5132;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #842029;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #999;
        }

        .empty-state h3 {
            margin-bottom: 8px;
            color: #aaa;
            font-size: 18px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .page-btn {
            display: inline-block;
            padding: 10px 14px;
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(10, 67, 180, 0.2);
        }

        .page-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(10, 67, 180, 0.3);
        }

        .page-info {
            padding: 10px 14px;
            background: #e5e9f5;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #0a43b4;
        }

        /* ---- FOOTER ---- */
        footer {
            background: linear-gradient(135deg, #0a43b4, #1560e8);
            color: white;
            text-align: center;
            padding: 14px 0;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            header {
                flex-d5px;
            }

            header h1 {
                font-size: 18px;
                text-align: center;
            }

            .header-actions {
                width: 100%;
                justify-content: center;
            }

            main {
                padding: 20px 15px;
            }

            .controls {
                flex-direction: column;
                align-items: stretch;
            }

            .search-box {
                min-width: unset;
            }

            .btn {
                width: 100%;
            }

            table th, table td {
                padding: 10px 8px;
                font-size: 12px
                text-align: center;
            }
        }
    </style>
</head>
<body>
  <header>
    <h1>Service Requests</h1>
    <div class="header-actions">
        <div class="header-nav">
      <a href="customer.php" class="btn-primary">👥 Customers</a>
      <a href="vehicle.php" class="btn-primary">🚗 Vehicles</a>
      <a href="servicerequests.php" class="btn-primary">🔧 Service Requests</a>
      <a href="<?php echo $dashboard_link; ?>" class="btn-back">← Back to Dashboard</a>
    </div>
  </header>

  <main>
     <h2 class="page-title">🔧 Service Requests</h2>

    <div class="content">
      <?php if (!empty($successMessage)): ?>
        <div class="success-message">✓ <?php echo htmlspecialchars($successMessage); ?></div>
      <?php endif; ?>

      <div class="controls">
        <div class="search-box">
          <input type="text" id="searchInput" placeholder="🔍 Search by customer, vehicle, description, or status..." value="<?php echo htmlspecialchars($search); ?>" onkeypress="handleSearch(event)">
        </div>
        <a href="insert_servicerequests.php" class="btn">+ Add Service Request</a>
      </div>

      <form method="GET" style="display:none;">
        <input type="hidden" name="search" id="searchField" value="<?php echo htmlspecialchars($search); ?>">
      </form>

      <div class="table-section">
        <div class="stats">
          <strong id="resultCount"><?php echo "Showing " . (($current_page - 1) * $records_per_page + 1) . " - " . min($current_page * $records_per_page, $total_requests) . " of " . $total_requests . " service request(s)"; ?></strong>
        </div>
        <?php if (mysqli_num_rows($query) > 0): ?>
          <table>
            <thead>
              <tr>
                <th>SR ID</th>
                <th>Customer</th>
                <th>Vehicle</th>
                <th>Description</th>
                <th>Appointment Date</th>
                <th>Status</th>
                <th>Part Used</th>
                <th>Staff Assigned</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = mysqli_fetch_assoc($query)): ?>
                <tr>
                  <td>#<?php echo htmlspecialchars($row["SR_ID"]); ?></td>
                  <td><?php echo htmlspecialchars($row["FullName"] ?? "N/A"); ?></td>
                  <td><?php echo htmlspecialchars($row["Model"] ?? "N/A"); ?></td>
                  <td><?php echo htmlspecialchars(substr($row["Description"], 0, 30)) . (strlen($row["Description"]) > 30 ? "..." : ""); ?></td>
                  <td><?php echo htmlspecialchars(!empty($row["AppointmentDate"]) ? date('Y-m-d H:i', strtotime($row["AppointmentDate"])) : ''); ?></td>
                  <td>
                    <span class="status-badge status-<?php echo strtolower(str_replace(' ', '-', $row["Status"])); ?>">
                      <?php echo htmlspecialchars($row["Status"]); ?>
                    </span>
                  </td>
                  <td><?php echo htmlspecialchars($row["PartName"] ?? "No part used"); ?></td>
                  <td><?php echo htmlspecialchars($row["StaffName"] ?? "Not assigned"); ?></td>
                  <td class="action-cell">
                    <a href="edit_sr.php?id=<?php echo htmlspecialchars($row['SR_ID']); ?>">✎ Edit</a>
                    <a href="delete_sr.php?id=<?php echo htmlspecialchars($row['SR_ID']); ?>" class="delete-link" onclick="return confirm('⚠️ Are you sure you want to delete this service request?');">🗑 Delete</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        <?php else: ?>
          <div class="empty-state">
            <h3>No Service Requests Found</h3>
            <p><?php echo !empty($search) ? "Try adjusting your search criteria or " : ""; ?><a href="insert_servicerequests.php" style="color: #0a43b4; text-decoration: underline;">add a new service request</a>.</p>
          </div>
        <?php endif; ?>

        <?php if ($total_pages > 1): ?>
          <div class="pagination">
            <?php if ($current_page > 1): ?>
              <a href="servicerequests.php?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-btn">« First</a>
              <a href="servicerequests.php?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-btn">‹ Previous</a>
            <?php endif; ?>
            
            <span class="page-info">Page <?php echo $current_page; ?> of <?php echo $total_pages; ?></span>
            
            <?php if ($current_page < $total_pages): ?>
              <a href="servicerequests.php?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-btn">Next ›</a>
              <a href="servicerequests.php?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" class="page-btn">Last »</a>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <footer>
    <p>&copy; <?php echo date("Y"); ?> Car Air Conditioning Shop Management System</p>
  </footer>

  <script>
    function handleSearch(event) {
      if (event.key === 'Enter') {
        document.getElementById('searchField').value = document.getElementById('searchInput').value;
        document.querySelector('form').submit();
      }
    }
  </script>
</body>
</html>
