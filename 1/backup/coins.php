<?php
include 'header.php';
include 'sidebar.php';
include 'topbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$coins = [];
$res = $conn->query("SELECT symbol, name FROM coins ORDER BY symbol ASC");
while ($row = $res->fetch_assoc()) {
    $coins[] = $row;
}
?>

<main class="main-content">

<div class="card" style="padding:20px">

    <h1>Crypto Coins</h1>
    <p style="margin-bottom:16px">Live prices from Binance (USDT)</p>

    <input id="searchInput"
           onkeyup="searchTable()"
           placeholder="Search coin"
           style="
             padding:8px 10px;
             border:1px solid var(--border-subtle);
             border-radius:6px;
             margin-bottom:14px;
             width:240px;
             background:var(--bg-surface);
             color:var(--text-primary);
           ">

    <table id="coinTable" style="width:100%; border-collapse:collapse">
        <thead>
            <tr style="color:var(--text-secondary)">
                <th align="left">Coin</th>
                <th align="left">Name</th>
                <th align="right">Price (USDT)</th>
                <th align="right">24h Change</th>
            </tr>
        </thead>
        <tbody>

        <?php foreach ($coins as $coin): ?>
            <tr data-symbol="<?= $coin['symbol'] ?>USDT"
                style="border-top:1px solid var(--border-subtle)">

                <td style="padding:10px 0">
                    <div style="display:flex;align-items:center;gap:10px">
                        <img
                            src="assets/images/coins/<?= strtolower($coin['symbol']) ?>.png"
                            width="22"
                            height="22"
                            style="
                                display:block;
                                border-radius:50%;
                            "
                            onerror="this.src='assets/images/coins/default.png'">
                        <strong><?= $coin['symbol'] ?></strong>
                    </div>
                </td>

                <td><?= htmlspecialchars($coin['name']) ?></td>
                <td class="price" align="right">—</td>
                <td class="change" align="right">—</td>

            </tr>
        <?php endforeach; ?>

        </tbody>
    </table>

</div>
</main>

<?php include 'footer.php'; ?>
