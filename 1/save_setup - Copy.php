<?php
require_once __DIR__ . "/db.php";
require_once __DIR__ . "/auth_check.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: setups.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* ================= COMMON FIELDS ================= */
$setup_name  = trim($_POST['setup_name'] ?? '');
$category    = $_POST['category'] ?? '';
$description = trim($_POST['description'] ?? '');

if ($setup_name === '' || $category === '') {
    die("Invalid setup data");
}

/* ================= INSERT MAIN SETUP ================= */
$stmt = $conn->prepare("
    INSERT INTO trade_setups
    (user_id, setup_name, category, status, description)
    VALUES (?, ?, ?, 'paused', ?)
");

$stmt->bind_param("isss", $user_id, $setup_name, $category, $description);
$stmt->execute();

$setup_id = $conn->insert_id;

/* ================= SPOT DCA ================= */
if ($category === 'spot_dca') {

    $buy_percentage   = floatval($_POST['buy_percentage'] ?? 0);
    $sell_percentage  = floatval($_POST['sell_percentage'] ?? 0);
    $total_runs       = intval($_POST['total_runs'] ?? 0);
    $amount_per_run   = floatval($_POST['amount_per_run'] ?? 0);

    $stmt = $conn->prepare("
        INSERT INTO setup_spot_dca
        (setup_id, buy_percentage, sell_percentage, total_runs, amount_per_run)
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iddid",
        $setup_id,
        $buy_percentage,
        $sell_percentage,
        $total_runs,
        $amount_per_run
    );

    $stmt->execute();
}

/* ================= SPOT GRID ================= */
if ($category === 'spot_grid') {

    $lower_price       = floatval($_POST['lower_price'] ?? 0);
    $upper_price       = floatval($_POST['upper_price'] ?? 0);
    $grid_count        = intval($_POST['grid_count'] ?? 0);
    $total_investment  = floatval($_POST['total_investment'] ?? 0);

    $stmt = $conn->prepare("
        INSERT INTO setup_spot_grid
        (setup_id, lower_price, upper_price, grid_count, total_investment, order_size)
        VALUES (?, ?, ?, ?, ?, 0)
    ");

    $stmt->bind_param(
        "iddid",
        $setup_id,
        $lower_price,
        $upper_price,
        $grid_count,
        $total_investment
    );

    $stmt->execute();
}

/* ================= AUTO INVEST ================= */
if ($category === 'auto_invest') {

    $investment_frequency = $_POST['investment_frequency'] ?? '';
    $investment_amount    = floatval($_POST['investment_amount'] ?? 0);

    $stmt = $conn->prepare("
        INSERT INTO setup_auto_invest
        (setup_id, investment_frequency, investment_amount)
        VALUES (?, ?, ?)
    ");

    $stmt->bind_param(
        "isd",
        $setup_id,
        $investment_frequency,
        $investment_amount
    );

    $stmt->execute();
}

/* ================= REDIRECT ================= */
header("Location: setups.php");
exit;
