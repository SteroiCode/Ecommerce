<?php
// Fetch avatar for topbar
$_tuAid = (int)($_SESSION['admin_id'] ?? 0);
$_tuRow = $_tuAid && isset($conn) ? mysqli_fetch_assoc(mysqli_query($conn, "SELECT avatar, full_name FROM admin WHERE id=$_tuAid")) : null;
$_tuAvatar  = $_tuRow['avatar'] ?? null;
$_tuName    = $_SESSION['admin_username'] ?? 'A';
$_tuRole    = $_SESSION['admin_role'] ?? 'staff';
$_tuInitial = strtoupper(substr($_tuName, 0, 1));
$_tuAvatarSrc = ($_tuAvatar && file_exists(__DIR__.'/uploads/avatars/'.$_tuAvatar))
    ? 'uploads/avatars/'.htmlspecialchars($_tuAvatar) : null;
?>
<div class="topbar-user" id="topbarUser">
  <div class="u-avatar">
    <?php if ($_tuAvatarSrc): ?>
      <img src="<?php echo $_tuAvatarSrc; ?>" alt="">
    <?php else: ?>
      <?php echo $_tuInitial; ?>
    <?php endif; ?>
  </div>
  <span class="u-name"><?php echo htmlspecialchars($_tuName); ?></span>
  <span class="u-caret">&#9662;</span>

  <div class="topbar-user-dropdown" id="topbarDropdown">
    <div class="tud-header">
      <div class="tud-name"><?php echo htmlspecialchars($_tuName); ?></div>
      <div class="tud-role"><?php echo ucfirst($_tuRole); ?></div>
    </div>
    <a class="tud-item" href="profile.php">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5zm0 2c-3.33 0-10 1.67-10 5v2h20v-2c0-3.33-6.67-5-10-5z"/></svg>
      My Profile
    </a>
    <a class="tud-item danger" href="logout.php">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      Sign Out
    </a>
  </div>
</div>

<script>
(function(){
  const pill = document.getElementById('topbarUser');
  const drop = document.getElementById('topbarDropdown');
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
