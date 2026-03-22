<?php
/*************************************************
 * PURE TABLE DATA EXPORT (NO HTML)
 * File: export_coin_history.php
 *************************************************/

/* START SESSION MANUALLY (NO HEADER FILE) */
session_start();

/* SECURITY */
if (!isset($_SESSION['user_id'])) {
    exit;
}

/* DB CONNECTION ONLY (NO HTML) */
require 'db.php';   // <-- use your DB connection file, NOT header.php

$symbol = $_GET['symbol'] ?? '';
if ($symbol === '') {
    exit;
}

/* LAST 30 DAYS */
$fromDate = date('Y-m-d', strtotime('-30 days'));

/* FORCE PURE CSV OUTPUT */
$filename = $symbol . '_last_30_days.csv';

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

/* OUTPUT STREAM */
$output = fopen('php://output', 'w');

/* TABLE HEADER ROW */
fputcsv($output, [
    'Date',
    'Open',
    'High',
    'Low',
    'Close',
    'Open to High',
    'Open to Low',
    'Change %'
]);

/* FETCH DATA */
$stmt = $conn->prepare("
    SELECT trade_date, open_price, high_price, low_price, close_price, change_percent
    FROM coin_history
    WHERE coin_symbol = ?
      AND trade_date >= ?
      AND trade_date < CURDATE()
    ORDER BY trade_date DESC
");
$stmt->bind_param("ss", $symbol, $fromDate);
$stmt->execute();
$result = $stmt->get_result();

/* DATA ROWS ONLY */
while ($row = $result->fetch_assoc()) {

    fputcsv($output, [
        date('m/d/Y', strtotime($row['trade_date'])),
        $row['open_price'],
        $row['high_price'],
        $row['low_price'],
        $row['close_price'],
        $row['high_price'] - $row['open_price'],
        $row['open_price'] - $row['low_price'],
        $row['change_percent']
    ]);
}

fclose($output);
$stmt->close();
exit;
