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
$message = "";

/* ================= CURRENT BALANCE ================= */
$bal = $conn->prepare("
    SELECT IFNULL(SUM(cr_amount) - SUM(dr_amount), 0) AS balance
    FROM ledger
    WHERE user_id = ?
");
$bal->bind_param("i", $user_id);
$bal->execute();
$balance = $bal->get_result()->fetch_assoc()['balance'];
$bal->close();

/* ================= HANDLE FORM ================= */
if (isset($_POST['submit'])) {

    $type   = $_POST['type']; // DEPOSIT / WITHDRAW
    $amount = (float)$_POST['amount'];
    $desc   = trim($_POST['description']);

    if ($amount <= 0) {
        $message = "Invalid amount";
    } elseif ($type === 'WITHDRAW' && $amount > $balance) {
        $message = "Insufficient balance";
    } else {

        $dr = 0;
        $cr = 0;

        if ($type === 'DEPOSIT') {
            $cr = $amount;
            $desc = $desc ?: 'Deposit';
        } else {
            $dr = $amount;
            $desc = $desc ?: 'Withdrawal';
        }

        $stmt = $conn->prepare("
            INSERT INTO ledger
            (user_id, description, dr_amount, cr_amount, reference_type)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isdds", $user_id, $desc, $dr, $cr, $type);
        $stmt->execute();
        $stmt->close();

        header("Location: wallet.php");
        exit;
    }
}
?>

<main class="main-content">

<!-- ================= LEDGER SUMMARY ================= -->
<div class="card" style="padding:20px">

    <h1 class="mb-1">Money Ledger</h1>
    <p class="mb-3">Manage your deposits and withdrawals</p>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <strong>Available Balance:</strong>
            <span class="text-primary fs-4">
                <?= number_format($balance, 2) ?>
            </span>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-danger"><?= $message ?></div>
    <?php endif; ?>

    <!-- ================= FORM ================= -->
    <form method="POST" class="row g-2">

        <div class="col-md-3">
            <select name="type" class="form-control" required>
                <option value="">Select Type</option>
                <option value="DEPOSIT">Deposit</option>
                <option value="WITHDRAW">Withdraw</option>
            </select>
        </div>

        <div class="col-md-3">
            <input type="number" step="0.01" min="0"
                   name="amount"
                   class="form-control"
                   placeholder="Amount"
                   required>
        </div>

        <div class="col-md-4">
            <input type="text"
                   name="description"
                   class="form-control"
                   placeholder="Description (optional)">
        </div>

        <div class="col-md-2 d-grid">
            <button name="submit" class="btn btn-primary">
                Submit
            </button>
        </div>

    </form>
</div>

<!-- ================= LEDGER TABLE ================= -->
<div class="card" style="padding:20px;margin-top:20px">

    <h1 class="mb-1">Wallet History</h1>
    <br>

    <div class="table-responsive">
        <table class="table table-bordered">
            <thead>
            <tr>
                <th>Date</th>
                <th>Description</th>
                <th class="text-end">Debit</th>
                <th class="text-end">Credit</th>
                <th class="text-end">Balance</th>
            </tr>
            </thead>
            <tbody>

            <?php
            $running = 0;

            $res = $conn->prepare("
                SELECT * FROM ledger
                WHERE user_id = ?
                ORDER BY id ASC
            ");
            $res->bind_param("i", $user_id);
            $res->execute();
            $q = $res->get_result();

            if ($q->num_rows == 0):
            ?>
                <tr>
                    <td colspan="5" class="text-center text-muted">
                        No ledger entries found
                    </td>
                </tr>
            <?php endif; ?>

            <?php while ($row = $q->fetch_assoc()):
                $running += $row['cr_amount'] - $row['dr_amount'];
            ?>
            <tr>
                <td><?= date('Y-m-d H:i', strtotime($row['entry_date'])) ?></td>

                <td><?= htmlspecialchars($row['description']) ?></td>

                <td class="text-end text-danger">
                    <?= $row['dr_amount'] > 0 ? number_format($row['dr_amount'], 2) : '-' ?>
                </td>

                <td class="text-end text-success">
                    <?= $row['cr_amount'] > 0 ? number_format($row['cr_amount'], 2) : '-' ?>
                </td>

                <td class="text-end fw-bold">
                    <?= number_format($running, 2) ?>
                </td>
            </tr>
            <?php endwhile; ?>

            </tbody>
        </table>
    </div>
</div>

</main>

<?php include 'footer.php'; ?>
