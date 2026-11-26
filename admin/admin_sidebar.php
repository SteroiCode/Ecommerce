<?php
$curPage   = basename($_SERVER['PHP_SELF']);
$adminRole = $_SESSION['admin_role'] ?? 'staff';
$isAdmin   = ($adminRole === 'admin');

function navActive(string $page): string {
    global $curPage;
    return $curPage === $page ? 'active' : '';
}
?>
<!-- Apply dark mode instantly before paint to avoid flash -->
<script>if(localStorage.getItem('sf_admin_dark')==='1')document.documentElement.classList.add('dark');</script>
<aside class="admin-sidebar" id="adminSidebar">

  <!-- Logo -->
  <div class="sidebar-logo">
    <div class="sidebar-logo-inner">
      <div class="sidebar-logo-mark">
        <!-- Fork & knife icon -->
        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
          <path d="M11 2v7c0 1.66-1.34 3-3 3H7v10H5V12H4c-1.66 0-3-1.34-3-3V2h2v6h1V2h2v6h1V2h2zm9 0c-2.76 0-5 2.24-5 5v6h3v9h2V2z"/>
        </svg>
      </div>
      <div class="sidebar-logo-text">
        <div class="name">Steroi Foodie</div>
        <div class="sub">Admin Panel</div>
      </div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">
    <div class="nav-label">Main</div>

    <a href="dashboard.php" class="<?php echo navActive('dashboard.php'); ?>">
      <!-- Grid icon -->
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 3h8v8H3V3zm0 10h8v8H3v-8zm10-10h8v8h-8V3zm0 10h8v8h-8v-8z"/></svg>
      Dashboard
    </a>

    <div class="nav-label">Management</div>

    <a href="manage_orders.php" class="<?php echo navActive('manage_orders.php'); ?>">
      <!-- Box icon -->
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20 7H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V9c0-1.1-.9-2-2-2zm0 12H4V9h16v10zM12 2L6 7h12l-6-5z"/></svg>
      Orders
    </a>

    <a href="manage_food.php" class="<?php echo navActive('manage_food.php'); ?>">
      <!-- Restaurant icon -->
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.06 22.99h1.66c.84 0 1.53-.64 1.63-1.46L23 5.05h-5V1h-1.97v4.05h-4.97l.3 2.34c1.71.47 3.31 1.32 4.27 2.26 1.44 1.42 2.43 2.89 2.43 5.29v8.05zM1 21.99V21h15.03v.99c0 .55-.45 1-1.01 1H2.01c-.56 0-1.01-.45-1.01-1zm15.03-7c0-8-15.03-8-15.03 0h15.03zM1.02 17h15v2h-15z"/></svg>
      Food Items
    </a>

    <a href="manage_categories.php" class="<?php echo navActive('manage_categories.php'); ?>">
      <!-- Tag icon -->
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41s-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z"/></svg>
      Categories
    </a>

    <a href="manage_menu.php" class="<?php echo navActive('manage_menu.php'); ?>">
      <!-- Menu list icon -->
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
      Menu
    </a>

    <a href="manage_users.php" class="<?php echo navActive('manage_users.php'); ?>">
      <!-- People icon -->
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      Users
    </a>

    <div class="sidebar-divider"></div>
    <div class="nav-label">Insights</div>

    <a href="manage_stock.php" class="<?php echo navActive('manage_stock.php'); ?>">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M20 2H4v2l4.41 4.41A2 2 0 0 1 9 9.83V20a1 1 0 0 0 1.45.89l4-2A1 1 0 0 0 15 18v-8.17a2 2 0 0 1 .59-1.42L20 4V2z"/></svg>
      Stock
    </a>

    <a href="reports.php" class="<?php echo navActive('reports.php'); ?>">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 14H7v-2h5v2zm5-4H7v-2h10v2zm0-4H7V7h10v2z"/></svg>
      Reports
    </a>

    <?php if ($isAdmin): ?>
    <div class="sidebar-divider"></div>
    <div class="nav-label">Admin Only</div>

    <a href="manage_staff.php" class="<?php echo navActive('manage_staff.php'); ?>">
      <!-- Shield icon -->
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>
      Staff & Roles
    </a>
    <?php endif; ?>

  </nav>

  <!-- Role badge -->
  <div class="sidebar-role">
    <a href="profile.php" style="display:flex;align-items:center;gap:10px;text-decoration:none;padding:10px 12px;border-radius:8px;transition:background 0.15s;" onmouseover="this.style.background='rgba(255,255,255,0.06)'" onmouseout="this.style.background='transparent'">
      <div style="width:32px;height:32px;border-radius:50%;background:#f97316;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;">
        <?php echo strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)); ?>
      </div>
      <div>
        <div style="font-size:13px;font-weight:600;color:#fff;line-height:1.2;"><?php echo htmlspecialchars($_SESSION['admin_username'] ?? ''); ?></div>
        <div style="font-size:10px;color:rgba(255,255,255,0.35);text-transform:uppercase;letter-spacing:0.5px;"><?php echo strtoupper($adminRole); ?></div>
      </div>
    </a>
  </div>

  <!-- Dark / Light toggle -->
  <div class="theme-toggle">
    <span class="theme-toggle-label" id="themeLabel">Light</span>
    <label class="toggle-switch">
      <input type="checkbox" id="themeToggle">
      <span class="toggle-track"></span>
    </label>
  </div>

  <!-- Logout -->
  <div class="sidebar-logout">
    <a href="logout.php">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      Sign Out
    </a>
  </div>

</aside>

<script>
(function(){
  // ── Theme ──────────────────────────────────────────────────────
  const DARK_KEY = 'sf_admin_dark';
  const toggle   = document.getElementById('themeToggle');
  const label    = document.getElementById('themeLabel');

  function applyTheme(dark) {
    document.documentElement.classList.toggle('dark', dark);
    if (toggle) toggle.checked = dark;
    if (label)  label.textContent = dark ? 'Dark' : 'Light';
    const btn = document.getElementById('themeTopbarBtn');
    if (btn) btn.innerHTML = dark ? sunIcon() : moonIcon();
    localStorage.setItem(DARK_KEY, dark ? '1' : '0');
  }

  function sunIcon() {
    return '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 7c-2.76 0-5 2.24-5 5s2.24 5 5 5 5-2.24 5-5-2.24-5-5-5zM2 13h2v-2H2v2zm18 0h2v-2h-2v2zM11 2v2h2V2h-2zm0 18v2h2v-2h-2zM4.22 5.64l1.42 1.42 1.41-1.41-1.41-1.42-1.42 1.41zm12.72 12.72 1.41 1.41 1.42-1.42-1.42-1.41-1.41 1.42zM4.22 18.36l1.41 1.41 1.42-1.41-1.42-1.41-1.41 1.41zm14.14-14.14-1.41-1.42-1.42 1.42 1.42 1.41 1.41-1.41z"/></svg>';
  }
  function moonIcon() {
    return '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg>';
  }

  // Load saved preference; default to light
  const saved = localStorage.getItem(DARK_KEY);
  applyTheme(saved === '1');

  // Sidebar toggle
  if (toggle) {
    toggle.addEventListener('change', () => applyTheme(toggle.checked));
  }

  // Topbar button (rendered by each page, id="themeTopbarBtn")
  document.addEventListener('click', function(e) {
    const btn = e.target.closest('#themeTopbarBtn');
    if (btn) applyTheme(!document.documentElement.classList.contains('dark'));
  });

  // ── Sidebar mobile toggle ───────────────────────────────────────
  const hamburger = document.getElementById('sidebarToggle');
  const sidebar   = document.getElementById('adminSidebar');
  if (hamburger && sidebar) {
    hamburger.addEventListener('click', e => { e.stopPropagation(); sidebar.classList.toggle('open'); });
    document.addEventListener('click', e => {
      if (!sidebar.contains(e.target) && !hamburger.contains(e.target))
        sidebar.classList.remove('open');
    });
  }
})();
</script>
