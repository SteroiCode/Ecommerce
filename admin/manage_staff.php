<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

// Admin-only page
if (($_SESSION['admin_role'] ?? 'staff') !== 'admin') {
    // Show access denied inside the layout
    $accessDenied = true;
}

// Add staff
if (!isset($accessDenied) && isset($_POST['add_staff'])) {
    $uname = trim(mysqli_real_escape_string($conn, $_POST['username']));
    $email = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $pass  = trim($_POST['password']);
    $role  = in_array($_POST['role'], ['admin','staff']) ? $_POST['role'] : 'staff';

    // Check duplicate
    $check = mysqli_query($conn, "SELECT id FROM admin WHERE username='$uname' OR email='$email'");
    if (mysqli_num_rows($check) > 0) {
        $formError = "Username or email already exists.";
    } else {
        mysqli_query($conn, "INSERT INTO admin (username, role, email, password) VALUES ('$uname','$role','$email','$pass')");
        header("Location: manage_staff.php?msg=added"); exit;
    }
}

// Change role
if (!isset($accessDenied) && isset($_POST['change_role'])) {
    $sid  = (int)$_POST['staff_id'];
    $role = in_array($_POST['role'], ['admin','staff']) ? $_POST['role'] : 'staff';
    // Prevent removing the last admin
    if ($sid !== (int)$_SESSION['admin_id']) {
        mysqli_query($conn, "UPDATE admin SET role='$role' WHERE id=$sid");
    }
    header("Location: manage_staff.php?msg=updated"); exit;
}

// Delete staff
if (!isset($accessDenied) && isset($_GET['delete'])) {
    $sid = (int)$_GET['delete'];
    if ($sid !== (int)$_SESSION['admin_id']) {
        mysqli_query($conn, "DELETE FROM admin WHERE id=$sid");
    }
    header("Location: manage_staff.php?msg=deleted"); exit;
}

$staffList = mysqli_query($conn, "SELECT * FROM admin ORDER BY id ASC");
$msg       = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff & Roles — Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div class="topbar-left">
      <button class="sidebar-toggle" id="sidebarToggle">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
      </button>
      <span class="topbar-title">Staff &amp; Roles</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">

    <?php if (isset($accessDenied)): ?>
      <div class="admin-card">
        <div class="card-body">
          <div class="access-denied">
            <h3>Access Restricted</h3>
            <p>Only administrators can manage staff accounts and roles.</p>
            <br>
            <a href="dashboard.php" class="btn btn-secondary" style="margin-top:12px;">Back to Dashboard</a>
          </div>
        </div>
      </div>

    <?php else: ?>

      <?php if ($msg === 'added'):   ?><div class="alert alert-success">Staff account created.</div><?php endif; ?>
      <?php if ($msg === 'updated'): ?><div class="alert alert-success">Role updated.</div><?php endif; ?>
      <?php if ($msg === 'deleted'): ?><div class="alert alert-success">Staff account removed.</div><?php endif; ?>
      <?php if (isset($formError)):  ?><div class="alert alert-error"><?php echo htmlspecialchars($formError); ?></div><?php endif; ?>

      <div style="display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start;">

        <!-- Add staff form -->
        <div class="admin-card">
          <div class="card-header"><h2>Add Staff Account</h2></div>
          <div class="card-body">
            <form method="POST" class="admin-form">
              <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="e.g. john_staff" required>
              </div>
              <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="john@steroi.com" required>
              </div>
              <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min 6 characters" required>
              </div>
              <div class="form-group">
                <label>Role</label>
                <select name="role">
                  <option value="staff">Staff</option>
                  <option value="admin">Admin</option>
                </select>
              </div>
              <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 12px;font-size:12px;color:#92400e;margin-bottom:14px;">
                <strong>Role permissions:</strong><br>
                Staff — manage orders, food, menu, categories, users<br>
                Admin — all above + manage staff accounts and roles
              </div>
              <button type="submit" name="add_staff" class="btn btn-primary" style="width:100%;">
                Create Account
              </button>
            </form>
          </div>
        </div>

        <!-- Staff table -->
        <div class="admin-card">
          <div class="card-header"><h2>All Accounts</h2></div>
          <div style="overflow-x:auto;">
            <table class="admin-table">
              <thead>
                <tr><th>#</th><th>Username</th><th>Email</th><th>Current Role</th><th>Change Role</th><th>Remove</th></tr>
              </thead>
              <tbody>
              <?php while ($s = mysqli_fetch_assoc($staffList)):
                $isSelf = ($s['id'] == $_SESSION['admin_id']);
                $bc     = $s['role'] === 'admin' ? 'badge-orange' : 'badge-blue';
              ?>
                <tr>
                  <td><?php echo $s['id']; ?></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                      <div style="width:30px;height:30px;border-radius:50%;background:#f97316;color:#fff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <?php echo strtoupper(substr($s['username'],0,1)); ?>
                      </div>
                      <div>
                        <div style="font-weight:600;"><?php echo htmlspecialchars($s['username']); ?></div>
                        <?php if ($isSelf): ?><div style="font-size:11px;color:#94a3b8;">You</div><?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td style="color:#64748b;"><?php echo htmlspecialchars($s['email']); ?></td>
                  <td><span class="badge <?php echo $bc; ?>"><?php echo ucfirst($s['role']); ?></span></td>
                  <td>
                    <?php if (!$isSelf): ?>
                    <form method="POST" style="display:flex;gap:6px;align-items:center;">
                      <input type="hidden" name="staff_id" value="<?php echo $s['id']; ?>">
                      <select name="role" style="padding:4px 8px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;font-family:Inter,sans-serif;outline:none;">
                        <option value="staff" <?php echo $s['role']==='staff'?'selected':''; ?>>Staff</option>
                        <option value="admin" <?php echo $s['role']==='admin'?'selected':''; ?>>Admin</option>
                      </select>
                      <button type="submit" name="change_role" class="btn btn-secondary btn-xs">Save</button>
                    </form>
                    <?php else: ?>
                      <span style="font-size:12px;color:#94a3b8;">Cannot change own role</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if (!$isSelf): ?>
                      <a href="manage_staff.php?delete=<?php echo $s['id']; ?>"
                         onclick="return confirm('Remove <?php echo htmlspecialchars($s['username']); ?>?')"
                         class="btn btn-danger btn-xs">Remove</a>
                    <?php else: ?>
                      <span style="font-size:11px;color:#cbd5e1;">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
