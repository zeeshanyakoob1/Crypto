<?php
session_start();
include 'db.php';
include 'header.php';
include 'sidebar.php';
include 'topbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch all coins that have trades for this user
$sql = "SELECT DISTINCT symbol FROM trade_orders WHERE user_id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$positions = [];

while($row = $result->fetch_assoc()){
    $symbol = $row['symbol'];

    // Fetch all trades for this coin
    $sql2 = "SELECT * FROM trade_orders WHERE user_id=? AND symbol=? ORDER BY created_at ASC";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("is", $user_id, $symbol);
    $stmt2->execute();
    $trades = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt2->close();

    $open_trades = 0;
    $closed_trades = 0;
    $successful_trades = 0;
    $unsuccessful_trades = 0;
    $profit_loss = 0;

    foreach($trades as $trade){
        if($trade['side']=='BUY'){
            if($trade['status']=='OPEN'){
                $open_trades += 1;
            } elseif($trade['status']=='SETTLED'){
                $closed_trades += 1;
            }
        }
        if($trade['side']=='SELL' && $trade['status']=='SETTLED'){
            // Find the matching BUY trade to calculate profit
            $buy_trade = $conn->query("SELECT * FROM trade_orders WHERE user_id=$user_id AND symbol='$symbol' AND side='BUY' AND status='SETTLED' ORDER BY created_at ASC LIMIT 1")->fetch_assoc();
            if($buy_trade){
                $qty = min($trade['quantity'], $buy_trade['quantity']);
                $pl = ($trade['price'] - $buy_trade['price']) * $qty;
                $profit_loss += $pl;
                if($pl > 0){
                    $successful_trades +=1;
                } else {
                    $unsuccessful_trades +=1;
                }
            }
        }
    }

    $positions[] = [
        'symbol'=>$symbol,
        'open_trades'=>$open_trades,
        'closed_trades'=>$closed_trades,
        'successful_trades'=>$successful_trades,
        'unsuccessful_trades'=>$unsuccessful_trades,
        'profit_loss'=>$profit_loss
    ];
}
?>

<main class="main-content">
<div class="card" style="padding:20px; max-width:1000px; margin:auto;">
    <h2>Positions Summary</h2>
    <table class="table table-bordered table-striped mt-3">
        <thead>
            <tr>
                <th>Coin</th>
                <th>Open Trades</th>
                <th>Closed Trades</th>
                <th>Successful Trades</th>
                <th>Unsuccessful Trades</th>
                <th>Profit / Loss (USDT)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($positions as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['symbol']) ?></td>
                <td><?= $p['open_trades'] ?></td>
                <td><?= $p['closed_trades'] ?></td>
                <td><?= $p['successful_trades'] ?></td>
                <td><?= $p['unsuccessful_trades'] ?></td>
                <td><?= number_format($p['profit_loss'],8) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</main>

<?php include 'footer.php'; ?>