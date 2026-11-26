<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

$admin     = $_SESSION['admin_username'];
$adminRole = $_SESSION['admin_role'] ?? 'staff';

$totalOrders   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders"))[0];
$totalFood     = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM food"))[0];
$totalUsers    = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM user_register"))[0];
$totalRevenue  = mysqli_fetch_row(mysqli_query($conn, "SELECT COALESCE(SUM(total_price),0) FROM orders"))[0];
$pendingOrders = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE status='pending'"))[0];

$recentOrders = mysqli_query($conn, "
    SELECT o.*, f.name AS food_name
    FROM orders o LEFT JOIN food f ON o.food_id = f.id
    ORDER BY o.id DESC LIMIT 8
");

$statusColors = [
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
  <title>Dashboard — Steroi Foodie Admin</title>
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
      <span class="topbar-title">Dashboard</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg>
      </button>
      <span class="topbar-name"><?php echo htmlspecialchars($admin); ?></span>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">

    <!-- Stats -->
    <div class="stat-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:#fff7ed;">
          <svg viewBox="0 0 24 24" fill="#f97316"><path d="M20 7H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V9c0-1.1-.9-2-2-2zm0 12H4V9h16v10zM12 2L6 7h12l-6-5z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">Total Orders</div>
          <div class="value"><?php echo number_format($totalOrders); ?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#fef2f2;">
          <svg viewBox="0 0 24 24" fill="#dc2626"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">Pending</div>
          <div class="value" style="color:#dc2626"><?php echo $pendingOrders; ?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#f0fdf4;">
          <svg viewBox="0 0 24 24" fill="#16a34a"><path d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">Revenue</div>
          <div class="value" style="color:#16a34a">$<?php echo number_format($totalRevenue, 2); ?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#faf5ff;">
          <svg viewBox="0 0 24 24" fill="#7c3aed"><path d="M18.06 22.99h1.66c.84 0 1.53-.64 1.63-1.46L23 5.05h-5V1h-1.97v4.05h-4.97l.3 2.34c1.71.47 3.31 1.32 4.27 2.26 1.44 1.42 2.43 2.89 2.43 5.29v8.05zM1 21.99V21h15.03v.99c0 .55-.45 1-1.01 1H2.01c-.56 0-1.01-.45-1.01-1zm15.03-7c0-8-15.03-8-15.03 0h15.03zM1.02 17h15v2h-15z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">Food Items</div>
          <div class="value"><?php echo $totalFood; ?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#eff6ff;">
          <svg viewBox="0 0 24 24" fill="#1d4ed8"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">Users</div>
          <div class="value"><?php echo $totalUsers; ?></div>
        </div>
      </div>
    </div>

    <!-- Recent orders table -->
    <div class="admin-card">
      <div class="card-header">
        <h2>Recent Orders</h2>
        <a href="manage_orders.php" class="btn btn-secondary btn-sm">View All</a>
      </div>
      <div style="overflow-x:auto;">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Order</th><th>Customer</th><th>Item</th>
              <th>Qty</th><th>Total</th><th>Status</th><th>Action</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = mysqli_fetch_assoc($recentOrders)):
            $bc = $statusColors[$row['status']] ?? 'badge-gray';
          ?>
            <tr>
              <td><strong>#<?php echo $row['id']; ?></strong></td>
              <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
              <td><?php echo htmlspecialchars($row['food_name'] ?? '—'); ?></td>
              <td><?php echo $row['quantity']; ?></td>
              <td><strong>$<?php echo number_format($row['total_price'],2); ?></strong></td>
              <td><span class="badge <?php echo $bc; ?>"><?php echo ucfirst(str_replace('_',' ',$row['status'])); ?></span></td>
              <td><a href="manage_orders.php" class="btn btn-secondary btn-xs">Update</a></td>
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
