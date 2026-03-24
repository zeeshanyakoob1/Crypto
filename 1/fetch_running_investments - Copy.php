<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'];

$sql = "
    SELECT r.*, s.setup_name
    FROM investment_runs r
    JOIN trade_setups s ON s.id = r.setup_id
    WHERE r.user_id = '$user_id'
    AND r.status = 'running'
    ORDER BY r.id DESC
";

$res = $conn->query($sql);

if ($res->num_rows == 0) {
    echo "<tr><td colspan='8' class='text-center'>No Running Investments</td></tr>";
    exit;
}

$i=1;
while ($row = $res->fetch_assoc()) {
    $pl = $row['current_value'] - $row['budget'];
    $color = $pl >= 0 ? 'green' : 'red';

    echo "<tr>
        <td>$i</td>
        <td>{$row['setup_name']}</td>
        <td>{$row['coin']}</td>
        <td>{$row['budget']}</td>
        <td>{$row['current_value']}</td>
        <td style='color:$color'>".number_format($pl,2)."</td>
        <td><span class='badge bg-success'>Running</span></td>
        <td>{$row['created_at']}</td>
    </tr>";
    $i++;
}
