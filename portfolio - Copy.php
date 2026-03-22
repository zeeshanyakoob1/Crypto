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
                <th class="text-end">Rate</th>
                <th class="text-end">Current Price</th>
                <th class="text-end">Change %</th>
                <th class="text-end">Days Held</th>
                <th class="text-end">Limits</th>
                <th class="text-center">Actions</th>
            </tr>
            </thead>
            <tbody>

            <?php
            // 🔥 Fetch all BUY trades latest first
            $sql = "
                SELECT 
                    t.id,
                    t.base_coin,
                    t.quote_coin,
                    t.quantity,
                    t.price,
                    t.created_at
                FROM trade_orders t
                WHERE t.user_id = ?
                  AND t.side = 'BUY'
                ORDER BY t.created_at DESC
            ";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                die("SQL Prepare Error: " . $conn->error);
            }

            $stmt->bind_param("i", $user_id);
            if (!$stmt->execute()) {
                die("SQL Execute Error: " . $stmt->error);
            }

            $res = $stmt->get_result();

            if ($res->num_rows == 0):
            ?>
                <tr>
                    <td colspan="8" class="text-center text-muted">No trades found</td>
                </tr>
            <?php endif; ?>

            <?php
            // Track the latest trade per coin
            $latestTradePerCoin = [];

            // First, find the latest trade id for each coin
            $res->data_seek(0); // reset pointer
            while ($row = $res->fetch_assoc()) {
                $coin = $row['base_coin'];
                if (!isset($latestTradePerCoin[$coin])) {
                    $latestTradePerCoin[$coin] = $row['id'];
                }
            }

            // Reset pointer again to loop for display
            $res->data_seek(0);
            while ($row = $res->fetch_assoc()):
                $trade_id  = $row['id'];
                $coin      = $row['base_coin'];
                $quote     = $row['quote_coin'];
                $qty       = $row['quantity'];
                $buy_price = $row['price'];
                $buy_date  = $row['created_at'];

                // Days held (add 1 to avoid 0 for same day)
$today = new DateTime('today');       // set today to 00:00
$buyDate = new DateTime($buy_date);
$buyDate->setTime(0,0);               // normalize buy date to 00:00
$days_held = $today->diff($buyDate)->days;

                // Fetch current price
                $symbol = $coin . $quote;
                $price_result = $conn->query("
                    SELECT price 
                    FROM tempdata 
                    WHERE symbol='" . $conn->real_escape_string($symbol) . "'
                    ORDER BY fetched_at DESC 
                    LIMIT 1
                ");

                $current_price = ($price_result && $price_result->num_rows > 0)
                    ? $price_result->fetch_assoc()['price']
                    : $buy_price;

                // Change %
                $change = ($current_price - $buy_price) / $buy_price * 100;

                // Limits
                $buy_limit  = $buy_price * 0.95;
                $sell_limit = $buy_price * 1.05;

                // Coin image
                $img_path = "assets/images/coins/" . strtolower($coin) . ".png";
                if (!file_exists($img_path)) {
                    $img_path = "assets/images/coins/default.png";
                }

                // Status logic
                if ($trade_id == $latestTradePerCoin[$coin]) {
                    // Latest trade: calculate actual status
                    if ($change >= 5) {
                        $suggestion = 'SELL';
                    } elseif ($change <= -5) {
                        $suggestion = 'REBUY';
                    } else {
                        $suggestion = 'HOLD';
                    }
                } else {
                    // Older trade: always HOLD
                    $suggestion = 'HOLD';
                }
            ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center" style="gap:10px;">
                            <img src="<?= $img_path ?>" width="22" height="22" style="border-radius:50%;">
                            <span><?= htmlspecialchars($coin) ?></span>
                        </div>
                    </td>

                    <td class="text-end"><?= $qty ?></td>
                    <td class="text-end"><?= number_format($buy_price, 4) ?> USDT</td>
                    <td class="text-end"><?= number_format($current_price, 4) ?> USDT</td>

                    <td class="text-end <?= ($change >= 0) ? 'text-success' : 'text-danger' ?> fw-bold">
                        <?= number_format($change, 2) ?>%
                    </td>

                    <td class="text-end"><?= $days_held ?> day<?= ($days_held != 1 ? 's' : '') ?></td>

                    <td class="text-end">
                        Buy Limit:
                        <span class="text-success"><?= number_format($buy_limit, 4) ?> USDT</span><br>
                        Sell Limit:
                        <span class="text-danger"><?= number_format($sell_limit, 4) ?> USDT</span>
                    </td>

                    <td class="text-center">
                        <a href="#" class="trade-btn2" style="margin-right:5px; pointer-events:none;">
                            <?= $suggestion ?>
                        </a>

                        <!-- 🔥 CLOSE INDIVIDUAL TRADE -->
                        <a href="close_trade.php?trade_id=<?= $trade_id ?>" class="trade-btn">
                            Close Trade
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>
</div>

</main>

<?php include 'footer.php'; ?>
