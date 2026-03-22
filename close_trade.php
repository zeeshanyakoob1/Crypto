<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// -------------------------
// POST: process close trade
// -------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $trade_id   = $_POST['trade_id'] ?? null;
    $sell_price = $_POST['sell_price'] ?? null;

    if (!$trade_id || !$sell_price || !is_numeric($sell_price) || $sell_price <= 0) {
        $_SESSION['error'] = "Invalid sell price.";
        header("Location: close_trade.php?trade_id=" . $trade_id);
        exit;
    }

    // Fetch BUY trade to close
    $stmt = $conn->prepare("SELECT * FROM trade_orders WHERE id = ? AND user_id = ? AND side = 'BUY' AND status = 'OPEN'");
    $stmt->bind_param("ii", $trade_id, $user_id);
    $stmt->execute();
    $buy_trade = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$buy_trade) {
        $_SESSION['error'] = "Trade not found or already closed.";
        header("Location: portfolio.php");
        exit;
    }

    // Convert to strings for DECIMAL precision
    $qty_str        = (string)$buy_trade['quantity'];
    $sell_price_str = (string)$sell_price;

    // Begin transaction
    $conn->begin_transaction();

    try {
        // 1️⃣ Update BUY trade → SETTLED
        $stmt = $conn->prepare("UPDATE trade_orders SET status = 'SETTLED', settled_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $trade_id);
        $stmt->execute();
        $stmt->close();

        // 2️⃣ Insert SELL trade
        $stmt = $conn->prepare("
            INSERT INTO trade_orders
            (user_id, symbol, base_coin, quote_coin, side, quantity, price, status, created_at, settled_at)
            VALUES (?, ?, ?, ?, 'SELL', ?, ?, 'SETTLED', NOW(), NOW())
        ");
        $stmt->bind_param(
            "isssss",
            $user_id,
            $buy_trade['symbol'],
            $buy_trade['base_coin'],
            $buy_trade['quote_coin'],
            $qty_str,
            $sell_price_str
        );
        $stmt->execute();
        $stmt->close();

        // 3️⃣ Insert SELL ledger entry (credit USDT)
        $sell_qty    = (float)$buy_trade['quantity'];
        $gross_usdt  = $sell_price * $sell_qty;
        $fee_rate    = 0.001;                   // 0.1% Binance fee
        $fee         = $gross_usdt * $fee_rate; // commission
        $net_credit  = $gross_usdt - $fee;

        $ledger_description = sprintf(
            "Sell %.8f %s @ %.8f USDT",
            $sell_qty,
            $buy_trade['base_coin'],
            $sell_price
        );

        $stmt = $conn->prepare("
            INSERT INTO ledger
            (user_id, description, dr_amount, cr_amount, reference_type, reference_id)
            VALUES (?, ?, 0, ?, 'TRADE_SELL', ?)
        ");
        $stmt->bind_param(
            "isdi",
            $user_id,
            $ledger_description,
            $net_credit,
            $trade_id
        );
        $stmt->execute();
        $stmt->close();

        // Commit transaction
        $conn->commit();

        $_SESSION['success'] = "Trade closed successfully.";
        header("Location: portfolio.php");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error closing trade: " . $e->getMessage();
        header("Location: portfolio.php");
        exit;
    }
}

// -------------------------
// GET: show close trade form
// -------------------------
$trade_id = $_GET['trade_id'] ?? null;

if (!$trade_id || !is_numeric($trade_id)) {
    $_SESSION['error'] = "Invalid trade ID.";
    header("Location: portfolio.php");
    exit;
}

// Fetch BUY trade
$stmt = $conn->prepare("SELECT * FROM trade_orders WHERE id = ? AND user_id = ? AND side = 'BUY' AND status = 'OPEN'");
$stmt->bind_param("ii", $trade_id, $user_id);
$stmt->execute();
$buy_trade = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$buy_trade) {
    $_SESSION['error'] = "Trade not found or already closed.";
    header("Location: portfolio.php");
    exit;
}

// -------------------------
// Include header & display form
// -------------------------
include 'header.php';
include 'sidebar.php';
include 'topbar.php';
?>

<main class="main-content">
<div class="card" style="padding:20px; max-width:500px; margin:auto;">
    <h2>Close Trade: <?= htmlspecialchars($buy_trade['symbol']) ?></h2>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <table class="table table-bordered mt-3">
        <tr>
            <th>Coin</th>
            <td><?= htmlspecialchars($buy_trade['symbol']) ?></td>
        </tr>
        <tr>
            <th>Quantity</th>
            <td><?= number_format($buy_trade['quantity'], 8) ?></td>
        </tr>
        <tr>
            <th>Buy Price</th>
            <td><?= number_format($buy_trade['price'], 8) ?></td>
        </tr>
        <tr>
            <th>Buy Date</th>
            <td><?= date('d M Y H:i', strtotime($buy_trade['created_at'])) ?></td>
        </tr>
    </table>

    <form method="post" class="mt-3">
        <input type="hidden" name="trade_id" value="<?= $buy_trade['id'] ?>">
        <div class="mb-3">
            <label>Sell Price</label>
            <input type="number" step="0.00000001" name="sell_price" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success">Close Trade</button>
        <a href="portfolio.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</main>

<?php include 'footer.php'; ?>
