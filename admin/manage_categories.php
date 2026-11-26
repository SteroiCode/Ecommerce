<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

if (isset($_POST['add'])) {
    $name = trim(mysqli_real_escape_string($conn, $_POST['name']));
    if (empty($name)) {
        $formError = "Category name cannot be empty.";
    } else {
        $check = mysqli_query($conn, "SELECT cat_id FROM categories WHERE name='$name'");
        if (mysqli_num_rows($check) > 0) {
            $formError = "Category '$name' already exists.";
        } else {
            $result = mysqli_query($conn, "INSERT INTO categories (name) VALUES ('$name')");
            if ($result) { header("Location: manage_categories.php?msg=added"); exit; }
            else { $formError = "Error: " . mysqli_error($conn); }
        }
    }
}
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Check if category has food items
    $inUse = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM food WHERE cat_id=$id"))[0];
    if ($inUse > 0) {
        $formError = "Cannot delete — this category has $inUse food item(s) linked to it. Reassign or delete those items first.";
    } else {
        $result = mysqli_query($conn, "DELETE FROM categories WHERE cat_id=$id");
        if ($result) { header("Location: manage_categories.php?msg=deleted"); exit; }
        else { $formError = "Delete failed: " . mysqli_error($conn); }
    }
}

$cats = mysqli_query($conn, "SELECT * FROM categories ORDER BY cat_id DESC");
$msg  = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Manage Categories – Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button class="sidebar-toggle" id="sidebarToggle"><svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg></button>
      <span class="topbar-title">Categories</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>
  <div class="admin-content">
    <?php if ($msg==='added'):   ?><div class="alert alert-success">Category added successfully.</div><?php endif; ?>
    <?php if ($msg==='deleted'): ?><div class="alert alert-success">Category deleted.</div><?php endif; ?>
    <?php if (isset($formError)): ?><div class="alert alert-error"><?php echo htmlspecialchars($formError); ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start;">
      <div class="admin-card">
        <div class="card-header"><h2>Add Category</h2></div>
        <div class="card-body">
          <form method="POST" class="admin-form">
            <div class="form-group">
              <label>Category Name</label>
              <input type="text" name="name" placeholder="e.g. Drinks" required>
            </div>
            <button type="submit" name="add" class="btn btn-primary" style="width:100%;">Add Category</button>
          </form>
        </div>
      </div>

      <div class="admin-card">
        <div class="card-header"><h2>All Categories</h2></div>
        <div style="overflow-x:auto;">
          <table class="admin-table">
            <thead><tr><th>#</th><th>Name</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($cats)): ?>
              <tr>
                <td><?php echo $row['cat_id']; ?></td>
                <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                <td style="display:flex;gap:6px;">
                  <a href="edit_category.php?id=<?php echo $row['cat_id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <a href="manage_categories.php?delete=<?php echo $row['cat_id']; ?>"
                     onclick="return confirm('Delete this category?')"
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
</div>
</body>
</html>
