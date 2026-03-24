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
?>

<main class="main-content">

<!-- START INVESTMENT -->
<div class="card" style="padding:20px">

    <h1 class="mb-1">Start Investment</h1>
    <p class="mb-3">Start a new investment using an existing setup</p>

    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px">

        <select id="setup_id" style="padding:8px 10px;width:260px"></select>

        <select id="coin" style="padding:8px 10px;width:200px"></select>

        <input type="number" id="budget" placeholder="Investment Budget"
               style="padding:8px 10px;width:180px">

        <button class="btn btn-primary" onclick="startInvestment()">
            Start Investment
        </button>
    </div>

    <div id="msg" style="margin-top:10px;color:green"></div>
</div>

<!-- OPEN INVESTMENTS -->
<div class="card" style="padding:20px;margin-top:20px">

    <h1 class="mb-1">Open Investment</h1>
    <br>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
            <tr>
                <th>#</th>
                <th>Setup</th>
                <th>Coin</th>
                <th>Budget</th>
                <th>Start Date</th>
                <th>Duration</th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody id="runningInvestments"></tbody>
        </table>
    </div>
</div>

</main>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {

    fetch('fetch_setups_dropdown.php')
        .then(res => res.text())
        .then(data => setup_id.innerHTML = data);

    fetch('fetch_coins_dropdown.php')
        .then(res => res.text())
        .then(data => coin.innerHTML = data);

    loadRunningInvestments();
});

/* START INVESTMENT */
function startInvestment() {

    let setup  = setup_id.value;
    let c      = coin.value;
    let budget = document.getElementById('budget').value;

    if (!setup || !c || !budget) {
        alert('Fill all fields');
        return;
    }

    fetch('investment_action.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `setup_id=${setup}&coin=${c}&budget=${budget}`
    })
    .then(res => res.json())
    .then(r => {
        if (r.success) {
            msg.innerText = 'Investment Started';
            document.getElementById('budget').value = '';
            loadRunningInvestments();
        } else {
            alert(r.message);
        }
    });
}

/* LOAD OPEN INVESTMENTS */
function loadRunningInvestments() {
    fetch('fetch_running_investments.php')
        .then(res => res.text())
        .then(data => runningInvestments.innerHTML = data);
}

/* CLOSE INVESTMENT BUTTON ACTION */
function closeInvestment(id) {

    if (!confirm('Are you sure you want to close this investment?')) return;

    fetch('close_investment.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `investment_id=${id}`
    })
    .then(res => res.json())
    .then(r => {
        if (r.success) {
            loadRunningInvestments();
        } else {
            alert(r.message);
        }
    });
}
</script>

<script>
function closeInvestment(investmentId) {

    let finalValue = prompt("Enter final realization value:");

    if (finalValue === null) return;

    finalValue = parseFloat(finalValue);

    if (isNaN(finalValue) || finalValue <= 0) {
        alert("Please enter a valid final value");
        return;
    }

    fetch('close_investment.php', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: `investment_id=${investmentId}&final_value=${finalValue}`
    })
    .then(res => res.json())
    .then(r => {
        if (r.success) {
            loadRunningInvestments();
        } else {
            alert(r.message);
        }
    });
}
</script>
