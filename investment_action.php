<?php
session_start();
require 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

$userId  = $_SESSION['user_id'];
$setupId = (int)($_POST['setup_id'] ?? 0);
$coin    = trim($_POST['coin'] ?? '');
$budget  = (float)($_POST['budget'] ?? 0);

if ($setupId <= 0 || $coin === '' || $budget <= 0) {
    echo json_encode(['success'=>false,'message'=>'Invalid input']);
    exit;
}

/* FETCH SETUP DETAILS */
$setupStmt = $conn->prepare("
    SELECT setup_name, category 
    FROM trade_setups 
    WHERE id = ? AND user_id = ?
");
$setupStmt->bind_param("ii", $setupId, $userId);
$setupStmt->execute();
$setup = $setupStmt->get_result()->fetch_assoc();

if (!$setup) {
    echo json_encode(['success'=>false,'message'=>'Setup not found']);
    exit;
}

$setupName = $setup['setup_name'];
$category  = $setup['category'];

/* CHECK WALLET BALANCE */
$balStmt = $conn->prepare("
    SELECT 
        COALESCE(SUM(cr_amount),0) - COALESCE(SUM(dr_amount),0) AS balance
    FROM ledger
    WHERE user_id = ?
");
$balStmt->bind_param("i", $userId);
$balStmt->execute();
$balanceRow = $balStmt->get_result()->fetch_assoc();

$walletBalance = (float)$balanceRow['balance'];

if ($walletBalance < $budget) {
    echo json_encode([
        'success' => false,
        'message' => 'Insufficient wallet balance'
    ]);
    exit;
}



$conn->begin_transaction();

try {

    /* 1️⃣ INSERT INVESTMENT RUN */
    $stmt = $conn->prepare("
        INSERT INTO investment_runs (user_id, setup_id, coin, budget)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("iisd", $userId, $setupId, $coin, $budget);
    $stmt->execute();

    $investmentRunId = $conn->insert_id;

    /* 2️⃣ LEDGER DEBIT ENTRY */
    $description = "Investment in " . strtoupper($setupName) . " - " . strtoupper($category) . " through " . strtoupper($coin);


    $ledgerStmt = $conn->prepare("
        INSERT INTO ledger
        (user_id, description, dr_amount, cr_amount, reference_type, reference_id)
        VALUES (?, ?, ?, 0.00, 'investment', ?)
    ");
    $ledgerStmt->bind_param(
        "isdi",
        $userId,
        $description,
        $budget,
        $investmentRunId
    );
    $ledgerStmt->execute();

    /* 3️⃣ UPDATE SETUP STATUS */
    $updateStmt = $conn->prepare("
        UPDATE trade_setups
        SET total_runs = total_runs + 1,
            running_runs = running_runs + 1,
            status = 'running'
        WHERE id = ?
    ");
    $updateStmt->bind_param("i", $setupId);
    $updateStmt->execute();

    $conn->commit();

    echo json_encode(['success'=>true]);

} catch (Exception $e) {

    $conn->rollback();
    echo json_encode([
        'success'=>false,
        'message'=>'Investment failed'
    ]);
}
