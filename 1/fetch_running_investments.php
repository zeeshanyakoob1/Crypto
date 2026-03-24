<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'];

$sql = "
    SELECT 
        r.id,
        r.coin,
        r.budget,
        r.created_at,
        s.setup_name
    FROM investment_runs r
    JOIN trade_setups s ON s.id = r.setup_id
    WHERE r.user_id = '$user_id'
      AND r.status = 'running'
    ORDER BY r.id DESC
";

$res = $conn->query($sql);

if ($res->num_rows == 0) {
    echo "
        <tr>
            <td colspan='7' class='text-center'>No Running Investments</td>
        </tr>
    ";
    exit;
}

$i = 1;
while ($row = $res->fetch_assoc()) {

    // Duration
    $start = new DateTime($row['created_at']);
    $now   = new DateTime();
    $diff  = $start->diff($now);

    $duration = '';
    if ($diff->d > 0) $duration .= $diff->d . 'd ';
    if ($diff->h > 0) $duration .= $diff->h . 'h ';
    $duration .= $diff->i . 'm';

    echo "
    <tr>
        <td>{$i}</td>
        <td>{$row['setup_name']}</td>
        <td>{$row['coin']}</td>
        <td>{$row['budget']}</td>
        <td>{$row['created_at']}</td>
        <td>{$duration}</td>
        <td>
            <span class='badge bg-success'>Running</span>
            <button
                class='badge bg-danger border-0 ms-2'
                style='cursor:pointer'
                onclick='closeInvestment({$row['id']})'>
                Close Investment
            </button>
        </td>
    </tr>
    ";

    $i++;
}
