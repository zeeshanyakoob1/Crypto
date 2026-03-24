<?php
session_start();
include 'header.php';
include 'sidebar.php';
include 'topbar.php';
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
?>

<main class="main-content">

<div class="card" style="padding:20px">
    <h1 class="mb-1">Open Trades</h1>
    <p class="mb-3">Your unsettled trades ready to close</p>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
            <tr>
                <th>Coin</th>
                <th>Date</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Rate</th>
                <th class="text-end">Change %</th>
                <th class="text-end">Days Held</th>
                <th class="text-center">Action</th>
            </tr>
            </thead>

            <tbody>

<?php
// 🔹 Fetch only the last pending (OPEN) trade per coin
$sql = "
    SELECT t1.id, t1.base_coin, t1.quote_coin, t1.quantity, t1.price, t1.created_at
    FROM trade_orders t1
    INNER JOIN (
        SELECT base_coin, MAX(created_at) AS last_trade
        FROM trade_orders
        WHERE user_id = ?
          AND side = 'BUY'
          AND status = 'OPEN'
        GROUP BY base_coin
    ) t2 ON t1.base_coin = t2.base_coin AND t1.created_at = t2.last_trade
    WHERE t1.user_id = ?
      AND t1.side = 'BUY'
      AND t1.status = 'OPEN'
    ORDER BY t1.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo '<tr><td colspan="7" class="text-center text-muted">No trades found</td></tr>';
}

while ($row = $result->fetch_assoc()) {

    $trade_id = $row['id'];
    $coin = $row['base_coin'];
    $quote = $row['quote_coin'];
    $qty = $row['quantity'];
    $rate = $row['price'];
    $trade_date = $row['created_at'];
    $symbol = $coin . $quote;

    // 🔹 Current Price
    $price_q = $conn->query("
        SELECT price FROM tempdata
        WHERE symbol = '".$conn->real_escape_string($symbol)."'
        ORDER BY fetched_at DESC
        LIMIT 1
    ");

    $current_price = ($price_q && $price_q->num_rows)
        ? $price_q->fetch_assoc()['price']
        : $rate;

    // 🔹 Change %
    $change = ($current_price - $rate) / $rate * 100;

    // 🔹 Days Held
    $days_held = (new DateTime('today'))->diff(new DateTime($trade_date))->days;

    // 🔹 Coin Image
    $img_path = "assets/images/coins/" . strtolower($coin) . ".png";
    if (!file_exists($img_path)) {
        $img_path = "assets/images/coins/default.png";
    }
?>

<tr>
    <td>
        <div class="d-flex align-items-center" style="gap:8px;">
            <img src="<?= $img_path ?>" width="22" height="22" alt="<?= $coin ?>">
            <strong><?= htmlspecialchars($coin) ?></strong>
        </div>
    </td>
    <td><?= date('d M Y', strtotime($trade_date)) ?></td>
    <td class="text-end"><?= number_format($qty, 8) ?></td>
    <td class="text-end"><?= number_format($rate, 4) ?></td>
    <td class="text-end <?= $change >= 0 ? 'text-success' : 'text-danger' ?>">
        <?= number_format($change, 2) ?>%
    </td>
    <td class="text-end"><?= $days_held ?> d</td>
    <td class="text-center">
        <a href="close_trade.php?trade_id=<?= $trade_id ?>" class="trade-btn">
            Close
        </a>
    </td>
</tr>

<?php } ?>

            </tbody>
        </table>
    </div>
</div>

</main>

<?php include 'footer.php'; ?>