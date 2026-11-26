<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

if (isset($_POST['add'])) {
    $name   = trim(mysqli_real_escape_string($conn, $_POST['name']));
    $price  = floatval($_POST['price']);
    $cat_id = intval($_POST['category']);
    $stock  = isset($_POST['stock']) ? intval($_POST['stock']) : 100;
    $image  = '';
    if (!empty($_FILES['image']['name'])) {
        $image_name = time() . '_' . preg_replace('/\s+/', '_', $_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], "../images/$image_name");
        $image = $image_name;
    }
    $result = mysqli_query($conn, "INSERT INTO food (name, price, cat_id, image, stock, stock_alert, is_available) VALUES ('$name', $price, $cat_id, '$image', $stock, 5, 1)");
    if ($result) {
        header("Location: manage_food.php?msg=added"); exit;
    } else {
        $formError = "Add failed: " . mysqli_error($conn);
    }
}

if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    // Check if food has orders — warn but still allow
    $result = mysqli_query($conn, "DELETE FROM food WHERE id=$id");
    if ($result) { header("Location: manage_food.php?msg=deleted"); exit; }
    else { $formError = "Delete failed: " . mysqli_error($conn) . " (item may have linked orders)"; }
}

$foods      = mysqli_query($conn, "SELECT f.*, c.name AS cat_name FROM food f LEFT JOIN categories c ON f.cat_id = c.cat_id ORDER BY f.id DESC");
$categories = mysqli_query($conn, "SELECT * FROM categories");
$catList    = [];
$catClone   = mysqli_query($conn, "SELECT * FROM categories");
while ($c = mysqli_fetch_assoc($catClone)) $catList[$c['cat_id']] = $c['name'];
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
  <title>Manage Food – Steroi Foodie Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:12px;">
      <button class="sidebar-toggle" id="sidebarToggle"><svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg></button>
      <span class="topbar-title">Food Items</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>
  <div class="admin-content">
    <?php if ($msg==='added'):  ?><div class="alert alert-success">Food item added successfully.</div><?php endif; ?>
    <?php if ($msg==='deleted'): ?><div class="alert alert-success">Food item deleted.</div><?php endif; ?>
    <?php if (isset($formError)): ?><div class="alert alert-error"><?php echo htmlspecialchars($formError); ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:340px 1fr;gap:24px;align-items:start;">

      <!-- Add form -->
      <div class="admin-card">
        <div class="card-header"><h2>Add New Food</h2></div>
        <div class="card-body">
          <form method="POST" enctype="multipart/form-data" class="admin-form">
            <div class="form-group">
              <label>Food Name</label>
              <input type="text" name="name" placeholder="e.g. Cheese Pizza" required>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label>Price ($)</label>
                <input type="number" step="0.01" name="price" placeholder="0.00" required>
              </div>
              <div class="form-group">
                <label>Initial Stock</label>
                <input type="number" name="stock" placeholder="100" value="100" min="0">
              </div>
            </div>
            <div class="form-group">
              <label>Category</label>
              <select name="category" required>
                <option value="">Select category</option>
                <?php while ($c = mysqli_fetch_assoc($categories)): ?>
                  <option value="<?php echo $c['cat_id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                <?php endwhile; ?>
              </select>
            </div>
            <div class="form-group">
              <label>Image</label>
              <label class="file-upload-label">
                Upload Image
                <input type="file" name="image" accept="image/*" onchange="previewImg(this)">
              </label>
              <img id="imgPreview" class="img-preview" src="" alt="">
            </div>
            <button type="submit" name="add" class="btn btn-primary" style="width:100%;">Add Food Item</button>
          </form>
        </div>
      </div>

      <!-- Table -->
      <div class="admin-card">
        <div class="card-header"><h2>All Food Items</h2></div>
        <div style="overflow-x:auto;">
          <table class="admin-table">
            <thead>
              <tr><th>#</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php while ($f = mysqli_fetch_assoc($foods)): ?>
              <tr>
                <td><?php echo $f['id']; ?></td>
                <td><img src="../images/<?php echo htmlspecialchars($f['image']); ?>" alt=""></td>
                <td><strong><?php echo htmlspecialchars($f['name']); ?></strong></td>
                <td><span class="badge badge-orange"><?php echo htmlspecialchars($f['cat_name'] ?? '—'); ?></span></td>
                <td><strong>$<?php echo number_format($f['price'],2); ?></strong></td>
                <td style="display:flex;gap:6px;">
                  <a href="edit_food.php?id=<?php echo $f['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                  <a href="manage_food.php?delete=<?php echo $f['id']; ?>"
                     onclick="return confirm('Delete <?php echo htmlspecialchars($f['name']); ?>?')"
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
