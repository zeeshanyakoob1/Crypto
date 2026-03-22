<?php
session_start();
include 'db.php';

$user_id = $_SESSION['user_id'];

$investment_id = (int)$_POST['investment_id'];
$final_value   = (float)$_POST['final_value'];

if ($final_value <= 0) {
    echo json_encode(['success'=>false,'message'=>'Invalid final value']);
    exit;
}

// Fetch running investment
$q = $conn->query("
    SELECT budget
    FROM investment_runs
    WHERE id = $investment_id
      AND user_id = '$user_id'
      AND status = 'running'
");

if ($q->num_rows == 0) {
    echo json_encode(['success'=>false,'message'=>'Investment not found']);
    exit;
}

$row    = $q->fetch_assoc();
$budget = $row['budget'];
$profit = $final_value - $budget;

// Close investment
$conn->query("
    UPDATE investment_runs
    SET
        final_value = '$final_value',
        profit = '$profit',
        status = 'closed',
        closed_at = NOW()
    WHERE id = $investment_id
");

echo json_encode(['success'=>true]);
