<?php
require 'db.php'; // gives $conn

// 1. Get coins
$result = $conn->query("SELECT id, symbol FROM coins");
$coins = $result->fetch_all(MYSQLI_ASSOC);

// 2. Fetch Binance prices
$binanceJson = file_get_contents('https://api.binance.com/api/v3/ticker/price');
$binance = json_decode($binanceJson, true);

if (!$binance) {
    echo json_encode(['status' => 'error', 'message' => 'Binance API error']);
    exit;
}

// Convert Binance prices to associative array
$prices = [];
foreach ($binance as $row) {
    $prices[$row['symbol']] = $row['price'];
}

// 3. Prepare insert/update query
$sql = "
INSERT INTO tempdata (coin_id, symbol, price)
VALUES (?, ?, ?)
ON DUPLICATE KEY UPDATE
    price = VALUES(price),
    fetched_at = CURRENT_TIMESTAMP
";

$stmt = $conn->prepare($sql);

$count = 0;

foreach ($coins as $coin) {
    $pair = strtoupper($coin['symbol']) . 'USDT';

    if (!isset($prices[$pair])) {
        continue;
    }

    $stmt->bind_param(
        'isd',
        $coin['id'],
        $pair,
        $prices[$pair]
    );

    $stmt->execute();
    $count++;
}

$stmt->close();

echo json_encode([
    'status'  => 'success',
    'updated' => $count
]);
