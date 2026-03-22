<?php
session_start();
include 'header.php';
include 'sidebar.php';
include 'topbar.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>

<main class="main-content">
<div class="card p-4">

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="mb-1">Trading Setups</h1>
        <p class="mb-0 text-muted">Manage your automated trading setups</p>
    </div>

    <a href="create_setup.php" class="btn btn-primary">
        <i class="fa fa-plus"></i> Setup
    </a>
</div>

<!-- Filters -->
<div class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="text" id="search" class="form-control" placeholder="Search setup name">
    </div>

    <div class="col-md-2">
        <select id="category" class="form-select">
            <option value="">All Categories</option>
            <option value="spot_dca">Spot DCA</option>
            <option value="spot_grid">Spot Grid</option>
            <option value="auto_invest">Auto Invest</option>
        </select>
    </div>

    <div class="col-md-2">
        <input type="number" id="roi_min" class="form-control" placeholder="ROI Min %">
    </div>

    <div class="col-md-2">
        <input type="number" id="roi_max" class="form-control" placeholder="ROI Max %">
    </div>
</div>

<!-- Table -->
<div class="table-responsive">
<table class="table table-hover align-middle">
    <thead class="table-light">
        <tr>
            <th>Setup Name</th>
            <th>Category</th>
            <th class="text-end">Total Runs</th>
            <th class="text-end">Running</th>
            <th class="text-end">Completed</th>
            <th class="text-end">ROI (%)</th>
            <th class="text-end">Actions</th>
        </tr>
    </thead>
    <tbody id="setupTable">
        <tr><td colspan="7" class="text-center">Loading...</td></tr>
    </tbody>
</table>
</div>

</div>
</main>

<script>
function fetchSetups() {
    const params = new URLSearchParams({
        search: search.value,
        category: category.value,
        roi_min: roi_min.value,
        roi_max: roi_max.value
    });

    fetch('fetch_setups.php?' + params.toString())
        .then(res => res.text())
        .then(html => setupTable.innerHTML = html);
}

['search','category','roi_min','roi_max'].forEach(id => {
    document.getElementById(id).addEventListener('input', fetchSetups);
});

fetchSetups();
</script>

<script>
function enableEdit(id) {
    document.getElementById('name-text-' + id).classList.add('d-none');
    const input = document.getElementById('name-input-' + id);
    input.classList.remove('d-none');
    input.focus();
    input.select();
}

function saveEdit(id) {
    const input = document.getElementById('name-input-' + id);
    const name = input.value.trim();

    if (!name) return alert('Name required');

    fetch('setup_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `action=rename&id=${id}&name=${encodeURIComponent(name)}`
    })
    .then(r => r.json())
    .then(d => d.success ? fetchSetups() : alert('Update failed'));
}

document.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.id.startsWith('name-input-')) {
        saveEdit(e.target.id.replace('name-input-', ''));
    }
});

document.addEventListener('focusout', e => {
    if (e.target.id.startsWith('name-input-')) {
        saveEdit(e.target.id.replace('name-input-', ''));
    }
});

function deleteSetup(id) {
    if (!confirm('Delete this setup?')) return;

    fetch('setup_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=delete&id=' + id
    })
    .then(r => r.json())
    .then(d => d.success ? fetchSetups() : alert('Delete failed'));
}

function cloneSetup(id) {
    fetch('setup_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=clone&id=' + id
    })
    .then(r => r.json())
    .then(d => d.success ? fetchSetups() : alert('Clone failed'));
}
</script>

<div id="setupDetailsPopup"
     style="display:none; position:fixed; right:20px; top:80px; width:340px;
            background:#fff; border-radius:8px;
            box-shadow:0 8px 24px rgba(0,0,0,0.15); z-index:9999;">

    <div style="padding:10px 12px; border-bottom:1px solid #eee;
                display:flex; justify-content:space-between;">
        <strong>Setup Details</strong>
        <span id="closeSetupTooltip" style="cursor:pointer;font-size:18px;">×</span>
    </div>

    <div id="setupDetailsBody" style="padding:12px;"></div>
</div>

<script>
document.addEventListener('click', function (e) {

    const btn = e.target.closest('.setup-details-btn');
    if (!btn) return;

    const setupId = btn.dataset.setupId;
    const category = btn.dataset.category;

    fetch('ajax_setup_details.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `setup_id=${setupId}&category=${category}`
    })
    .then(res => res.json())
    .then(data => {

        let html = '';
        for (const key in data) {
            html += `
                <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                    <span style="color:#666;">${key.replaceAll('_',' ')}</span>
                    <span>${data[key]}</span>
                </div>
            `;
        }

        document.getElementById('setupDetailsBody').innerHTML = html;
        document.getElementById('setupDetailsPopup').style.display = 'block';
    });
});

document.addEventListener('click', function(e){
    if (e.target.id === 'closeSetupTooltip') {
        document.getElementById('setupDetailsPopup').style.display = 'none';
    }
});
</script>

<?php include 'footer.php'; ?>
