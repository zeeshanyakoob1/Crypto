<?php
session_start();
include 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

$investment_id = (int)($_POST['investment_id'] ?? 0);
$final_value   = (float)($_POST['final_value'] ?? 0);

if ($investment_id <= 0 || $final_value <= 0) {
    echo json_encode(['success'=>false,'message'=>'Invalid final value']);
    exit;
}

/* FETCH RUNNING INVESTMENT + SETUP */
$q = $conn->query("
    SELECT 
        ir.budget,
        ir.coin,
        ts.id AS setup_id,
        ts.setup_name,
        ts.category
    FROM investment_runs ir
    JOIN trade_setups ts ON ts.id = ir.setup_id
    WHERE ir.id = $investment_id
      AND ir.user_id = '$user_id'
      AND ir.status = 'running'
");

if ($q->num_rows == 0) {
    echo json_encode(['success'=>false,'message'=>'Investment not found']);
    exit;
}

$row = $q->fetch_assoc();

$budget    = (float)$row['budget'];
$profit    = $final_value - $budget;
$coin      = $row['coin'];
$setupName = $row['setup_name'];
$category  = $row['category'];

$conn->begin_transaction();

try {

    /* 1️⃣ CLOSE INVESTMENT */
    $conn->query("
        UPDATE investment_runs
        SET
            final_value = '$final_value',
            profit = '$profit',
            status = 'closed',
            closed_at = NOW()
        WHERE id = $investment_id
    ");

    /* 2️⃣ LEDGER CREDIT ENTRY */
    $description = "Close Investment "
        . strtoupper($setupName)
        . " - "
        . strtoupper($category)
        . " through "
        . strtoupper($coin);

    $stmt = $conn->prepare("
        INSERT INTO ledger
        (user_id, description, dr_amount, cr_amount, reference_type, reference_id)
        VALUES (?, ?, 0.00, ?, 'investment_close', ?)
    ");
    $stmt->bind_param(
        "isdi",
        $user_id,
        $description,
        $final_value,
        $investment_id
    );
    $stmt->execute();

    $conn->commit();

    echo json_encode(['success'=>true]);

} catch (Exception $e) {

    $conn->rollback();
    echo json_encode(['success'=>false,'message'=>'Close investment failed']);
}
