<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header("Location: manage_categories.php"); exit; }

$id  = intval($_GET['id']);
$res = mysqli_query($conn, "SELECT * FROM categories WHERE cat_id=$id");
$cat = mysqli_fetch_assoc($res);
if (!$cat) { header("Location: manage_categories.php"); exit; }

if (isset($_POST['update'])) {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    if (empty($name)) { $formError = "Name cannot be empty."; }
    else {
        $result = mysqli_query($conn, "UPDATE categories SET name='$name' WHERE cat_id=$id");
        if ($result) { header("Location: manage_categories.php?msg=updated"); exit; }
        else { $formError = "Update failed: " . mysqli_error($conn); }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Category – Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button class="sidebar-toggle" id="sidebarToggle"><svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg></button>
      <span class="topbar-title">Edit Category</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <a href="manage_categories.php" class="btn btn-secondary btn-sm">Back</a>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">
    <?php if (isset($formError)): ?><div class="alert alert-error" style="max-width:480px;"><?php echo htmlspecialchars($formError); ?></div><?php endif; ?>
    <div style="max-width:480px;">
      <div class="admin-card">
        <div class="card-header">
          <h2>🏷️ Edit Category</h2>
        </div>
        <div class="card-body">
          <form method="POST" class="admin-form">
            <div class="form-group">
              <label>Category Name</label>
              <input type="text" name="name"
                     value="<?php echo htmlspecialchars($cat['name']); ?>" required>
            </div>
            <div style="display:flex;gap:10px;margin-top:8px;">
              <button type="submit" name="update" class="btn btn-primary" style="flex:1;">
                Save Changes
              </button>
              <a href="manage_categories.php" class="btn btn-secondary" style="flex:1;justify-content:center;">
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
