<header class="topbar">
    <!-- LEFT 30% -->
    <div class="topbar-left">
        <div class="welcome-block">
            <div class="welcome-text">Welcome back, Zeeshan</div>
            <div class="welcome-date">
                Today is <?php echo date("l, d F Y"); ?>
            </div>
        </div>
    </div>

    <!-- RIGHT 70% -->
    <div class="topbar-right icons-only">

        <!-- Notifications -->
        <svg class="bn-svg" title="Notifications" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <path stroke-width="1.6" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5"/>
            <path stroke-width="1.6" d="M9 17v1a3 3 0 0 0 6 0v-1"/>
        </svg>

        <!-- Refresh -->
<svg id="refreshRates" class="bn-svg" title="Refresh" viewBox="0 0 24 24" fill="none" stroke="currentColor">
    <path stroke-width="1.6" d="M21 12a9 9 0 1 1-3-6.7"/>
    <polyline stroke-width="1.6" points="21 3 21 9 15 9"/>
</svg>
        <!-- Settings -->
        <svg class="bn-svg" title="Settings" viewBox="0 0 24 24" fill="none" stroke="currentColor">
            <circle cx="12" cy="12" r="3" stroke-width="1.6"/>
            <path stroke-width="1.6" d="M19.4 15a1.6 1.6 0 0 0 .3 1.7l.1.1a2 2 0 0 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.7-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.2a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.7.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.7 1.6 1.6 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.2a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.7l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.7.3 1.6 1.6 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.2a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.7-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.7 1.6 1.6 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.2a1.6 1.6 0 0 0-1.5 1z"/>
        </svg>

        <!-- Backup / Database -->
<a href="backup.php" title="Backup">
    <svg class="bn-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <ellipse cx="12" cy="5" rx="8" ry="3" stroke-width="1.6"/>
        <path stroke-width="1.6" d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/>
        <path stroke-width="1.6" d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>
    </svg>
</a>

<!-- Dark / Light Mode Toggle -->
<svg
    class="bn-svg theme-toggle"
    title="Dark / Light Mode"
    viewBox="0 0 24 24"
    fill="currentColor"
    style="cursor: pointer;"
>
    <path d="M21 12.8A9 9 0 0 1 11.2 3a7 7 0 1 0 9.8 9.8z"/>
</svg>

        <!-- Logout -->
        <a href="logout.php" title="Logout">
            <svg class="bn-svg logout-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path stroke-width="1.6" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline stroke-width="1.6" points="16 17 21 12 16 7"/>
                <line stroke-width="1.6" x1="21" y1="12" x2="9" y2="12"/>
            </svg>
        </a>

        <!-- Profile -->
        <div class="profile-wrapper">
            <img src="https://i.pravatar.cc/40" alt="Profile">
        </div>

    </div>
</header>


