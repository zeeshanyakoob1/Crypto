<?php
session_start();
require 'db.php'; // provides $conn (MySQLi)

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$action  = $_POST['action'] ?? '';

/*
|--------------------------------------------------------------------------
| RENAME SETUP (INLINE EDIT)
|--------------------------------------------------------------------------
*/
if ($action === 'rename') {

    $id   = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');

    if ($id <= 0 || $name === '') {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }

    $stmt = $conn->prepare(
        "UPDATE trade_setups
         SET setup_name = ?
         WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("sii", $name, $id, $user_id);
    $stmt->execute();

    echo json_encode(['success' => true]);
    exit;
}

/*
|--------------------------------------------------------------------------
| DELETE SETUP
|--------------------------------------------------------------------------
*/
if ($action === 'delete') {

    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        exit;
    }

    $stmt = $conn->prepare(
        "DELETE FROM trade_setups
         WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    echo json_encode(['success' => true]);
    exit;
}

/*
|--------------------------------------------------------------------------
| CLONE SETUP
|--------------------------------------------------------------------------
*/
if ($action === 'clone') {

    $id = (int) ($_POST['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        exit;
    }

    $stmt = $conn->prepare(
        "INSERT INTO trade_setups (user_id, setup_name, category)
         SELECT user_id,
                CONCAT(setup_name, ' Copy'),
                category
         FROM trade_setups
         WHERE id = ? AND user_id = ?"
    );
    $stmt->bind_param("ii", $id, $user_id);
    $stmt->execute();

    echo json_encode(['success' => true]);
    exit;
}

/*
|--------------------------------------------------------------------------
| INVALID ACTION
|--------------------------------------------------------------------------
*/
echo json_encode(['success' => false, 'message' => 'Invalid action']);
exit;
