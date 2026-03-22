<?php
session_start();
require 'header.php';
require 'sidebar.php';
require 'topbar.php';
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$symbol = $_GET['symbol'] ?? '';
if (!$symbol) die("Invalid symbol");

/* LAST 30 DAYS */
$fromDate = date('Y-m-d', strtotime("-30 days"));

$stmt = $conn->prepare("
    SELECT coin_name, trade_date, open_price, high_price, low_price, close_price, change_percent
    FROM coin_history
    WHERE coin_symbol = ?
      AND trade_date >= ?
      AND trade_date < CURDATE()
    ORDER BY trade_date ASC
");
$stmt->bind_param("ss", $symbol, $fromDate);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
$coinName = '';
while ($row = $result->fetch_assoc()) {
    $history[] = $row;
    if (!$coinName) $coinName = $row['coin_name'];
}
$stmt->close();

/* FALLBACK NAME */
if (!$coinName) {
    $stmt = $conn->prepare("SELECT name FROM coins WHERE symbol = ?");
    $stmt->bind_param("s", $symbol);
    $stmt->execute();
    $coin = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $coinName = $coin['name'] ?? $symbol;
}

/* PRICE FORMAT */
function formatPrice($p) {
    $p = floatval($p);
    if ($p >= 1) return number_format($p, 2);
    if ($p >= 0.01) return number_format($p, 4);
    return number_format($p, 8);
}

/* DATA FOR CHART */
$prices = $changes = [];
foreach ($history as $h) {
    $prices[]  = $h['close_price'];
    $changes[] = $h['change_percent'];
}

$latestClose  = end($prices) ?: 0;
$highestClose = $prices ? max($prices) : 0; // Resistance
$lowestClose  = $prices ? min($prices) : 0; // Support
$avgChange    = $changes ? array_sum($changes) / count($changes) : 0;
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@1.4.0"></script>

<main class="main-content">
<div class="card" style="padding:20px">

<!-- HEADER -->
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
    <div>
        <h1 class="mb-1"><?= htmlspecialchars($symbol) ?></h1>
        <div style="color:var(--text-secondary)">
            <?= htmlspecialchars($coinName) ?> · Last 30 Days
        </div>
    </div>

    <div style="display:flex;gap:18px">
        <a href="export_coin_history.php?symbol=<?= urlencode($symbol) ?>" class="theme-link">
            Download Excel
        </a>
        <a href="add_coin_history.php" class="theme-link">
            Add Data
        </a>
    </div>
</div>

<?php if ($history): ?>

<!-- CHART -->
<div style="margin-bottom:24px">
    <canvas id="priceChart" height="100"></canvas>
</div>

<script>
new Chart(document.getElementById('priceChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_fill(0, count($prices), '')) ?>,
        datasets: [{
            data: <?= json_encode($prices) ?>,
            borderWidth: 2,
            tension: 0.3
        }]
    },
    options: {
        plugins: {
            legend: { display: false },
            annotation: {
                annotations: {
                    resistance: {
                        type: 'line',
                        yMin: <?= $highestClose ?>,
                        yMax: <?= $highestClose ?>,
                        borderColor: '#dc2626',
                        borderWidth: 1,
                        label: {
                            content: 'Resistance',
                            enabled: true,
                            position: 'end'
                        }
                    },
                    support: {
                        type: 'line',
                        yMin: <?= $lowestClose ?>,
                        yMax: <?= $lowestClose ?>,
                        borderColor: '#16a34a',
                        borderWidth: 1,
                        label: {
                            content: 'Support',
                            enabled: true,
                            position: 'end'
                        }
                    }
                }
            }
        },
        scales: {
            x: { display: false },
            y: { grid: { color: 'rgba(0,0,0,0.05)' } }
        }
    }
});
</script>

<!-- SUMMARY -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px">
    <div class="card">
        <div style="color:var(--text-secondary)">Latest Close</div>
        <div style="font-size:20px">$<?= formatPrice($latestClose) ?></div>
    </div>

    <div class="card">
        <div style="color:var(--text-secondary)">30-Day High (Resistance)</div>
        <div style="font-size:20px;color:#dc2626">$<?= formatPrice($highestClose) ?></div>
    </div>

    <div class="card">
        <div style="color:var(--text-secondary)">30-Day Low (Support)</div>
        <div style="font-size:20px;color:#16a34a">$<?= formatPrice($lowestClose) ?></div>
    </div>

    <div class="card">
        <div style="color:var(--text-secondary)">Avg Daily Change</div>
        <div style="font-size:20px;color:<?= $avgChange >= 0 ? '#16a34a' : '#dc2626' ?>">
            <?= number_format(abs($avgChange), 2) ?>%
        </div>
    </div>
</div>

<!-- TABLE -->
<div style="overflow-x:auto">
<table style="width:100%;border-collapse:collapse">
<thead>
<tr style="background:var(--bg-surface)">
    <th>Date</th>
    <th style="text-align:right">Open</th>
    <th style="text-align:right">High</th>
    <th style="text-align:right">Low</th>
    <th style="text-align:right">Close</th>
    <th style="text-align:right">O → H %</th>
    <th style="text-align:right">O → L %</th>
    <th style="text-align:right">Change %</th>
</tr>
</thead>

<tbody>
<?php foreach (array_reverse($history) as $h): ?>
<tr>
    <td><?= date('M d, Y', strtotime($h['trade_date'])) ?></td>
    <td style="text-align:right"><?= formatPrice($h['open_price']) ?></td>
    <td style="text-align:right"><?= formatPrice($h['high_price']) ?></td>
    <td style="text-align:right"><?= formatPrice($h['low_price']) ?></td>
    <td style="text-align:right"><?= formatPrice($h['close_price']) ?></td>
    <td style="text-align:right;color:#16a34a">
        <?= number_format((($h['high_price'] - $h['open_price']) / $h['open_price']) * 100, 2) ?>%
    </td>
    <td style="text-align:right;color:#dc2626">
        <?= number_format((($h['open_price'] - $h['low_price']) / $h['open_price']) * 100, 2) ?>%
    </td>
    <td style="text-align:right;color:<?= $h['change_percent'] >= 0 ? '#16a34a' : '#dc2626' ?>">
        <?= number_format($h['change_percent'], 2) ?>%
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<?php else: ?>
<div style="text-align:center;padding:40px;color:var(--text-secondary)">
    No historical data available.
</div>
<?php endif; ?>

</div>
</main>

<style>
.theme-link {
    color: var(--text-primary);
    text-decoration: none;
    font-weight: 500;
}
.theme-link:hover {
    text-decoration: underline;
}
</style>

<?php require 'footer.php'; ?>
