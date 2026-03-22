<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    exit;
}

$userId = $_SESSION['user_id'];

// Common setup info
$setup_name = trim($_POST['setup_name'] ?? '');
$category   = $_POST['category'] ?? '';

if (!$setup_name || !$category) {
    die('Setup name and category are required.');
}

// 1️⃣ Insert into trade_setups first
$stmt = $conn->prepare("INSERT INTO trade_setups (user_id, setup_name, category, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("iss", $userId, $setup_name, $category);

if (!$stmt->execute()) {
    die("DB error (trade_setups): " . $conn->error);
}

$setup_id = $stmt->insert_id;

// 2️⃣ Insert into category-specific table
switch ($category) {

    case 'spot_dca':
        // Read and sanitize Spot DCA fields
        $buy_percentage     = max(0, floatval($_POST['buy_percentage'] ?? 0));
        $sell_percentage    = max(0, floatval($_POST['sell_percentage'] ?? 0));
        $total_runs         = max(1, intval($_POST['total_runs'] ?? 1));
        $amount_per_run     = max(0, floatval($_POST['amount_per_run'] ?? 0));
        $trailing_tp        = max(0, floatval($_POST['trailing_tp'] ?? 0));
        $price_deviation    = max(0, floatval($_POST['price_deviation'] ?? 0));
        $quantity_deviation = max(0, floatval($_POST['quantity_deviation'] ?? 0));
        $countdown          = max(0, intval($_POST['countdown'] ?? 0));

        $stmt2 = $conn->prepare("
            INSERT INTO setup_spot_dca 
            (setup_id, buy_percentage, sell_percentage, total_runs, amount_per_run, trailing_tp, price_deviation, quantity_deviation, countdown)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

$stmt2->bind_param(
    "iddiddddi",
    $setup_id,
    $buy_percentage,
    $sell_percentage,
    $total_runs,
    $amount_per_run,
    $trailing_tp,
    $price_deviation,
    $quantity_deviation,
    $countdown
);


        if (!$stmt2->execute()) {
            die("DB error (setup_spot_dca): " . $conn->error);
        }
        break;

    case 'spot_grid':
        // Read and sanitize Spot Grid fields
        $lower_price      = max(0, floatval($_POST['lower_price'] ?? 0));
        $upper_price      = max(0, floatval($_POST['upper_price'] ?? 0));
        $grid_count       = max(1, intval($_POST['grid_count'] ?? 1));
        $total_investment = max(0, floatval($_POST['total_investment'] ?? 0));

        $stmt2 = $conn->prepare("
            INSERT INTO setup_spot_grid 
            (setup_id, lower_price, upper_price, grid_count, total_investment)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt2->bind_param("ddidd", $setup_id, $lower_price, $upper_price, $grid_count, $total_investment);

        if (!$stmt2->execute()) {
            die("DB error (setup_spot_grid): " . $conn->error);
        }
        break;

    case 'auto_invest':
        // Read and sanitize Auto Invest fields
        $investment_frequency = $_POST['investment_frequency'] ?? '';
        $investment_amount    = max(0, floatval($_POST['investment_amount'] ?? 0));

        if (!in_array($investment_frequency, ['daily', 'weekly', 'monthly'])) {
            die('Invalid investment frequency.');
        }

        $stmt2 = $conn->prepare("
            INSERT INTO setup_auto_invest 
            (setup_id, investment_frequency, investment_amount)
            VALUES (?, ?, ?)
        ");
        $stmt2->bind_param("isd", $setup_id, $investment_frequency, $investment_amount);

        if (!$stmt2->execute()) {
            die("DB error (setup_auto_invest): " . $conn->error);
        }
        break;

    default:
        die('Unknown category.');
}

// 3️⃣ Redirect back to setups page
header("Location: setups.php?success=1");
exit;
