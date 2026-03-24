<script src="assets/js/sidebar.js"></script>

<!-- Refresh Modal -->
<div id="refreshModal"
     style="
        display:none;
        position:fixed;
        inset:0;
        background:rgba(0,0,0,.55);
        z-index:9999;
     ">
    <div style="
        background:var(--bg-elevated);
        color:var(--text-primary);
        width:320px;
        margin:20% auto;
        padding:20px;
        text-align:center;
        border-radius:10px;
        border:1px solid var(--border-subtle);
        font-size:13px;
    ">
        Fetching live rates from Binance…
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const refreshBtn   = document.getElementById('refreshRates');
    const refreshModal = document.getElementById('refreshModal');

    /* ✅ If refresh button does not exist, EXIT safely */
    if (!refreshBtn || !refreshModal) return;

    let isRefreshing = false;

    refreshBtn.addEventListener('click', async () => {

        /* ✅ Prevent double clicks */
        if (isRefreshing) return;
        isRefreshing = true;

        refreshModal.style.display = 'block';

        try {
            const res = await fetch('refresh_rates.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) {
                throw new Error('Network error');
            }

            const text = await res.text();

            let data;
            try {
                data = JSON.parse(text);
            } catch {
                console.error('Invalid JSON:', text);
                throw new Error('Invalid server response');
            }

            if (data.status === 'success') {
                location.reload();
            } else {
                alert(data.message || 'Rate update failed');
            }

        } catch (err) {
            console.error('Refresh failed:', err);
            alert('Unable to refresh rates right now.');
        } finally {
            refreshModal.style.display = 'none';
            isRefreshing = false;
        }
    });

});
</script>

</body>
</html>
