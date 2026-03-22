<?php
session_start();

include 'header.php';
include 'sidebar.php';
include 'topbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// -----------------------------
// 1. Fetch all coins
// -----------------------------
$coins = [];
$res = $conn->query("SELECT symbol, name FROM coins ORDER BY symbol ASC");
while ($row = $res->fetch_assoc()) {
    $coins[] = $row;
}

// -----------------------------
// 2. Fetch current prices
// -----------------------------
$prices = [];
$priceRes = $conn->query("SELECT symbol, price FROM tempdata");
while ($row = $priceRes->fetch_assoc()) {
    $prices[$row['symbol']] = $row['price'];
}

// -----------------------------
// 3. Fetch last 10 days history
// -----------------------------
$history = [];
$historyRes = $conn->query("
    SELECT coin_symbol, trade_date, close_price
    FROM coin_history
    WHERE trade_date >= DATE_SUB(CURDATE(), INTERVAL 10 DAY)
    ORDER BY trade_date DESC
");
while ($row = $historyRes->fetch_assoc()) {
    $symbol = $row['coin_symbol'];
    if (!isset($history[$symbol])) {
        $history[$symbol] = [];
    }
    $history[$symbol][] = $row['close_price'];
}

// -----------------------------
// 4. Fetch OPEN trade counts (IMPORTANT FIX)
// -----------------------------
$openTrades = [];

$stmt = $conn->prepare("
    SELECT symbol, COUNT(*) AS total
    FROM trade_orders
    WHERE user_id = ?
      AND status = 'OPEN'
    GROUP BY symbol
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $openTrades[$row['symbol']] = (int)$row['total']; // BTCUSDT
}
?>

<main class="main-content">

<div class="card" style="padding:20px">

    <h1>Crypto Coins</h1>
    <p style="margin-bottom:16px">Live prices from Binance (USDT)</p>

    <input id="searchInput"
           onkeyup="searchTable()"
           placeholder="Search coin"
           style="padding:8px 10px;border:1px solid var(--border-subtle);
                  border-radius:6px;margin-bottom:14px;width:240px;
                  background:var(--bg-surface);color:var(--text-primary);">

    <table id="coinTable" style="width:100%; border-collapse:collapse">
        <thead>
            <tr style="color:var(--text-secondary); cursor:pointer">
                <th onclick="sortTable(0,'str')" style="text-align:left">Coin ▲▼</th>
                <th style="text-align:left">Name</th>
                <th onclick="sortTable(2,'num')" style="text-align:right">Price ▲▼</th>
                <th onclick="sortTable(3,'num')" style="text-align:right">1d ▲▼</th>
                <th onclick="sortTable(4,'num')" style="text-align:right">5d ▲▼</th>
                <th onclick="sortTable(5,'num')" style="text-align:right">10d ▲▼</th>
                <th style="text-align:center;width:170px;">Action</th>
            </tr>
        </thead>

        <tbody>
        <?php foreach ($coins as $coin): ?>
            <?php
                $symbolKey   = $coin['symbol'] . 'USDT';
                $tradeCount = $openTrades[$symbolKey] ?? 0;
                $currentPrice = $prices[$symbolKey] ?? null;
            ?>

            <tr data-symbol="<?= $symbolKey ?>" style="border-top:1px solid var(--border-subtle)">

                <td>
                    <a href="coin_detail.php?symbol=<?= urlencode($symbolKey) ?>" class="coin-link">
<img src="assets/images/coins/<?= strtolower($coin['symbol']) ?>.png"
     width="26"
     style="margin-right:10px; vertical-align:middle;"
     onerror="this.src='assets/images/coins/default.png'">
                        <?= htmlspecialchars($coin['symbol']) ?>
                    </a>
                </td>

                <td><?= htmlspecialchars($coin['name']) ?></td>

                <td style="text-align:right">
                    <?= $currentPrice ? number_format($currentPrice,8) : '—' ?>
                </td>

                <?php
                $change = ['—','—','—'];
                $color  = ['black','black','black'];

                if ($currentPrice && isset($history[$symbolKey])) {
                    $days = $history[$symbolKey];
                    foreach ([0,4,9] as $i=>$d) {
                        if (isset($days[$d]) && $days[$d] != 0) {
                            $v = (($currentPrice - $days[$d]) / $days[$d]) * 100;
                            $change[$i] = number_format($v,2).'%';
                            $color[$i]  = $v < 0 ? 'red' : 'green';
                        }
                    }
                }
                ?>

                <td style="text-align:right;color:<?= $color[0] ?>"><?= $change[0] ?></td>
                <td style="text-align:right;color:<?= $color[1] ?>"><?= $change[1] ?></td>
                <td style="text-align:right;color:<?= $color[2] ?>"><?= $change[2] ?></td>

                <!-- ACTION COLUMN -->
<td style="padding:10px 20px; text-align:left; white-space:nowrap">

    <?php
        $symbolKey   = $coin['symbol'] . 'USDT';
        $tradeCount = $openTrades[$symbolKey] ?? 0;
    ?>

    <?php if ($tradeCount > 0): ?>
        <span class="trade-btn2" style="margin-right:8px; display:inline-block">
            <?= $tradeCount ?> Open Trade<?= $tradeCount > 1 ? 's' : '' ?>
        </span>
    <?php endif; ?>

    <a href="trade.php?symbol=<?= urlencode($symbolKey) ?>" class="trade-btn">
        + Trade
    </a>

</td>


            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function sortTable(col,type){/* unchanged */}
</script>

</main>

<?php include 'footer.php'; ?>
