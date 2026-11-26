<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header("Location: manage_users.php"); exit; }

$id   = intval($_GET['id']);
$res  = mysqli_query($conn, "SELECT * FROM user_register WHERE id=$id");
$user = mysqli_fetch_assoc($res);
if (!$user) { header("Location: manage_users.php"); exit; }

if (isset($_POST['update'])) {
    $username  = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $email     = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $full_name = trim(mysqli_real_escape_string($conn, $_POST['full_name']));
    $phone     = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    // Check email not taken by another user
    $check = mysqli_query($conn, "SELECT id FROM user_register WHERE email='$email' AND id != $id");
    if (mysqli_num_rows($check) > 0) {
        $formError = "That email is already in use by another account.";
    } else {
        $result = mysqli_query($conn, "UPDATE user_register SET username='$username', email='$email', full_name='$full_name', phone='$phone' WHERE id=$id");
        if ($result) { header("Location: manage_users.php?msg=updated"); exit; }
        else { $formError = "Update failed: " . mysqli_error($conn); }
    }
}

$initial = strtoupper(substr($user['username'],0,1));
$avatarFile = !empty($user['avatar']) ? '../uploads/avatars/'.$user['avatar'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit User – Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button class="sidebar-toggle" id="sidebarToggle"><svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg></button>
      <span class="topbar-title">Edit User</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <a href="manage_users.php" class="btn btn-secondary btn-sm">Back</a>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">
    <?php if (isset($formError)): ?><div class="alert alert-error" style="max-width:760px;"><?php echo htmlspecialchars($formError); ?></div><?php endif; ?>
    <div style="display:grid;grid-template-columns:260px 1fr;gap:24px;max-width:760px;align-items:start;">

      <!-- User avatar card -->
      <div class="admin-card">
        <div class="card-body" style="text-align:center;padding:28px 20px;">
          <?php if ($avatarFile && file_exists(__DIR__.'/../uploads/avatars/'.$user['avatar'])): ?>
            <img src="<?php echo $avatarFile; ?>"
                 style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid #ff9800;margin-bottom:14px;">
          <?php else: ?>
            <div style="width:80px;height:80px;border-radius:50%;background:#ff9800;color:#fff;font-size:1.8rem;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 14px;"><?php echo $initial; ?></div>
          <?php endif; ?>
          <div style="font-weight:700;font-size:1rem;color:#222;"><?php echo htmlspecialchars($user['username']); ?></div>
          <div style="font-size:12px;color:#888;margin-top:4px;"><?php echo htmlspecialchars($user['email']); ?></div>
          <?php if ($user['created_at']): ?>
            <div style="font-size:11px;color:#bbb;margin-top:8px;">Joined <?php echo date('d M Y', strtotime($user['created_at'])); ?></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Edit form -->
      <div class="admin-card">
        <div class="card-header"><h2>Update User Info</h2></div>
        <div class="card-body">
          <form method="POST" class="admin-form">
            <div class="form-row">
              <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
              </div>
              <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" placeholder="Full name">
              </div>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
              </div>
              <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="012 345 678">
              </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:8px;">
              <button type="submit" name="update" class="btn btn-primary" style="flex:1;">
                Save Changes
              </button>
              <a href="manage_users.php" class="btn btn-secondary" style="flex:1;justify-content:center;">
                Cancel
              </a>
            </div>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>
</body>
</html>
