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
    <h1 class="mb-1">Portfolio</h1>
    <p class="mb-3">Your crypto holdings overview</p>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
            <tr>
                <th>Coin</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Avg Rate</th>
                <th class="text-end">Current Price</th>
                <th class="text-end">Change %</th>
            </tr>
            </thead>

            <tbody>

<?php
// 🔹 CLUBBED SUMMARY PER COIN
$sql = "
    SELECT 
        base_coin,
        quote_coin,
        SUM(quantity) AS total_qty,
        SUM(quantity * price) / SUM(quantity) AS avg_price
    FROM trade_orders
    WHERE user_id = ?
      AND side = 'BUY'
 AND status = 'OPEN'
    GROUP BY base_coin, quote_coin
    ORDER BY MAX(created_at) DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo '<tr><td colspan="5" class="text-center text-muted">No trades found</td></tr>';
}

while ($row = $result->fetch_assoc()) {

    $coin = $row['base_coin'];
    $quote = $row['quote_coin'];
    $qty = $row['total_qty'];
    $avg_price = $row['avg_price'];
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
        : $avg_price;

    $change = ($current_price - $avg_price) / $avg_price * 100;

    // 🔹 Coin Image
    $img_path = "assets/images/coins/" . strtolower($coin) . ".png";
    if (!file_exists($img_path)) {
        $img_path = "assets/images/coins/default.png";
    }
?>

<!-- SUMMARY ROW -->
<tr class="coin-row" data-coin="<?= $coin ?>" style="cursor:pointer;">
    <td>
        <div class="d-flex align-items-center" style="gap:8px;">
            <img src="<?= $img_path ?>" width="22" height="22" alt="<?= $coin ?>">
            <strong><?= htmlspecialchars($coin) ?></strong>
        </div>
    </td>

    <td class="text-end"><?= number_format($qty, 6) ?></td>
    <td class="text-end"><?= number_format($avg_price, 4) ?></td>
    <td class="text-end"><?= number_format($current_price, 4) ?></td>
    <td class="text-end <?= $change >= 0 ? 'text-success' : 'text-danger' ?>">
        <?= number_format($change, 2) ?>%
    </td>
</tr>

<!-- DETAILS ROW -->
<tr id="detail-<?= $coin ?>" style="display:none;">
    <td colspan="5">

        <div style="margin:20px;">

            <table class="table table-bordered align-middle table-sm mb-0" style="font-size:13px;">
                <thead>
                <tr>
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
    // 🔻 Individual trades
    $trade_sql = "
        SELECT id, quantity, price, created_at
        FROM trade_orders
        WHERE user_id = ?
          AND side = 'BUY'
  AND status = 'OPEN'
          AND base_coin = ?
        ORDER BY created_at DESC
    ";

    $trade_stmt = $conn->prepare($trade_sql);
    $trade_stmt->bind_param("is", $user_id, $coin);
    $trade_stmt->execute();
    $trades = $trade_stmt->get_result();

    while ($t = $trades->fetch_assoc()) {

        $t_change = ($current_price - $t['price']) / $t['price'] * 100;
        $days = (new DateTime('today'))->diff(new DateTime($t['created_at']))->days;
?>
                <tr>
                    <td><?= date('d M Y', strtotime($t['created_at'])) ?></td>
                    <td class="text-end"><?= $t['quantity'] ?></td>
                    <td class="text-end"><?= number_format($t['price'], 4) ?></td>
                    <td class="text-end <?= $t_change >= 0 ? 'text-success' : 'text-danger' ?>">
                        <?= number_format($t_change, 2) ?>%
                    </td>
                    <td class="text-end"><?= $days ?> d</td>
                    <td class="text-center">
                        <a href="close_trade.php?trade_id=<?= $t['id'] ?>" class="trade-btn">
                            Close
                        </a>
                    </td>
                </tr>
<?php } ?>

                </tbody>
            </table>

        </div>

    </td>
</tr>

<?php } ?>

            </tbody>
        </table>
    </div>
</div>

</main>

<script>
document.querySelectorAll('.coin-row').forEach(row => {
    row.addEventListener('click', function () {
        const detail = document.getElementById('detail-' + this.dataset.coin);
        detail.style.display =
            (detail.style.display === 'none' || detail.style.display === '')
            ? 'table-row'
            : 'none';
    });
});
</script>

<?php include 'footer.php'; ?>
