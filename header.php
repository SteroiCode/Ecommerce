<?php
// lang.php already included by parent page; just reference $lang here
$lang  = $_SESSION['lang'] ?? 'en';
$cartQty = 0;
if (!empty($_SESSION['cart'])) {
    $cartQty = array_sum(array_column($_SESSION['cart'], 'qty'));
}

// Fetch user's avatar + email for dropdown
$navAvatar = null;
$navEmail  = '';
if (isset($_SESSION['id']) && isset($conn)) {
    $uid = (int)$_SESSION['id'];
    $ur  = mysqli_query($conn, "SELECT avatar, email, full_name FROM user_register WHERE id = $uid");
    if ($ur && $row = mysqli_fetch_assoc($ur)) {
        $navAvatar  = $row['avatar'] ?? null;
        $navEmail   = $row['email']  ?? '';
    }
}
?>
<link href="https://fonts.googleapis.com/css2?family=Battambang:wght@400;700&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════
   NAVBAR
═══════════════════════════════════════════ */
.navbar {
  position: fixed;
  top: 0; left: 0;
  width: 100%;
  z-index: 9999;
  background: rgba(15, 15, 15, 0.96);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border-bottom: 1px solid rgba(255,152,0,0.25);
  padding: 0 24px;
  height: 62px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

/* Logo */
.nav-logo {
  display: flex;
  align-items: center;
  gap: 9px;
  text-decoration: none;
  flex-shrink: 0;
}
.nav-logo-icon {
  font-size: 1.6rem;
  line-height: 1;
}
.nav-logo-text {
  font-size: 1.1rem;
  font-weight: 700;
  color: #ff9800;
  letter-spacing: 0.3px;
  white-space: nowrap;
}

/* Links group */
.nav-links {
  display: flex;
  align-items: center;
  gap: 6px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.nav-links a {
  display: flex;
  align-items: center;
  gap: 5px;
  color: #e0e0e0;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  padding: 6px 13px;
  border-radius: 8px;
  transition: background 0.2s, color 0.2s;
  white-space: nowrap;
}
.nav-links a:hover,
.nav-links a.active {
  background: rgba(255,152,0,0.15);
  color: #ff9800;
}

/* Cart badge */
.nav-cart-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: #ff6b00;
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  min-width: 18px;
  height: 18px;
  border-radius: 50%;
  padding: 0 4px;
  margin-left: 2px;
}

/* Right cluster */
.nav-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

/* Language toggle */
.lang-toggle {
  display: flex;
  background: rgba(255,255,255,0.08);
  border-radius: 20px;
  overflow: hidden;
  border: 1px solid rgba(255,152,0,0.3);
}
.lang-toggle a {
  padding: 5px 12px;
  font-size: 12px;
  font-weight: 600;
  color: #aaa;
  text-decoration: none;
  transition: background 0.2s, color 0.2s;
  white-space: nowrap;
}
.lang-toggle a.lang-active {
  background: #ff9800;
  color: #fff;
}
.lang-toggle a:hover:not(.lang-active) {
  background: rgba(255,152,0,0.2);
  color: #ff9800;
}

/* User pill — now a dropdown trigger */
.nav-user {
  position: relative;
  display: flex;
  align-items: center;
  gap: 7px;
  background: rgba(255,255,255,0.07);
  border-radius: 24px;
  padding: 5px 12px 5px 8px;
  font-size: 13px;
  color: #ddd;
  font-weight: 500;
  cursor: pointer;
  user-select: none;
}
.nav-user:hover {
  background: rgba(255,255,255,0.12);
}
.nav-user-avatar {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #ff9800;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 13px;
  font-weight: 700;
  flex-shrink: 0;
  overflow: hidden;
}
.nav-user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
}
.nav-user-name {
  max-width: 100px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.nav-user-caret {
  font-size: 10px;
  color: #aaa;
  margin-left: 2px;
}

/* Dropdown menu */
.nav-user-dropdown {
  display: none;
  position: absolute;
  top: calc(100% + 10px);
  right: 0;
  background: #1e1e1e;
  border: 1px solid rgba(255,152,0,0.2);
  border-radius: 12px;
  min-width: 180px;
  box-shadow: 0 8px 28px rgba(0,0,0,0.5);
  overflow: hidden;
  z-index: 10000;
}
.nav-user-dropdown.open { display: block; }

.nav-dropdown-header {
  padding: 14px 16px 10px;
  border-bottom: 1px solid rgba(255,255,255,0.07);
}
.nav-dropdown-header .dd-name {
  font-size: 14px;
  font-weight: 600;
  color: #fff;
}
.nav-dropdown-header .dd-email {
  font-size: 11px;
  color: #888;
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  max-width: 148px;
}

.nav-dropdown-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 11px 16px;
  color: #ccc;
  text-decoration: none;
  font-size: 13px;
  font-weight: 500;
  transition: background 0.15s, color 0.15s;
}
.nav-dropdown-item:hover { background: rgba(255,152,0,0.1); color: #ff9800; }
.nav-dropdown-item.danger { color: #ff6b6b; }
.nav-dropdown-item.danger:hover { background: rgba(255,107,107,0.1); color: #ff4444; }
.nav-dropdown-item .dd-icon { font-size: 15px; width: 18px; text-align: center; }

/* Logout link inside pill */
.nav-logout {
  color: #ff6b6b;
  text-decoration: none;
  font-size: 12px;
  font-weight: 600;
  margin-left: 4px;
  padding: 2px 6px;
  border-radius: 6px;
  transition: background 0.2s;
}
.nav-logout:hover {
  background: rgba(255,107,107,0.15);
}

/* ── Hamburger ── */
.nav-hamburger {
  display: none;
  flex-direction: column;
  gap: 5px;
  cursor: pointer;
  padding: 4px;
  background: none;
  border: none;
  flex-shrink: 0;
}
.nav-hamburger span {
  display: block;
  width: 24px;
  height: 2px;
  background: #fff;
  border-radius: 2px;
  transition: all 0.3s;
}

/* ── Mobile drawer ── */
@media (max-width: 700px) {
  .navbar { padding: 0 14px; height: 56px; }

  .nav-links {
    display: none;
    position: fixed;
    top: 56px; left: 0;
    width: 100%;
    flex-direction: column;
    align-items: stretch;
    background: rgba(15,15,15,0.98);
    padding: 12px 16px 20px;
    gap: 4px;
    border-bottom: 1px solid rgba(255,152,0,0.2);
    z-index: 9998;
  }
  .nav-links.open { display: flex; }

  .nav-links a {
    font-size: 15px;
    padding: 11px 14px;
    border-radius: 10px;
  }

  .nav-hamburger { display: flex; }

  /* hide user pill on mobile — shown inside drawer */
  .nav-user { display: none; }
  .nav-right .lang-toggle { display: none; }

  /* lang + user shown inside drawer */
  .nav-links .drawer-lang {
    display: flex;
    margin-top: 8px;
    padding: 0 2px;
  }
  .nav-links .drawer-user {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 14px;
    color: #ccc;
    font-size: 14px;
    border-top: 1px solid rgba(255,255,255,0.08);
    margin-top: 6px;
  }
}

/* hide drawer extras on desktop */
@media (min-width: 701px) {
  .nav-links .drawer-lang,
  .nav-links .drawer-user { display: none !important; }
}

/* Khmer font — apply to entire navbar when active */
.navbar.kh-font,
.navbar.kh-font *,
.navbar.kh-font a,
.navbar.kh-font .nav-links a,
.navbar.kh-font .nav-logo-text {
  font-family: 'Battambang', sans-serif !important;
}

/* Battambang is naturally larger — scale it down to match Poppins visually */
.navbar.kh-font .nav-links a {
  font-size: 13px;
}
.navbar.kh-font .nav-links a.active {
  font-size: 13px;
}
.navbar.kh-font .nav-logo-text {
  font-family: 'Poppins', sans-serif !important; /* keep logo in Poppins always */
}
</style>

<?php
// Current page for active link highlight
$currentPage = basename($_SERVER['PHP_SELF']);
$isKh = ($lang === 'kh');
$fontClass = $isKh ? 'kh-font' : '';

// Language switch URLs (preserve current page)
$switchBase = '?' . http_build_query(array_merge($_GET, []));
$toLang_en = '?lang=en';
$toLang_kh = '?lang=kh';
?>

<nav class="navbar <?php echo $fontClass; ?>">

  <!-- Logo -->
  <a class="nav-logo" href="index.php">
    <span class="nav-logo-icon">🍔</span>
    <span class="nav-logo-text">Steroi Foodie</span>
  </a>

  <!-- Desktop links -->
  <ul class="nav-links" id="navLinks">

    <li><a href="index.php"  class="<?php echo $currentPage==='index.php'  ? 'active':'' ?>">
      <?php echo $isKh ? 'ទំព័រដើម' : 'Home'; ?>
    </a></li>

    <li><a href="menu.php"   class="<?php echo $currentPage==='menu.php'   ? 'active':'' ?>">
      <?php echo $isKh ? 'មុខម្ហូប' : 'Menu'; ?>
    </a></li>

    <li><a href="cart.php"   class="<?php echo $currentPage==='cart.php'   ? 'active':'' ?>">
      <?php echo $isKh ? 'កន្ត្រក' : 'Cart'; ?>
      <?php if($cartQty > 0): ?>
        <span class="nav-cart-badge"><?php echo $cartQty; ?></span>
      <?php endif; ?>
    </a></li>

    <?php if (!isset($_SESSION['username'])): ?>
    <li><a href="userlogin.php" class="<?php echo $currentPage==='userlogin.php' ? 'active':'' ?>">
      <?php echo $isKh ? 'ចូលគណនី' : 'Login'; ?>
    </a></li>
    <?php endif; ?>

    <!-- Mobile-only: user + lang inside drawer -->
    <?php if (isset($_SESSION['username'])): ?>
    <li class="drawer-user">
      <div class="nav-user-avatar"><?php echo strtoupper(substr($_SESSION['username'],0,1)); ?></div>
      <?php echo htmlspecialchars($_SESSION['username']); ?>
      <a href="logout.php" class="nav-logout"><?php echo $isKh ? 'ចេញ' : 'Logout'; ?></a>
    </li>
    <?php endif; ?>

    <li class="drawer-lang">
      <div class="lang-toggle">
        <a href="?lang=en" class="<?php echo $lang==='en' ? 'lang-active' : ''; ?>">EN</a>
        <a href="?lang=kh" class="<?php echo $lang==='kh' ? 'lang-active' : ''; ?>">ខ្មែរ</a>
      </div>
    </li>

  </ul>

  <!-- Right cluster (desktop) -->
  <div class="nav-right">

    <!-- Language toggle -->
    <div class="lang-toggle">
      <a href="?lang=en" class="<?php echo $lang==='en' ? 'lang-active' : ''; ?>">EN</a>
      <a href="?lang=kh" class="<?php echo $lang==='kh' ? 'lang-active' : ''; ?>">ខ្មែរ</a>
    </div>

    <!-- User pill / login button -->
    <?php if (isset($_SESSION['username'])): ?>
      <div class="nav-user" id="userPill">
        <div class="nav-user-avatar">
          <?php if ($navAvatar && file_exists("uploads/avatars/$navAvatar")): ?>
            <img src="uploads/avatars/<?php echo htmlspecialchars($navAvatar); ?>" alt="">
          <?php else: ?>
            <?php echo strtoupper(substr($_SESSION['username'],0,1)); ?>
          <?php endif; ?>
        </div>
        <span class="nav-user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span>
        <span class="nav-user-caret">▾</span>

        <!-- Dropdown -->
        <div class="nav-user-dropdown" id="userDropdown">
          <div class="nav-dropdown-header">
            <div class="dd-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <div class="dd-email"><?php echo htmlspecialchars($navEmail); ?></div>
          </div>
          <a class="nav-dropdown-item" href="profile.php">
            <span class="dd-icon">👤</span>
            <?php echo $isKh ? 'គណនីរបស់ខ្ញុំ' : 'My Profile'; ?>
          </a>
          <a class="nav-dropdown-item" href="my_orders.php">
            <span class="dd-icon">📦</span>
            <?php echo $isKh ? 'ការបញ្ជាទិញរបស់ខ្ញុំ' : 'My Orders'; ?>
          </a>
          <a class="nav-dropdown-item" href="cart.php">
            <span class="dd-icon">🛒</span>
            <?php echo $isKh ? 'កន្ត្រករបស់ខ្ញុំ' : 'My Cart'; ?>
            <?php if($cartQty > 0): ?><span class="nav-cart-badge"><?php echo $cartQty; ?></span><?php endif; ?>
          </a>
          <a class="nav-dropdown-item danger" href="logout.php">
            <span class="dd-icon">🚪</span>
            <?php echo $isKh ? 'ចេញ' : 'Logout'; ?>
          </a>
        </div>
      </div>
    <?php else: ?>
      <!-- not logged in — show nothing, link is in nav-links -->
    <?php endif; ?>

    <!-- Hamburger -->
    <button class="nav-hamburger" id="hamburger" aria-label="Toggle menu">
      <span></span><span></span><span></span>
    </button>
  </div>

</nav>

<script>
(function(){
  const btn   = document.getElementById('hamburger');
  const links = document.getElementById('navLinks');
  if (!btn || !links) return;
  btn.addEventListener('click', function(){
    links.classList.toggle('open');
    const spans = btn.querySelectorAll('span');
    if (links.classList.contains('open')) {
      spans[0].style.transform = 'translateY(7px) rotate(45deg)';
      spans[1].style.opacity   = '0';
      spans[2].style.transform = 'translateY(-7px) rotate(-45deg)';
    } else {
      spans[0].style.transform = '';
      spans[1].style.opacity   = '';
      spans[2].style.transform = '';
    }
  });
  document.addEventListener('click', function(e){
    if (!btn.contains(e.target) && !links.contains(e.target)) {
      links.classList.remove('open');
      btn.querySelectorAll('span').forEach(s => { s.style.transform=''; s.style.opacity=''; });
    }
  });
})();
</script>

<script>
(function(){
  const pill = document.getElementById('userPill');
  const drop = document.getElementById('userDropdown');
  if (!pill || !drop) return;
  pill.addEventListener('click', function(e){
    e.stopPropagation();
    drop.classList.toggle('open');
  });
  document.addEventListener('click', function(){
    drop.classList.remove('open');
  });
})();
</script>
