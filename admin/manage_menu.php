<?php
session_start();
include('../config.php');
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

if (isset($_POST['add'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $image_name = time() . '_' . preg_replace('/\s+/', '_', $_FILES['image']['name']);
        if (move_uploaded_file($_FILES['image']['tmp_name'], "../images/$image_name")) {
            $image = $image_name;
        } else {
            $formError = "Image upload failed. Check folder permissions.";
        }
    }
    if (!isset($formError)) {
        $result = mysqli_query($conn, "INSERT INTO menu (name, image) VALUES ('$name', '$image')");
        if ($result) { header("Location: manage_menu.php?msg=added"); exit; }
        else { $formError = "Error: " . mysqli_error($conn); }
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $result = mysqli_query($conn, "DELETE FROM menu WHERE id=$id");
    if ($result) { header("Location: manage_menu.php?msg=deleted"); exit; }
    else { $formError = "Delete failed: " . mysqli_error($conn); }
}

$menus = mysqli_query($conn, "SELECT * FROM menu ORDER BY id DESC");
$total = mysqli_num_rows($menus);
$msg   = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Menu – Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button class="sidebar-toggle" id="sidebarToggle"><svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg></button>
      <span class="topbar-title">Manage Menu</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">
    <?php if ($msg === 'added'):   ?><div class="alert alert-success">Menu item added successfully.</div><?php endif; ?>
    <?php if ($msg === 'deleted'): ?><div class="alert alert-success">Menu item deleted.</div><?php endif; ?>
    <?php if (isset($formError)):  ?><div class="alert alert-error"><?php echo htmlspecialchars($formError); ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:320px 1fr;gap:24px;align-items:start;">

      <!-- Add form -->
      <div class="admin-card">
        <div class="card-header">
          <h2>Add Menu Item</h2>
        </div>
        <div class="card-body">
          <form method="POST" enctype="multipart/form-data" class="admin-form">
            <div class="form-group">
              <label>Item Name</label>
              <input type="text" name="name" placeholder="e.g. Burger" required>
            </div>
            <div class="form-group">
              <label>Image</label>
              <label class="file-upload-label">
                Upload Image
                <input type="file" name="image" accept="image/*" required onchange="previewImg(this)">
              </label>
              <img id="imgPreview" class="img-preview" src="" alt="">
            </div>
            <button type="submit" name="add" class="btn btn-primary" style="width:100%;">
              Add to Menu
            </button>
          </form>
        </div>
      </div>

      <!-- Menu items grid -->
      <div class="admin-card">
        <div class="card-header">
          <h2>All Menu Items</h2>
          <span class="badge badge-orange"><?php echo $total; ?> items</span>
        </div>
        <div style="padding:20px;display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:16px;">
          <?php
          // reset pointer
          mysqli_data_seek($menus, 0);
          while ($row = mysqli_fetch_assoc($menus)):
          ?>
          <div style="background:#fafafa;border-radius:14px;overflow:hidden;border:1.5px solid #f0f0f0;transition:box-shadow 0.2s;" onmouseover="this.style.boxShadow='0 4px 16px rgba(0,0,0,0.1)'" onmouseout="this.style.boxShadow='none'">
            <img src="../images/<?php echo htmlspecialchars($row['image']); ?>"
                 alt="<?php echo htmlspecialchars($row['name']); ?>"
                 style="width:100%;height:130px;object-fit:cover;display:block;">
            <div style="padding:10px 12px;">
              <div style="font-size:13px;font-weight:600;color:#222;margin-bottom:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?php echo htmlspecialchars($row['name']); ?>
              </div>
              <div style="display:flex;gap:6px;">
                <a href="edit_menu.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary btn-sm" style="flex:1;justify-content:center;">Edit</a>
                <a href="manage_menu.php?delete=<?php echo $row['id']; ?>"
                   onclick="return confirm('Delete <?php echo htmlspecialchars($row['name']); ?>?')"
                   class="btn btn-danger btn-sm" style="flex:1;justify-content:center;">Delete</a>
              </div>
            </div>
          </div>
          <?php endwhile; ?>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
function previewImg(input) {
  if (!input.files[0]) return;
  const reader = new FileReader();
  reader.onload = e => {
    const img = document.getElementById('imgPreview');
    img.src = e.target.result;
    img.style.display = 'block';
  };
  reader.readAsDataURL(input.files[0]);
}
</script>
</body>
</html>
