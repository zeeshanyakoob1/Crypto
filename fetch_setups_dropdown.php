<?php
session_start();
require 'db.php';

$userId = $_SESSION['user_id'];

$sql = "SELECT id, setup_name FROM trade_setups WHERE user_id = $userId";
$result = $conn->query($sql);

echo '<option value="">Select Setup</option>';

while ($row = $result->fetch_assoc()) {
    echo '<option value="'.$row['id'].'">'.$row['setup_name'].'</option>';
}
