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

$user_id = (int)$_SESSION['user_id'];
$symbol  = $_GET['symbol'] ?? '';

if (!$symbol || !str_ends_with($symbol, 'USDT')) {
    die("Invalid trading pair");
}

$base_coin  = str_replace('USDT', '', $symbol);
$quote_coin = 'USDT';
$fee_rate   = 0.001; // 0.1% Binance fee

/* ===============================
   FETCH MARKET PRICE
================================ */
$priceRow = $conn->query("
    SELECT price FROM tempdata WHERE symbol = '$symbol'
")->fetch_assoc();

$market_price = (float)($priceRow['price'] ?? 0);
if ($market_price <= 0) die("Price not available");

/* ===============================
   FETCH AVAILABLE USDT BALANCE
================================ */
$balRes = $conn->query("
    SELECT 
        IFNULL(SUM(cr_amount),0) - IFNULL(SUM(dr_amount),0) AS balance
    FROM ledger
    WHERE user_id = $user_id
");
$usdt_balance = (float)($balRes->fetch_assoc()['balance'] ?? 0);

/* ===============================
   HANDLE BUY FORM
================================ */
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $price = (float)$_POST['price'];
    $qty   = (float)$_POST['quantity'];
    $trade_date = $_POST['trade_date'];

    if ($price <= 0 || $qty <= 0) {
        $error = "Invalid price or quantity";
    } else {

        $gross = $price * $qty;         // amount before fee
        $fee   = $gross * $fee_rate;    // commission
        $total = $gross + $fee;         // total USDT to debit

        // Refresh available balance from ledger (to prevent mismatch)
        $balRes = $conn->query("
            SELECT IFNULL(SUM(cr_amount),0) - IFNULL(SUM(dr_amount),0) AS balance
            FROM ledger
            WHERE user_id = $user_id
        ");
        $usdt_balance = (float)($balRes->fetch_assoc()['balance'] ?? 0);

        if ($total > $usdt_balance) {
            $error = "Insufficient USDT balance";
        } else {

            $conn->begin_transaction();

            try {
                /* ---- INSERT TRADE ORDER ---- */
                $conn->query("
    INSERT INTO trade_orders
    (user_id, symbol, base_coin, quote_coin, side,
     order_type, price, quantity, gross_amount,
     commission_rate, commission_amount, commission_asset,
     net_amount, status, trade_date)
    VALUES
    ($user_id, '$symbol', '$base_coin', '$quote_coin', 'BUY',
     'MARKET', $price, $qty, $gross,
     $fee_rate, $fee, '$quote_coin',
     $gross, 'OPEN', '$trade_date')
");

                $trade_id = $conn->insert_id;

                /* ---- LEDGER: DEBIT USDT ONLY ---- */
                $ledger_description = sprintf(
                    "Buy %.8f %s @%.8f %s",
                    $qty,
                    $base_coin,
                    $price,
                    $quote_coin
                );

                $conn->query("
                    INSERT INTO ledger
                    (user_id, description, dr_amount, cr_amount, reference_type, reference_id)
                    VALUES
                    ($user_id, '$ledger_description', $total, 0, 'TRADE_BUY', $trade_id)
                ");

                $conn->commit();
                $success = "Buy order placed successfully";

                // Refresh balance after commit
                $balRes = $conn->query("
                    SELECT IFNULL(SUM(cr_amount),0) - IFNULL(SUM(dr_amount),0) AS balance
                    FROM ledger
                    WHERE user_id = $user_id
                ");
                $usdt_balance = (float)($balRes->fetch_assoc()['balance'] ?? 0);

            } catch (Exception $e) {
                $conn->rollback();
                $error = "Transaction failed: " . $e->getMessage();
            }
        }
    }
}
?>

<main class="main-content">

    <h1 class="mb-2">Buy <?= htmlspecialchars($base_coin) ?></h1>

    <div class="mb-3 text-muted">
        Market Price: <strong><?= number_format($market_price, 8) ?> USDT</strong><br>
        Available USDT: <strong><?= number_format($usdt_balance, 8) ?></strong>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success py-2"><?= $success ?></div>
    <?php endif; ?>

    <form method="post" style="max-width:420px">

    <!-- TRADE DATE -->
<div class="mb-3">
    <label class="form-label fw-semibold">Trade Date</label>
    <input type="date"
           name="trade_date"
           class="form-control"
           onfocus="this.showPicker()"
           required>
</div>
        <!-- RATE -->
        <div class="mb-3">
            <label class="form-label fw-semibold">Rate (USDT)</label>
            <input type="number"
                   step="0.00000001"
                   name="price"
                   value="<?= number_format($market_price, 8, '.', '') ?>"
                   class="form-control"
                   required>
        </div>

        <!-- QUANTITY + BUTTON -->
        <div class="input-group mb-2">
            <input type="number"
                   name="quantity"
                   step="0.00000001"
                   class="form-control"
                   placeholder="Quantity (<?= $base_coin ?>)"
                   required>

            <button type="submit" class="btn btn-danger px-4">
                Buy <?= $base_coin ?>
            </button>
        </div>

        <div class="text-muted small">
            Fee: <strong>0.1%</strong> (Binance standard)
        </div>

    </form>

</main>

<?php include 'footer.php'; ?>
