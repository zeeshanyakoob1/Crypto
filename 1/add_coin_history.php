<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include 'header.php';
include 'sidebar.php';
include 'topbar.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

/* FETCH COINS */
$coins = [];
$res = $conn->query("SELECT symbol, name FROM coins ORDER BY id ASC");
while ($row = $res->fetch_assoc()) {
    $coins[] = $row;
}

/* DEFAULT DATE = YESTERDAY */
$selectedDate = $_POST['selected_date'] ?? date('Y-m-d', strtotime('-1 day'));

/* SAVE DATA */
if (isset($_POST['save_data'])) {

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
        echo "<script>alert('Invalid date');</script>";
    } elseif ($selectedDate >= date('Y-m-d')) {
        echo "<script>alert('Only historical dates allowed');</script>";
    } else {

        $coinData = json_decode($_POST['coin_data'] ?? '[]', true);

        if (!$coinData) {
            echo "<script>alert('No data to save');</script>";
        } else {

            $stmt = $conn->prepare("
                INSERT INTO coin_history
                (coin_symbol, coin_name, trade_date, open_price, high_price, low_price, close_price, change_percent)
                VALUES (?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE
                    coin_name=VALUES(coin_name),
                    open_price=VALUES(open_price),
                    high_price=VALUES(high_price),
                    low_price=VALUES(low_price),
                    close_price=VALUES(close_price),
                    change_percent=VALUES(change_percent)
            ");

            foreach ($coinData as $c) {
                $stmt->bind_param(
                    "sssddddd",
                    $c['symbol'],
                    $c['name'],
                    $selectedDate,
                    $c['open'],
                    $c['high'],
                    $c['low'],
                    $c['close'],
                    $c['change']
                );
                $stmt->execute();
            }

            $stmt->close();
            echo "<script>alert('Historical data saved successfully');</script>";
        }
    }
}
?>

<main class="main-content">

<div class="card" style="padding:20px">

    <h1 class="mb-2">Add Historical Coin Data</h1>
    <p class="mb-3">Select a past date and load OHLC data from Binance</p>

    <!-- FORM -->
    <form method="POST" id="coinForm" class="d-flex gap-2 align-items-center mb-3">
        <input
            type="date"
            name="selected_date"
            value="<?= $selectedDate ?>"
            max="<?= date('Y-m-d', strtotime('-1 day')) ?>"
            class="form-control"
            style="width:180px"
            required
        >

        <button type="button" id="loadBtn" class="btn btn-primary">
            View
        </button>

        <button type="submit" name="save_data" id="saveBtn"
                class="btn btn-success" disabled>
            Save Data
        </button>

        <input type="hidden" name="coin_data" id="coin_data">
    </form>

    <!-- TABLE -->
    <div style="overflow-x:auto">
        <table class="table table-bordered align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Coin</th>
                    <th>Name</th>
                    <th class="text-end">Open</th>
                    <th class="text-end">High</th>
                    <th class="text-end">Low</th>
                    <th class="text-end">Close</th>
                    <th class="text-end">Change %</th>
                </tr>
            </thead>
            <tbody>

            <?php foreach ($coins as $coin): ?>
                <tr data-symbol="<?= $coin['symbol'] ?>USDT"
                    data-name="<?= htmlspecialchars($coin['name']) ?>">

                    <td>
                        <a href="coin_detail.php?symbol=<?= $coin['symbol'] ?>USDT"
                           class="page-link">
                           <?= $coin['symbol'] ?>
                        </a>
                    </td>

                    <td><?= htmlspecialchars($coin['name']) ?></td>
                    <td class="text-end open">—</td>
                    <td class="text-end high">—</td>
                    <td class="text-end low">—</td>
                    <td class="text-end close">—</td>
                    <td class="text-end change">—</td>
                </tr>
            <?php endforeach; ?>

            </tbody>
        </table>
    </div>

</div>
</main>

<script>
const saveBtn = document.getElementById("saveBtn");
let coinDataArray = [];

const delay = ms => new Promise(r => setTimeout(r, ms));

function formatPrice(p) {
    p = parseFloat(p);
    if (p >= 1) return p.toLocaleString(undefined,{minimumFractionDigits:2});
    if (p >= 0.01) return p.toLocaleString(undefined,{minimumFractionDigits:4});
    return p.toLocaleString(undefined,{minimumFractionDigits:8});
}

document.getElementById("loadBtn").addEventListener("click", async () => {

    const dateInput = document.querySelector("input[name='selected_date']").value;
    if (!dateInput || dateInput >= new Date().toISOString().split('T')[0]) {
        alert("Only historical dates allowed");
        return;
    }

    coinDataArray = [];
    saveBtn.disabled = true;

    const rows = document.querySelectorAll("tr[data-symbol]");

    for (const row of rows) {
        const symbol = row.dataset.symbol;
        const name   = row.dataset.name;

        row.querySelectorAll(".open,.high,.low,.close,.change")
           .forEach(td => td.textContent = "—");

        try {
            const startTime = new Date(dateInput + "T00:00:00Z").getTime();
            const res = await fetch(
                `https://api.binance.com/api/v3/klines?symbol=${symbol}&interval=1d&startTime=${startTime}&limit=1`
            );
            const data = await res.json();

            if (!Array.isArray(data) || !data.length) {
                await delay(120);
                continue;
            }

            const k = data[0];
            const open  = parseFloat(k[1]);
            const high  = parseFloat(k[2]);
            const low   = parseFloat(k[3]);
            const close = parseFloat(k[4]);
            const change = ((close - open) / open) * 100;

            row.querySelector(".open").textContent  = formatPrice(open);
            row.querySelector(".high").textContent  = formatPrice(high);
            row.querySelector(".low").textContent   = formatPrice(low);
            row.querySelector(".close").textContent = formatPrice(close);

            const c = row.querySelector(".change");
            c.textContent = (change >= 0 ? "▲ " : "▼ ") + Math.abs(change).toFixed(2) + "%";
            c.style.color = change >= 0 ? "green" : "red";

            coinDataArray.push({ symbol, name, open, high, low, close, change });
            await delay(120);

        } catch (e) {
            console.error(symbol, e);
        }
    }

    if (coinDataArray.length) saveBtn.disabled = false;
});

document.getElementById("coinForm").addEventListener("submit", e => {
    if (!coinDataArray.length) {
        e.preventDefault();
        alert("Load data before saving");
        return;
    }
    document.getElementById("coin_data").value = JSON.stringify(coinDataArray);
});
</script>

<?php include 'footer.php'; ?>
