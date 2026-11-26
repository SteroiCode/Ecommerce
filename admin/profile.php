<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

$adminId   = (int)$_SESSION['admin_id'];
$adminRole = $_SESSION['admin_role'] ?? 'staff';

// Fetch current admin data
$res   = mysqli_query($conn, "SELECT * FROM admin WHERE id = $adminId");
$admin = mysqli_fetch_assoc($res);

$success  = '';
$error    = '';
$pwSuccess = '';
$pwError   = '';

// ── Update profile ────────────────────────────────────────────────
if (isset($_POST['update_profile'])) {
    $full_name = trim(mysqli_real_escape_string($conn, $_POST['full_name']));
    $phone     = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $email     = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $avatarVal = $admin['avatar'];

    // Email uniqueness check
    $emailCheck = mysqli_query($conn, "SELECT id FROM admin WHERE email='$email' AND id != $adminId");
    if (mysqli_num_rows($emailCheck) > 0) {
        $error = "That email is already used by another account.";
    } else {
        // Handle avatar upload
        if (!empty($_FILES['avatar']['name'])) {
            $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','gif'];
            if (!in_array($ext, $allowed)) {
                $error = "Invalid image type. Use JPG, PNG, or WEBP.";
            } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
                $error = "Image too large (max 2MB).";
            } else {
                $newName = $adminId . '_' . time() . '.' . $ext;
                $dest    = __DIR__ . '/uploads/avatars/' . $newName;
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                    // delete old
                    if ($admin['avatar'] && file_exists(__DIR__ . '/uploads/avatars/' . $admin['avatar'])) {
                        unlink(__DIR__ . '/uploads/avatars/' . $admin['avatar']);
                    }
                    $avatarVal = $newName;
                } else {
                    $error = "Upload failed — check folder permissions.";
                }
            }
        }

        if (!$error) {
            mysqli_query($conn, "UPDATE admin SET
                full_name='$full_name', phone='$phone', email='$email', avatar='$avatarVal'
                WHERE id=$adminId");
            $_SESSION['admin_username'] = $admin['username']; // keep session fresh
            $success = "Profile updated successfully.";
            // Re-fetch
            $res   = mysqli_query($conn, "SELECT * FROM admin WHERE id = $adminId");
            $admin = mysqli_fetch_assoc($res);
        }
    }
}

// ── Change password ───────────────────────────────────────────────
if (isset($_POST['change_password'])) {
    $cur  = $_POST['current_password'];
    $new  = $_POST['new_password'];
    $conf = $_POST['confirm_password'];

    if ($cur !== $admin['password'] && !password_verify($cur, $admin['password'])) {
        $pwError = "Current password is incorrect.";
    } elseif (strlen($new) < 6) {
        $pwError = "New password must be at least 6 characters.";
    } elseif ($new !== $conf) {
        $pwError = "Passwords do not match.";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $hEsc   = mysqli_real_escape_string($conn, $hashed);
        mysqli_query($conn, "UPDATE admin SET password='$hEsc' WHERE id=$adminId");
        $pwSuccess = "Password changed successfully.";
    }
}

$avatarSrc = (!empty($admin['avatar']) && file_exists(__DIR__ . '/uploads/avatars/' . $admin['avatar']))
    ? 'uploads/avatars/' . $admin['avatar']
    : null;
$initial = strtoupper(substr($admin['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile — Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
  <style>
    /* ── Profile hero card ── */
    .profile-hero {
      background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 100%);
      border-radius: var(--radius);
      padding: 32px 28px;
      display: flex;
      align-items: center;
      gap: 24px;
      margin-bottom: 24px;
      position: relative;
      overflow: hidden;
      flex-wrap: wrap;
    }
    .profile-hero::before {
      content: '';
      position: absolute;
      top: -40px; right: -40px;
      width: 180px; height: 180px;
      border-radius: 50%;
      background: rgba(249,115,22,0.12);
    }
    .profile-hero::after {
      content: '';
      position: absolute;
      bottom: -30px; right: 80px;
      width: 120px; height: 120px;
      border-radius: 50%;
      background: rgba(249,115,22,0.07);
    }

    .hero-avatar {
      width: 88px; height: 88px;
      border-radius: 50%;
      border: 3px solid #f97316;
      overflow: hidden;
      flex-shrink: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f97316;
      color: #fff;
      font-size: 2rem;
      font-weight: 700;
      cursor: pointer;
      position: relative;
      z-index: 1;
      transition: opacity 0.2s;
    }
    .hero-avatar:hover { opacity: 0.85; }
    .hero-avatar img   { width:100%; height:100%; object-fit:cover; }
    .avatar-hint {
      position: absolute;
      bottom: 0; left: 0; right: 0;
      background: rgba(0,0,0,0.5);
      color: #fff;
      font-size: 10px;
      text-align: center;
      padding: 3px 0;
      border-radius: 0 0 50px 50px;
    }

    .hero-info { flex: 1; min-width: 200px; position: relative; z-index: 1; }
    .hero-name {
      font-size: 1.3rem;
      font-weight: 700;
      color: #fff;
      margin-bottom: 4px;
    }
    .hero-username {
      font-size: 13px;
      color: rgba(255,255,255,0.55);
      margin-bottom: 10px;
    }
    .hero-badges { display: flex; gap: 8px; flex-wrap: wrap; }
    .hero-badge  {
      padding: 3px 12px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }
    .hb-role-admin { background: rgba(249,115,22,0.2); color: #fb923c; border: 1px solid rgba(249,115,22,0.3); }
    .hb-role-staff { background: rgba(99,102,241,0.2); color: #818cf8; border: 1px solid rgba(99,102,241,0.3); }
    .hb-email      { background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.6); }

    .hero-stats {
      display: flex;
      gap: 20px;
      position: relative;
      z-index: 1;
    }
    .hero-stat { text-align: center; }
    .hero-stat .val  { font-size: 1.3rem; font-weight: 700; color: #fff; line-height: 1; }
    .hero-stat .lbl  { font-size: 10px; color: rgba(255,255,255,0.4); text-transform: uppercase; letter-spacing: 0.5px; margin-top: 3px; }

    /* ── Two column layout ── */
    .profile-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
      align-items: start;
    }

    /* ── Activity log ── */
    .activity-item {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 10px 0;
      border-bottom: 1px solid var(--border);
    }
    .activity-item:last-child { border-bottom: none; }
    .activity-dot {
      width: 8px; height: 8px;
      border-radius: 50%;
      background: #f97316;
      margin-top: 5px;
      flex-shrink: 0;
    }
    .activity-text  { font-size: 13px; color: var(--text); flex: 1; }
    .activity-time  { font-size: 11px; color: var(--muted); white-space: nowrap; }

    @media (max-width: 700px) {
      .profile-grid { grid-template-columns: 1fr; }
      .hero-stats   { display: none; }
    }
  </style>
</head>
<body>
<script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div class="topbar-left">
      <button class="sidebar-toggle" id="sidebarToggle">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
      </button>
      <span class="topbar-title">My Profile</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg>
      </button>
      <div class="admin-avatar"><?php echo $initial; ?></div>
    </div>
  </div>

  <div class="admin-content">

    <!-- Hero banner -->
    <div class="profile-hero">

      <!-- Clickable avatar -->
      <label class="hero-avatar" title="Click to change photo">
        <?php if ($avatarSrc): ?>
          <img src="<?php echo htmlspecialchars($avatarSrc); ?>" alt="" id="heroAvatarImg">
        <?php else: ?>
          <span id="heroAvatarInitial"><?php echo $initial; ?></span>
        <?php endif; ?>
        <div class="avatar-hint">Change</div>
        <input type="file" id="avatarFileInput" accept="image/*" style="display:none;"
               onchange="previewHeroAvatar(this)">
      </label>

      <div class="hero-info">
        <div class="hero-name"><?php echo htmlspecialchars($admin['full_name'] ?: $admin['username']); ?></div>
        <div class="hero-username">@<?php echo htmlspecialchars($admin['username']); ?></div>
        <div class="hero-badges">
          <span class="hero-badge <?php echo $adminRole === 'admin' ? 'hb-role-admin' : 'hb-role-staff'; ?>">
            <?php echo ucfirst($adminRole); ?>
          </span>
          <span class="hero-badge hb-email"><?php echo htmlspecialchars($admin['email']); ?></span>
        </div>
      </div>

      <?php
      // Quick stats
      $orderCount = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders"))[0];
      $userCount  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM user_register"))[0];
      $revenue    = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status='delivered'"))[0];
      ?>
      <div class="hero-stats">
        <div class="hero-stat">
          <div class="val"><?php echo number_format($orderCount); ?></div>
          <div class="lbl">Orders</div>
        </div>
        <div class="hero-stat">
          <div class="val"><?php echo number_format($userCount); ?></div>
          <div class="lbl">Users</div>
        </div>
        <div class="hero-stat">
          <div class="val">$<?php echo number_format($revenue, 0); ?></div>
          <div class="lbl">Revenue</div>
        </div>
      </div>

    </div><!-- /hero -->

    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <div class="profile-grid">

      <!-- ── Personal info form ── -->
      <div class="admin-card">
        <div class="card-header"><h2>Personal Information</h2></div>
        <div class="card-body">
          <form method="POST" enctype="multipart/form-data">
            <!-- Hidden avatar field — populated by hero avatar click -->
            <input type="file" name="avatar" id="avatarFormField" accept="image/*" style="display:none;">

            <div class="form-row">
              <div class="form-group">
                <label>Username</label>
                <input type="text" value="<?php echo htmlspecialchars($admin['username']); ?>" readonly
                       style="opacity:0.6;cursor:not-allowed;">
              </div>
              <div class="form-group">
                <label>Role</label>
                <input type="text" value="<?php echo ucfirst($adminRole); ?>" readonly
                       style="opacity:0.6;cursor:not-allowed;">
              </div>
            </div>
            <div class="form-group">
              <label>Full Name</label>
              <input type="text" name="full_name"
                     value="<?php echo htmlspecialchars($admin['full_name'] ?? ''); ?>"
                     placeholder="Your full name">
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email"
                       value="<?php echo htmlspecialchars($admin['email']); ?>" required>
              </div>
              <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone"
                       value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>"
                       placeholder="012 345 678">
              </div>
            </div>
            <div class="form-group">
              <label>Member Since</label>
              <input type="text" value="<?php echo $admin['created_at'] ? date('d M Y', strtotime($admin['created_at'])) : '—'; ?>"
                     readonly style="opacity:0.6;cursor:not-allowed;">
            </div>

            <!-- Avatar upload option inside form -->
            <div class="form-group">
              <label>Profile Photo</label>
              <label class="file-upload-label">
                <svg viewBox="0 0 24 24" fill="currentColor" width="15" height="15"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                Choose Photo (JPG, PNG, WEBP — max 2MB)
                <input type="file" name="avatar" accept="image/*" onchange="previewHeroAvatar(this)">
              </label>
              <?php if ($avatarSrc): ?>
                <img src="<?php echo htmlspecialchars($avatarSrc); ?>"
                     class="img-preview" style="display:block;margin-top:8px;" id="avatarPreviewSmall">
              <?php else: ?>
                <img class="img-preview" id="avatarPreviewSmall" src="" alt="">
              <?php endif; ?>
            </div>

            <button type="submit" name="update_profile" class="btn btn-primary" style="width:100%;">
              Save Changes
            </button>
          </form>
        </div>
      </div>

      <!-- Right column: password + activity -->
      <div>

        <!-- Change password -->
        <div class="admin-card">
          <div class="card-header"><h2>Change Password</h2></div>
          <div class="card-body">
            <?php if ($pwSuccess): ?><div class="alert alert-success"><?php echo $pwSuccess; ?></div><?php endif; ?>
            <?php if ($pwError):   ?><div class="alert alert-error"><?php echo $pwError; ?></div><?php endif; ?>
            <form method="POST">
              <div class="form-group">
                <label>Current Password</label>
                <input type="password" name="current_password" placeholder="••••••••" required>
              </div>
              <div class="form-row">
                <div class="form-group">
                  <label>New Password</label>
                  <input type="password" name="new_password" placeholder="Min 6 characters" required>
                </div>
                <div class="form-group">
                  <label>Confirm New</label>
                  <input type="password" name="confirm_password" placeholder="••••••••" required>
                </div>
              </div>
              <button type="submit" name="change_password" class="btn btn-primary" style="width:100%;">
                Update Password
              </button>
            </form>
          </div>
        </div>

        <!-- Quick account info card -->
        <div class="admin-card">
          <div class="card-header"><h2>Account Details</h2></div>
          <div class="card-body" style="padding:0;">
            <?php
            $details = [
              'Account ID'    => '#' . $admin['id'],
              'Username'      => '@' . $admin['username'],
              'Role'          => ucfirst($adminRole),
              'Email'         => $admin['email'],
              'Phone'         => $admin['phone'] ?: '—',
              'Member Since'  => $admin['created_at'] ? date('d M Y', strtotime($admin['created_at'])) : '—',
            ];
            foreach ($details as $lbl => $val):
            ?>
            <div style="display:flex;justify-content:space-between;align-items:center;
                        padding:11px 20px;border-bottom:1px solid var(--border);">
              <span style="font-size:12px;color:var(--muted);font-weight:500;"><?php echo $lbl; ?></span>
              <span style="font-size:13px;font-weight:600;color:var(--text);"><?php echo htmlspecialchars($val); ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

      </div><!-- /right col -->

    </div><!-- /profile-grid -->

  </div><!-- /admin-content -->
</div><!-- /admin-main -->

<script>
function previewHeroAvatar(input) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = function(e) {
    const src = e.target.result;
    // Update hero avatar
    const heroAvatar = document.querySelector('.hero-avatar');
    heroAvatar.innerHTML =
      '<img src="' + src + '" style="width:100%;height:100%;object-fit:cover;">' +
      '<div class="avatar-hint">Change</div>';
    // Update small preview
    const small = document.getElementById('avatarPreviewSmall');
    if (small) { small.src = src; small.style.display = 'block'; }
  };
  reader.readAsDataURL(input.files[0]);
}
</script>

</body>
</html>
