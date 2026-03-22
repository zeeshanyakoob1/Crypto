<nav class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <button class="toggle-btn" id="toggleBtn">
            <i class="fas fa-bars"></i>
        </button>
    </div>

<a href="coins.php" class="nav-item">

<svg
class="nav-svg"  
  xmlns="http://www.w3.org/2000/svg"
  width="32"
  height="32"
  viewBox="0 0 24 24"
  fill="none"
  stroke="#000000"
  stroke-width="1"
  stroke-linecap="round"
  stroke-linejoin="round"
>
  <path d="M12.95 22c-4.503 0 -8.445 -3.04 -9.61 -7.413c-1.165 -4.373 .737 -8.988 4.638 -11.25a9.906 9.906 0 0 1 12.008 1.598l-3.335 3.367a5.185 5.185 0 0 0 -7.354 .013a5.252 5.252 0 0 0 0 7.393a5.185 5.185 0 0 0 7.354 .013l3.349 3.367a9.887 9.887 0 0 1 -7.05 2.912z" />
</svg>

    <span class="nav-text">Coins</span>
</a>

    <a href="ledger.php" class="nav-item">
        <i class="fas fa-wallet"></i>
        <span class="nav-text">Wallet</span>
    </a>

    <a href="coins.php" class="nav-item">
        <i class="fas fa-coins"></i>
        <span class="nav-text">Coins</span>
    </a>

    <a href="portfolio.php" class="nav-item">
        <i class="fas fa-briefcase"></i>
        <span class="nav-text">Portfolio</span>
    </a>

    <a href="position.php" class="nav-item">
        <i class="fas fa-layer-group"></i>
        <span class="nav-text">Position</span>
    </a>

    <a href="suggestion.php" class="nav-item">
        <i class="fas fa-lightbulb"></i>
        <span class="nav-text">Suggestions</span>
    </a>
</nav>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggleBtn = document.getElementById("toggleBtn");
    const sidebar = document.getElementById("sidebar");

    if (!toggleBtn || !sidebar) return;

    toggleBtn.addEventListener("click", function () {
        sidebar.classList.toggle("expanded");
        document.body.classList.toggle("sidebar-expanded");
    });
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const toggleThemeBtn = document.querySelector(".theme-toggle");

    // Load saved theme
    if (localStorage.getItem("theme") === "dark") {
        document.body.classList.add("dark-mode");
    }

    toggleThemeBtn.addEventListener("click", function () {
        document.body.classList.toggle("dark-mode");

        if (document.body.classList.contains("dark-mode")) {
            localStorage.setItem("theme", "dark");
        } else {
            localStorage.setItem("theme", "light");
        }
    });
});
</script>