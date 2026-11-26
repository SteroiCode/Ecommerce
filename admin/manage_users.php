<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $result = mysqli_query($conn, "DELETE FROM user_register WHERE id=$id");
    if ($result) { header("Location: manage_users.php?msg=deleted"); exit; }
    else { $formError = "Delete failed: " . mysqli_error($conn); }
}

$users = mysqli_query($conn, "SELECT * FROM user_register ORDER BY created_at DESC");
$msg   = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Manage Users – Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button class="sidebar-toggle" id="sidebarToggle"><svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg></button>
      <span class="topbar-title">Users</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>
  <div class="admin-content">
    <?php if ($msg==='deleted'): ?><div class="alert alert-success">User deleted.</div><?php endif; ?>
    <?php if ($msg==='updated'): ?><div class="alert alert-success">User updated.</div><?php endif; ?>
    <?php if (isset($formError)): ?><div class="alert alert-error"><?php echo htmlspecialchars($formError); ?></div><?php endif; ?>

    <div class="admin-card">
      <div class="card-header"><h2>All Registered Users</h2></div>
      <div style="overflow-x:auto;">
        <table class="admin-table">
          <thead>
            <tr><th>#</th><th>Avatar</th><th>Username</th><th>Email</th><th>Phone</th><th>Joined</th><th>Actions</th></tr>
          </thead>
          <tbody>
          <?php while ($row = mysqli_fetch_assoc($users)):
            $initial = strtoupper(substr($row['username'],0,1));
            $avatarFile = !empty($row['avatar']) ? '../uploads/avatars/' . $row['avatar'] : null;
          ?>
            <tr>
              <td><?php echo $row['id']; ?></td>
              <td>
                <?php if ($avatarFile && file_exists(__DIR__.'/../uploads/avatars/'.$row['avatar'])): ?>
                  <img src="<?php echo $avatarFile; ?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
                <?php else: ?>
                  <div style="width:36px;height:36px;border-radius:50%;background:#ff9800;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;"><?php echo $initial; ?></div>
                <?php endif; ?>
              </td>
              <td><strong><?php echo htmlspecialchars($row['username']); ?></strong></td>
              <td><?php echo htmlspecialchars($row['email']); ?></td>
              <td><?php echo htmlspecialchars($row['phone'] ?? '—'); ?></td>
              <td style="font-size:12px;color:#888;"><?php echo $row['created_at'] ? date('d M Y', strtotime($row['created_at'])) : '—'; ?></td>
              <td style="display:flex;gap:6px;">
                <a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                <a href="manage_users.php?delete=<?php echo $row['id']; ?>"
                   onclick="return confirm('Delete <?php echo htmlspecialchars($row['username']); ?>?')"
                   class="btn btn-danger btn-sm">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
</body>
</html>
