<?php
session_start();
include('../config.php');
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header("Location: manage_menu.php"); exit; }

$id   = intval($_GET['id']);
$res  = mysqli_query($conn, "SELECT * FROM menu WHERE id=$id");
$menu = mysqli_fetch_assoc($res);
if (!$menu) { header("Location: manage_menu.php"); exit; }

if (isset($_POST['update'])) {
    $name  = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $image = $menu['image'];
    if (!empty($_FILES['image']['name'])) {
        $image_name = time() . '_' . preg_replace('/\s+/', '_', $_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "../images/$image_name");
        $image = $image_name;
    }
    mysqli_query($conn, "UPDATE menu SET name='$name', image='$image' WHERE id=$id");
    header("Location: manage_menu.php?msg=updated"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Menu – Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button class="sidebar-toggle" id="sidebarToggle"><svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg></button>
      <span class="topbar-title">Edit Menu Item</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <a href="manage_menu.php" class="btn btn-secondary btn-sm">Back</a>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;max-width:800px;">

      <!-- Current preview -->
      <div class="admin-card">
        <div class="card-header"><h2>Current Item</h2></div>
        <div class="card-body" style="text-align:center;">
          <img src="../images/<?php echo htmlspecialchars($menu['image']); ?>"
               id="currentImg"
               style="width:100%;max-height:240px;object-fit:cover;border-radius:12px;margin-bottom:14px;">
          <div style="font-size:1.1rem;font-weight:700;color:#222;"><?php echo htmlspecialchars($menu['name']); ?></div>
        </div>
      </div>

      <!-- Edit form -->
      <div class="admin-card">
        <div class="card-header"><h2>Update Item</h2></div>
        <div class="card-body">
          <form method="POST" enctype="multipart/form-data" class="admin-form">
            <div class="form-group">
              <label>Item Name</label>
              <input type="text" name="name" value="<?php echo htmlspecialchars($menu['name']); ?>" required>
            </div>
            <div class="form-group">
              <label>Change Image (optional)</label>
              <label class="file-upload-label">
                Choose New Image
                <input type="file" name="image" accept="image/*" onchange="previewImg(this)">
              </label>
              <img id="imgPreview" class="img-preview" src="" alt="">
            </div>
            <div style="display:flex;gap:10px;margin-top:8px;">
              <button type="submit" name="update" class="btn btn-primary" style="flex:1;">
                Save Changes
              </button>
              <a href="manage_menu.php" class="btn btn-secondary" style="flex:1;justify-content:center;">
                Cancel
              </a>
            </div>
          </form>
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
    document.getElementById('currentImg').src = e.target.result;
  };
  reader.readAsDataURL(input.files[0]);
}
</script>
</body>
</html>
