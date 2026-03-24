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
    $sell_qty   = $_POST['sell_qty'] ?? null;
    $sell_date  = $_POST['sell_date'] ?? date("Y-m-d");

    if (!$trade_id || !$sell_price || !$sell_qty) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: close_trade.php?trade_id=".$trade_id);
        exit;
    }

    // Fetch existing BUY trade
    $stmt = $conn->prepare(
        "SELECT * FROM trade_orders 
         WHERE id=? AND user_id=? AND side='BUY' AND status='OPEN'"
    );
    $stmt->bind_param("ii", $trade_id, $user_id);
    $stmt->execute();
    $buy = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$buy) {
        $_SESSION['error'] = "Trade not found.";
        header("Location: portfolio.php");
        exit;
    }

    $original_qty = (float)$buy['quantity'];

    if ($sell_qty > $original_qty) {
        $_SESSION['error'] = "Sell quantity cannot exceed remaining quantity.";
        header("Location: close_trade.php?trade_id=".$trade_id);
        exit;
    }

    $conn->begin_transaction();

    try {

        // 1️⃣ Insert SELL trade always
        $stmt = $conn->prepare("
            INSERT INTO trade_orders
            (user_id, symbol, base_coin, quote_coin, side, quantity, price, status, created_at, settled_at)
            VALUES (?, ?, ?, ?, 'SELL', ?, ?, 'SETTLED', ?, ?)
        ");
        $stmt->bind_param(
            "isssssss",
            $user_id,
            $buy['symbol'],
            $buy['base_coin'],
            $buy['quote_coin'],
            $sell_qty,
            $sell_price,
            $sell_date,
            $sell_date
        );
        $stmt->execute();
        $stmt->close();

        // 2️⃣ Ledger entry
        $gross  = $sell_qty * $sell_price;
        $fee    = $gross * 0.001;
        $net    = $gross - $fee;

        $desc = "Sell {$sell_qty} {$buy['base_coin']} @ {$sell_price}";

        $stmt = $conn->prepare("
            INSERT INTO ledger
            (user_id, description, dr_amount, cr_amount, reference_type, reference_id)
            VALUES (?, ?, 0, ?, 'TRADE_SELL', ?)
        ");
        $stmt->bind_param("isdi", $user_id, $desc, $net, $trade_id);
        $stmt->execute();
        $stmt->close();

        // 3️⃣ Partial OR Full Close
        if ($sell_qty == $original_qty) {
            // fully settled
            $stmt = $conn->prepare("UPDATE trade_orders SET status='SETTLED', settled_at=? WHERE id=?");
            $stmt->bind_param("si", $sell_date, $trade_id);
        } else {
            // partially close: reduce quantity
            $remaining_qty = $original_qty - $sell_qty;
            $stmt = $conn->prepare("UPDATE trade_orders SET quantity=? WHERE id=?");
            $stmt->bind_param("di", $remaining_qty, $trade_id);
        }
        $stmt->execute();
        $stmt->close();

        $conn->commit();

        $_SESSION['success'] = "Trade updated successfully.";
        header("Location: portfolio.php");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error: " . $e->getMessage();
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
    <label>Sell Date</label>
    <input type="date" 
           name="sell_date" 
           class="form-control" 
           required 
           style="background:#fff; cursor:pointer;">
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const dateInput = document.querySelector("input[name='sell_date']");
    dateInput.addEventListener("click", function () {
        this.showPicker();   // Works now because input is type="date"
    });
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const picker = document.querySelector(".datepicker");
    picker.addEventListener("click", function() {
        this.showPicker(); // Chrome built-in date picker
    });
    picker.type = "date"; // convert dynamic
});
</script>

<div class="mb-3">
    <label>Quantity to Sell</label>
    <input type="number"
           step="0.00000001"
           name="sell_qty"
           value="<?= $buy_trade['quantity'] ?>"
           max="<?= $buy_trade['quantity'] ?>"
           class="form-control"
           required>
</div>
        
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
