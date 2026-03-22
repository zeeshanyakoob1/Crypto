<?php
require 'db.php';

$setupId  = (int)$_POST['setup_id'];
$category = $_POST['category'];

switch ($category) {
    case 'spot_dca':
        $table = 'setup_spot_dca';
        break;

    case 'auto_invest':
        $table = 'setup_auto_invest';
        break;

    case 'spot_grid':
        $table = 'setup_spot_grid';
        break;

    default:
        echo json_encode([]);
        exit;
}

$res = $conn->query("SELECT * FROM {$table} WHERE setup_id = {$setupId} LIMIT 1");
if (!$res || !$res->num_rows) {
    echo json_encode([]);
    exit;
}

$data = $res->fetch_assoc();
unset($data['setup_id']);

foreach ($data as $k => $v) {
    if (is_numeric($v)) {
        if (str_contains($k, 'price')) {
            $data[$k] = number_format($v, 2);
        } elseif (str_contains($k, 'percentage')) {
            $data[$k] = $v . '%';
        } else {
            $data[$k] = number_format($v, 2);
        }
    }
}

echo json_encode($data);
