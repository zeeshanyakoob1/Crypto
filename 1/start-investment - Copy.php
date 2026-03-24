<?php
include 'header.php';
include 'sidebar.php';
include 'topbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>

<main class="main-content">
<div class="card" style="padding:20px">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-2">
        <div>
            <h1 class="mb-1">Start Investment</h1>
            <p class="mb-0">Start a new investment using an existing setup</p>
        </div>
    </div>

    <div class="mb-3"></div>

    <!-- Investment Form -->
    <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px">

        <select id="setup_id" style="padding:8px 10px;width:260px">
            <option>Loading setups...</option>
        </select>

        <select id="coin" style="padding:8px 10px;width:200px">
            <option>Loading coins...</option>
        </select>

        <input type="number"
               id="budget"
               placeholder="Investment Budget"
               style="padding:8px 10px;width:180px">

        <button class="btn btn-primary" onclick="startInvestment()">
            <i class="fa fa-play"></i> Start Investment
        </button>
    </div>

    <div id="msg" style="margin-top:10px;color:green"></div>

</div>
</main>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Load setups
    fetch('fetch_setups_dropdown.php')
        .then(res => res.text())
        .then(html => {
            document.getElementById('setup_id').innerHTML = html;
        });

    // Load coins
    fetch('fetch_coins_dropdown.php')
        .then(res => res.text())
        .then(html => {
            document.getElementById('coin').innerHTML = html;
        });
});

function startInvestment() {
    const setupId = document.getElementById('setup_id').value;
    const coin    = document.getElementById('coin').value;
    const budget  = document.getElementById('budget').value;

    if (!setupId || !coin || !budget) {
        alert('Please select setup, coin and enter budget');
        return;
    }

    fetch('investment_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `setup_id=${setupId}&coin=${coin}&budget=${budget}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.getElementById('msg').innerText = 'Investment started successfully';
            document.getElementById('budget').value = '';
        } else {
            alert(data.message || 'Failed to start investment');
        }
    });
}
</script>
