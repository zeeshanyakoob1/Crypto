<?php
require 'db.php';

$result = $conn->query("SELECT symbol, name FROM coins");

echo '<option value="">Select Coin</option>';

while ($row = $result->fetch_assoc()) {
    echo '<option value="'.$row['symbol'].'">'.$row['symbol'].' - '.$row['name'].'</option>';
}
