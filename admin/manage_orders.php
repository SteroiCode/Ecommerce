<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

$adminRole = $_SESSION['admin_role'] ?? 'staff';

if (isset($_POST['update_status'])) {
    $oid    = (int)$_POST['order_id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE orders SET status='$status' WHERE id=$oid");
    header("Location: manage_orders.php?msg=updated"); exit;
}

$msg    = $_GET['msg'] ?? '';
$filter = $_GET['status'] ?? '';
$where  = $filter ? "WHERE o.status='".mysqli_real_escape_string($conn,$filter)."'" : '';

$orders = mysqli_query($conn, "
    SELECT o.*, f.name AS food_name, f.image
    FROM orders o LEFT JOIN food f ON o.food_id = f.id
    $where
    ORDER BY o.id DESC
");

$statuses  = ['pending','confirmed','preparing','on_the_way','delivered','cancelled'];
$statusBadge = [
    'pending'    => 'badge-orange',
    'confirmed'  => 'badge-blue',
    'preparing'  => 'badge-purple',
    'on_the_way' => 'badge-blue',
    'delivered'  => 'badge-green',
    'cancelled'  => 'badge-red',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Orders — Steroi Foodie Admin</title>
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
      <span class="topbar-title">Orders</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">
    <?php if ($msg === 'updated'): ?>
      <div class="alert alert-success">Order status updated successfully.</div>
    <?php endif; ?>

    <!-- Filter tabs -->
    <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px;">
      <a href="manage_orders.php" class="btn <?php echo !$filter ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">All</a>
      <?php foreach ($statuses as $s): ?>
        <a href="?status=<?php echo $s; ?>" class="btn <?php echo $filter===$s ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">
          <?php echo ucfirst(str_replace('_',' ',$s)); ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="admin-card">
      <div class="card-header"><h2>All Orders<?php echo $filter ? ' — '.ucfirst(str_replace('_',' ',$filter)) : ''; ?></h2></div>
      <div style="overflow-x:auto;">
        <table class="admin-table">
          <thead>
            <tr>
              <th>#</th><th>Item</th><th>Customer</th><th>Phone</th>
              <th>Qty</th><th>Total</th><th>Date</th><th>Status</th>
              <?php if ($adminRole === 'admin' || $adminRole === 'staff'): ?><th>Update</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = mysqli_fetch_assoc($orders)):
            $bc = $statusBadge[$row['status']] ?? 'badge-gray';
          ?>
            <tr>
              <td><strong>#<?php echo $row['id']; ?></strong></td>
              <td style="display:flex;align-items:center;gap:8px;padding:12px 16px;">
                <?php if ($row['image']): ?>
                  <img src="../images/<?php echo htmlspecialchars($row['image']); ?>" alt="">
                <?php endif; ?>
                <span><?php echo htmlspecialchars($row['food_name'] ?? '—'); ?></span>
              </td>
              <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
              <td><?php echo htmlspecialchars($row['customer_phone']); ?></td>
              <td><?php echo $row['quantity']; ?></td>
              <td><strong>$<?php echo number_format($row['total_price'],2); ?></strong></td>
              <td style="font-size:12px;color:#94a3b8;"><?php echo $row['created_at'] ? date('d M, H:i',strtotime($row['created_at'])) : '—'; ?></td>
              <td><span class="badge <?php echo $bc; ?>"><?php echo ucfirst(str_replace('_',' ',$row['status'])); ?></span></td>
              <td>
                <form method="POST" style="display:flex;gap:6px;align-items:center;min-width:200px;">
                  <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                  <select name="status" style="padding:5px 8px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;font-family:Inter,sans-serif;outline:none;flex:1;">
                    <?php foreach ($statuses as $s): ?>
                      <option value="<?php echo $s; ?>" <?php echo $row['status']===$s?'selected':''; ?>>
                        <?php echo ucfirst(str_replace('_',' ',$s)); ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" name="update_status" class="btn btn-primary btn-sm">Save</button>
                </form>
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
