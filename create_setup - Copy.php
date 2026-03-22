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
<div class="card" style="padding:20px;max-width:900px">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="mb-1">Create Setup</h1>
            <p class="mb-0">Configure a new trading setup</p>
        </div>

        <a href="setups.php" class="btn btn-secondary">
            Back
        </a>
    </div>

    <!-- Form -->
    <form method="POST" action="save_setup.php">

        <!-- Common Fields -->
        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Setup Name</label>
                <input type="text" name="setup_name" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category" id="category" class="form-select" required>
                    <option value="">Select Category</option>
                    <option value="spot_dca">Spot DCA</option>
                    <option value="spot_grid">Spot Grid</option>
                    <option value="auto_invest">Auto Invest</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Description (optional)</label>
            <textarea name="description" class="form-control" rows="3"></textarea>
        </div>

<!-- Spot DCA -->
<div id="spot_dca_fields" style="display:none">
    <h5 class="mt-4">Spot DCA Settings</h5>

    <div class="row mb-3">
        <div class="col-md-3">
            <label class="form-label">Buy %</label>
            <input type="number" step="0.01" name="buy_percentage" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">Sell %</label>
            <input type="number" step="0.01" name="sell_percentage" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">Total Runs</label>
            <input type="number" name="total_runs" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">Amount per Run</label>
            <input type="number" step="0.01" name="amount_per_run" class="form-control">
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3">
            <label class="form-label">Trailing TP</label>
            <input type="number" step="0.01" name="trailing_tp" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">Price Deviation</label>
            <input type="number" step="0.01" name="price_deviation" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">Quantity Deviation</label>
            <input type="number" step="0.01" name="quantity_deviation" class="form-control">
        </div>

        <div class="col-md-3">
            <label class="form-label">Countdown (seconds)</label>
            <input type="number" name="countdown" class="form-control">
        </div>
    </div>
</div>


        <!-- Spot Grid -->
        <div id="spot_grid_fields" style="display:none">
            <h5 class="mt-4">Spot Grid Settings</h5>

            <div class="row mb-3">
                <div class="col-md-3">
                    <label class="form-label">Lower Price</label>
                    <input type="number" step="0.00000001" name="lower_price" class="form-control">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Upper Price</label>
                    <input type="number" step="0.00000001" name="upper_price" class="form-control">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Grid Count</label>
                    <input type="number" name="grid_count" class="form-control">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Total Investment</label>
                    <input type="number" step="0.01" name="total_investment" class="form-control">
                </div>
            </div>
        </div>

        <!-- Auto Invest -->
        <div id="auto_invest_fields" style="display:none">
            <h5 class="mt-4">Auto Invest Settings</h5>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label class="form-label">Investment Frequency</label>
                    <select name="investment_frequency" class="form-select">
                        <option value="">Select</option>
                        <option value="daily">Daily</option>
                        <option value="weekly">Weekly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Investment Amount</label>
                    <input type="number" step="0.01" name="investment_amount" class="form-control">
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="mt-4">
            <button type="submit" class="btn btn-success">
                Save Setup
            </button>

            <a href="setups.php" class="btn btn-secondary ms-2">
                Cancel
            </a>
        </div>

    </form>

</div>
</main>

<!-- Toggle Category Fields -->
<script>
document.getElementById('category').addEventListener('change', function () {

    document.getElementById('spot_dca_fields').style.display = 'none';
    document.getElementById('spot_grid_fields').style.display = 'none';
    document.getElementById('auto_invest_fields').style.display = 'none';

    if (this.value === 'spot_dca') {
        document.getElementById('spot_dca_fields').style.display = 'block';
    }

    if (this.value === 'spot_grid') {
        document.getElementById('spot_grid_fields').style.display = 'block';
    }

    if (this.value === 'auto_invest') {
        document.getElementById('auto_invest_fields').style.display = 'block';
    }
});
</script>

<?php include 'footer.php'; ?>
