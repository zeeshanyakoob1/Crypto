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

/* ================= SETUP-WISE PERFORMANCE ================= */
$setupStmt = $conn->prepare("
    SELECT 
        ts.setup_name,
        ts.category,
        COUNT(ir.id) AS total_runs,
        SUM(ir.budget) AS total_invested,
        SUM(ir.final_value) AS total_realized,
        SUM(ir.profit) AS net_profit
    FROM investment_runs ir
    JOIN trade_setups ts ON ts.id = ir.setup_id
    WHERE ir.user_id = ?
      AND ir.status = 'closed'
    GROUP BY ts.id
    ORDER BY net_profit DESC
");
$setupStmt->bind_param("i", $user_id);
$setupStmt->execute();
$setupResult = $setupStmt->get_result();

/* ================= COIN-WISE PERFORMANCE ================= */
$coinStmt = $conn->prepare("
    SELECT 
        ir.coin,
        COUNT(ir.id) AS total_runs,
        SUM(ir.budget) AS total_invested,
        SUM(ir.final_value) AS total_realized,
        SUM(ir.profit) AS net_profit
    FROM investment_runs ir
    WHERE ir.user_id = ?
      AND ir.status = 'closed'
    GROUP BY ir.coin
    ORDER BY net_profit DESC
");
$coinStmt->bind_param("i", $user_id);
$coinStmt->execute();
$coinResult = $coinStmt->get_result();
?>

<main class="main-content">

<!-- SETUP PERFORMANCE -->
<div class="card" style="padding:20px">
    <h2>Setup-wise Performance</h2>

    <table class="table table-bordered align-middle">
        <thead>
        <tr>
            <th>Setup</th>
            <th>Category</th>
            <th>Runs</th>
            <th>Invested</th>
            <th>Realized</th>
            <th>P / L</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($r = $setupResult->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($r['setup_name']) ?></td>
                <td><?= strtoupper($r['category']) ?></td>
                <td><?= $r['total_runs'] ?></td>
                <td><?= number_format($r['total_invested'], 2) ?></td>
                <td><?= number_format($r['total_realized'], 2) ?></td>
                <td style="color:<?= $r['net_profit'] >= 0 ? 'green' : 'red' ?>">
                    <?= number_format($r['net_profit'], 2) ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- COIN PERFORMANCE -->
<div class="card" style="padding:20px; margin-top:20px">
    <h2>Coin-wise Performance</h2>

    <table class="table table-bordered align-middle">
        <thead>
        <tr>
            <th>Coin</th>
            <th>Runs</th>
            <th>Invested</th>
            <th>Realized</th>
            <th>P / L</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($r = $coinResult->fetch_assoc()): ?>
            <tr>
                <td><?= strtoupper($r['coin']) ?></td>
                <td><?= $r['total_runs'] ?></td>
                <td><?= number_format($r['total_invested'], 2) ?></td>
                <td><?= number_format($r['total_realized'], 2) ?></td>
                <td style="color:<?= $r['net_profit'] >= 0 ? 'green' : 'red' ?>">
                    <?= number_format($r['net_profit'], 2) ?>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

</main>

<?php include 'footer.php'; ?>
