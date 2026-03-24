<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    exit;
}

$userId = $_SESSION['user_id'];

// Get filters
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$roi_min = $_GET['roi_min'] ?? '';
$roi_max = $_GET['roi_max'] ?? '';

// Build WHERE clause
$where = ["t.user_id = $userId"];
if ($search) $where[] = "t.setup_name LIKE '%$search%'";
if ($category) $where[] = "t.category = '$category'";

// Prepare WHERE SQL
$whereSql = implode(' AND ', $where);

// Base query to calculate live stats from investment_runs
$sql = "
SELECT 
    t.id AS setup_id,
    t.setup_name,
    t.category,

    COALESCE(dca.trailing_tp, 0) AS trailing_tp,
    COALESCE(dca.price_deviation, 0) AS price_deviation,
    COALESCE(dca.quantity_deviation, 0) AS quantity_deviation,
    COALESCE(dca.countdown, 0) AS countdown,

    COUNT(r.id) AS total_runs,
    SUM(r.status = 'running') AS running,
    SUM(r.status IN ('stopped','closed')) AS completed,

    CASE
        WHEN SUM(r.budget) > 0 
        THEN ROUND(
            SUM(COALESCE(r.final_value, r.current_value, 0) - r.budget) 
            / SUM(r.budget) * 100, 2
        )
        ELSE 0
    END AS roi
FROM trade_setups t
LEFT JOIN setup_spot_dca dca ON dca.setup_id = t.id
LEFT JOIN investment_runs r ON t.id = r.setup_id
WHERE $whereSql
GROUP BY t.id
ORDER BY t.created_at DESC
LIMIT 0,25

";

// Execute query
$result = $conn->query($sql);

// Check if any setups found
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<tr>
                <!-- SETUP NAME -->
                <td>
                    <span id='name-text-{$row['setup_id']}'>{$row['setup_name']}</span>
                    <input type='text' class='form-control d-none' id='name-input-{$row['setup_id']}' value='{$row['setup_name']}'>
                </td>

                <!-- CATEGORY -->
                <td>{$row['category']}</td>

                <!-- STATS -->
                <td class='text-end'>{$row['total_runs']}</td>
                <td class='text-end'>{$row['running']}</td>
                <td class='text-end'>{$row['completed']}</td>
                <td class='text-end'>{$row['roi']}</td>

<!-- ACTIONS -->
<td class='text-end text-nowrap'>
    <!-- Edit -->
    <button class='btn btn-sm btn-light border me-1' onclick='enableEdit(" . $row['setup_id'] . ")'>
        <i class='fa fa-edit text-primary'></i>
    </button>

    <!-- Clone -->
    <button class='btn btn-sm btn-light border me-1' onclick='cloneSetup(" . $row['setup_id'] . ")'>
        <i class='fa fa-clone text-secondary'></i>
    </button>

    <!-- DETAILS (NEW ICON) -->
    <button class='btn btn-sm btn-light border me-1 setup-details-btn'
        data-setup-id='" . $row['setup_id'] . "'
        data-category='" . $row['category'] . "'
        title='View Setup Details'>
        <i class='fa fa-info-circle text-info'></i>
    </button>

    <!-- Delete -->
    <button class='btn btn-sm btn-light border' onclick='deleteSetup(" . $row['setup_id'] . ")'>
        <i class='fa fa-trash text-danger'></i>
    </button>
</td>

              </tr>";
    }
} else {
    echo "<tr><td colspan='7' class='text-center'>No setups found</td></tr>";
}
?>
