<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

// ── Date range filter ─────────────────────────────────────────────
$range  = $_GET['range'] ?? '30';
$custom = false;
if ($range === 'custom' && !empty($_GET['from']) && !empty($_GET['to'])) {
    $dateFrom = $_GET['from'];
    $dateTo   = $_GET['to'];
    $custom   = true;
} else {
    $days     = (int)$range;
    $dateFrom = date('Y-m-d', strtotime("-{$days} days"));
    $dateTo   = date('Y-m-d');
}
$dfEsc = mysqli_real_escape_string($conn, $dateFrom);
$dtEsc = mysqli_real_escape_string($conn, $dateTo);
$dateFilter = "AND DATE(o.created_at) BETWEEN '$dfEsc' AND '$dtEsc'";

// ── KPI summary ───────────────────────────────────────────────────
$kpiSql = "SELECT
    COUNT(*) AS total_orders,
    COALESCE(SUM(total_price),0) AS total_revenue,
    COALESCE(AVG(total_price),0) AS avg_order,
    SUM(CASE WHEN status='delivered'  THEN 1 ELSE 0 END) AS delivered,
    SUM(CASE WHEN status='cancelled'  THEN 1 ELSE 0 END) AS cancelled,
    SUM(CASE WHEN status='pending'    THEN 1 ELSE 0 END) AS pending
FROM orders
WHERE DATE(created_at) BETWEEN '$dfEsc' AND '$dtEsc'";

$kpiRes = mysqli_query($conn, $kpiSql);
$kpi    = $kpiRes ? mysqli_fetch_assoc($kpiRes) : [];
$kpi    = $kpi ?: ['total_orders'=>0,'total_revenue'=>0,'avg_order'=>0,'delivered'=>0,'cancelled'=>0,'pending'=>0];

// ── Revenue by day ────────────────────────────────────────────────
$revByDay = mysqli_query($conn, "
    SELECT DATE(created_at) AS day, SUM(total_price) AS revenue, COUNT(*) AS orders
    FROM orders
    WHERE status != 'cancelled'
      AND DATE(created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY DATE(created_at)
    ORDER BY day ASC
");
$dayLabels = $dayRevenue = $dayOrders = [];
while ($r = mysqli_fetch_assoc($revByDay)) {
    $dayLabels[]  = date('d M', strtotime($r['day']));
    $dayRevenue[] = round($r['revenue'], 2);
    $dayOrders[]  = (int)$r['orders'];
}

// ── Top selling food items ────────────────────────────────────────
$topFood = mysqli_query($conn, "
    SELECT f.name, SUM(o.quantity) AS sold, SUM(o.total_price) AS revenue
    FROM orders o
    JOIN food f ON o.food_id = f.id
    WHERE o.status != 'cancelled'
      AND DATE(o.created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY o.food_id
    ORDER BY sold DESC
    LIMIT 8
");
$topNames = $topSold = $topRev = [];
while ($r = mysqli_fetch_assoc($topFood)) {
    $topNames[] = $r['name'];
    $topSold[]  = (int)$r['sold'];
    $topRev[]   = round($r['revenue'], 2);
}

// ── Orders by status ─────────────────────────────────────────────
$statusDist = mysqli_query($conn, "
    SELECT status, COUNT(*) AS cnt
    FROM orders
    WHERE DATE(created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY status
");
$statusLabels = $statusCounts = [];
while ($r = mysqli_fetch_assoc($statusDist)) {
    $statusLabels[] = ucfirst(str_replace('_', ' ', $r['status']));
    $statusCounts[] = (int)$r['cnt'];
}

// ── Revenue by category ───────────────────────────────────────────
$catRev = mysqli_query($conn, "
    SELECT c.name AS cat, SUM(o.total_price) AS revenue
    FROM orders o
    JOIN food f ON o.food_id = f.id
    JOIN categories c ON f.cat_id = c.cat_id
    WHERE o.status != 'cancelled'
      AND DATE(o.created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY c.cat_id
    ORDER BY revenue DESC
");
$catLabels = $catRevArr = [];
while ($r = mysqli_fetch_assoc($catRev)) {
    $catLabels[] = $r['cat'];
    $catRevArr[] = round($r['revenue'], 2);
}

// ── Recent orders ─────────────────────────────────────────────────
$recentOrders = mysqli_query($conn, "
    SELECT o.*, f.name AS food_name
    FROM orders o LEFT JOIN food f ON o.food_id = f.id
    WHERE DATE(o.created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    ORDER BY o.id DESC LIMIT 20
");

$statusBadge = [
    'pending'=>'badge-orange','confirmed'=>'badge-blue',
    'preparing'=>'badge-purple','on_the_way'=>'badge-blue',
    'delivered'=>'badge-green','cancelled'=>'badge-red',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports — Steroi Foodie</title>
  <link rel="stylesheet" href="admin.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    .charts-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px; }
    .chart-wrap  { position:relative; height:260px; }
    .kpi-grid    { display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:14px; margin-bottom:20px; }
    .kpi-card    { background:#fff; border-radius:12px; padding:20px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.05); }
    .kpi-label   { font-size:11px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:8px; }
    .kpi-value   { font-size:1.6rem; font-weight:700; color:#1e293b; line-height:1; display:block; }
    .kpi-sub     { font-size:11px; color:#94a3b8; margin-top:6px; }
    /* isolate date inputs from kpi cards */
    .filter-form input[type=date] { padding:6px 10px;border:1.5px solid #e2e8f0;border-radius:7px;font-size:12px;font-family:Inter,sans-serif;background:#fff;color:#1e293b; }
    .range-tabs  { display:flex; gap:6px; flex-wrap:wrap; }
    @media (max-width:700px) { .charts-grid { grid-template-columns:1fr; } }

    /* ── Print styles ── */
    @media print {
      /* Hide everything that isn't the report */
      .admin-sidebar, .admin-topbar, .filter-wrap,
      .btn, button, .range-tabs, .filter-form,
      #sidebarToggle { display: none !important; }

      .admin-main   { margin-left: 0 !important; }
      .admin-content{ padding: 0 !important; }
      body          { background: #fff !important; font-size: 11px; }

      /* Print header */
      .print-header { display: block !important; }

      /* KPI cards in a row */
      .kpi-grid { grid-template-columns: repeat(3, 1fr) !important; gap: 8px !important; }
      .kpi-card { padding: 10px 12px !important; box-shadow: none !important; border: 1px solid #ddd !important; }
      .kpi-value{ font-size: 1.1rem !important; }

      /* Charts side by side */
      .charts-grid { gap: 10px !important; }
      .chart-wrap  { height: 180px !important; }

      /* Table full width */
      .admin-card  { box-shadow: none !important; border: 1px solid #ddd !important; break-inside: avoid; }
      .admin-table { font-size: 10px !important; }
      .admin-table th, .admin-table td { padding: 6px 8px !important; }

      /* Page breaks */
      #ordersTable { page-break-before: always; }
    }
    .print-header { display: none; }
  </style>
</head>
<body><script>if(localStorage.getItem("sf_admin_dark")==="1")document.documentElement.classList.add("dark");</script>
<?php include 'admin_sidebar.php'; ?>

<div class="admin-main">
  <div class="admin-topbar">
    <div class="topbar-left">
      <button class="sidebar-toggle" id="sidebarToggle">
        <svg viewBox="0 0 24 24" fill="currentColor" width="20" height="20"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
      </button>
      <span class="topbar-title">Reports &amp; Analytics</span>
    </div>
    <div class="topbar-right">
      <?php
        $printUrl = 'print_report.php?range=' . urlencode($range);
        if ($custom) $printUrl .= '&from=' . urlencode($dateFrom) . '&to=' . urlencode($dateTo);
      ?>
      <a href="<?php echo $printUrl; ?>" target="_blank" class="btn btn-primary btn-sm">
        Print Report
      </a>
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg>
      </button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">

    <!-- Print header (hidden on screen, shown when printing) -->
    <div class="print-header" style="margin-bottom:20px;padding-bottom:14px;border-bottom:2px solid #f97316;">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;">
        <div>
          <div style="font-size:1.3rem;font-weight:700;color:#1e293b;">Steroi Foodie</div>
          <div style="font-size:11px;color:#64748b;margin-top:2px;">Sales Report</div>
        </div>
        <div style="text-align:right;font-size:11px;color:#64748b;">
          <div>Period: <?php echo date('d M Y', strtotime($dateFrom)); ?> — <?php echo date('d M Y', strtotime($dateTo)); ?></div>
          <div>Printed: <?php echo date('d M Y, H:i'); ?></div>
          <div>By: <?php echo htmlspecialchars($_SESSION['admin_username']); ?></div>
        </div>
      </div>
    </div>

    <!-- Date range selector -->
    <div class="filter-wrap" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
      <div class="range-tabs">
        <?php foreach (['7'=>'7 Days','30'=>'30 Days','90'=>'90 Days'] as $val=>$label): ?>
          <a href="?range=<?php echo $val; ?>" class="btn <?php echo $range===$val ? 'btn-primary' : 'btn-secondary'; ?> btn-sm">
            <?php echo $label; ?>
          </a>
        <?php endforeach; ?>
      </div>
      <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;" class="filter-form">
        <input type="hidden" name="range" value="custom">
        <input type="date" name="from" value="<?php echo $custom ? $dateFrom : ''; ?>"
               style="padding:6px 10px;border:1.5px solid #e2e8f0;border-radius:7px;font-size:12px;font-family:Inter,sans-serif;">
        <span style="color:#94a3b8;font-size:12px;">to</span>
        <input type="date" name="to" value="<?php echo $custom ? $dateTo : ''; ?>"
               style="padding:6px 10px;border:1.5px solid #e2e8f0;border-radius:7px;font-size:12px;font-family:Inter,sans-serif;">
        <button type="submit" class="btn btn-secondary btn-sm">Apply</button>
      </form>
      <span style="font-size:12px;color:#94a3b8;margin-left:auto;">
        <?php echo date('d M Y', strtotime($dateFrom)); ?> — <?php echo date('d M Y', strtotime($dateTo)); ?>
      </span>
    </div><!-- /filter-wrap -->

    <!-- KPI Cards -->
    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-value" style="color:#16a34a;">$<?php echo number_format($kpi['total_revenue'],2); ?></div>
        <div class="kpi-sub">Excluding cancelled</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Total Orders</div>
        <div class="kpi-value"><?php echo number_format($kpi['total_orders']); ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Avg Order Value</div>
        <div class="kpi-value">$<?php echo number_format($kpi['avg_order'],2); ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Delivered</div>
        <div class="kpi-value" style="color:#16a34a;"><?php echo $kpi['delivered']; ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Pending</div>
        <div class="kpi-value" style="color:#f97316;"><?php echo $kpi['pending']; ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Cancelled</div>
        <div class="kpi-value" style="color:#dc2626;"><?php echo $kpi['cancelled']; ?></div>
      </div>
    </div>

    <!-- Charts row 1 -->
    <div class="charts-grid">
      <div class="admin-card">
        <div class="card-header"><h2>Revenue Over Time</h2></div>
        <div class="card-body"><div class="chart-wrap"><canvas id="revenueChart"></canvas></div></div>
      </div>
      <div class="admin-card">
        <div class="card-header"><h2>Orders Per Day</h2></div>
        <div class="card-body"><div class="chart-wrap"><canvas id="ordersChart"></canvas></div></div>
      </div>
    </div>

    <!-- Charts row 2 -->
    <div class="charts-grid">
      <div class="admin-card">
        <div class="card-header"><h2>Top Selling Items</h2></div>
        <div class="card-body"><div class="chart-wrap"><canvas id="topFoodChart"></canvas></div></div>
      </div>
      <div class="admin-card">
        <div class="card-header"><h2>Order Status Distribution</h2></div>
        <div class="card-body"><div class="chart-wrap" style="height:220px;display:flex;align-items:center;justify-content:center;"><canvas id="statusChart"></canvas></div></div>
      </div>
    </div>

    <!-- Revenue by category -->
    <?php if (!empty($catLabels)): ?>
    <div class="admin-card" style="margin-bottom:20px;">
      <div class="card-header"><h2>Revenue by Category</h2></div>
      <div class="card-body"><div class="chart-wrap" style="height:200px;"><canvas id="catChart"></canvas></div></div>
    </div>
    <?php endif; ?>

    <!-- Recent orders table -->
    <div class="admin-card" id="ordersTable">
      <div class="card-header">
        <h2>Order Details</h2>
        <button onclick="exportCSV()" class="btn btn-secondary btn-sm">Export CSV</button>
      </div>
      <div style="overflow-x:auto;">
        <table class="admin-table">
          <thead>
            <tr><th>#</th><th>Customer</th><th>Item</th><th>Qty</th><th>Total</th><th>Status</th><th>Date</th></tr>
          </thead>
          <tbody>
          <?php while ($row = mysqli_fetch_assoc($recentOrders)):
            $bc = $statusBadge[$row['status']] ?? 'badge-gray';
          ?>
            <tr>
              <td><strong>#<?php echo $row['id']; ?></strong></td>
              <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
              <td><?php echo htmlspecialchars($row['food_name'] ?? '—'); ?></td>
              <td><?php echo $row['quantity']; ?></td>
              <td><strong>$<?php echo number_format($row['total_price'],2); ?></strong></td>
              <td><span class="badge <?php echo $bc; ?>"><?php echo ucfirst(str_replace('_',' ',$row['status'])); ?></span></td>
              <td style="font-size:12px;color:#94a3b8;"><?php echo $row['created_at'] ? date('d M Y, H:i',strtotime($row['created_at'])) : '—'; ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script>
const ORANGE = '#f97316', ORANGE2 = '#fb923c', ORANGE_BG = 'rgba(249,115,22,0.1)';
const BLUE   = '#3b82f6', GREEN = '#22c55e', RED = '#ef4444', PURPLE = '#a855f7';
const chartDefaults = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: { legend: { labels: { font: { family:'Inter',size:11 }, boxWidth:10 } } },
};

// Revenue line chart
new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: <?php echo json_encode($dayLabels); ?>,
    datasets: [{
      label: 'Revenue ($)',
      data: <?php echo json_encode($dayRevenue); ?>,
      borderColor: ORANGE, backgroundColor: ORANGE_BG,
      borderWidth: 2.5, pointRadius: 3, fill: true, tension: 0.4
    }]
  },
  options: { ...chartDefaults, scales: {
    x: { grid:{display:false}, ticks:{font:{family:'Inter',size:10}} },
    y: { ticks:{font:{family:'Inter',size:10}, callback:v=>'$'+v} }
  }}
});

// Orders bar chart
new Chart(document.getElementById('ordersChart'), {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($dayLabels); ?>,
    datasets: [{
      label: 'Orders',
      data: <?php echo json_encode($dayOrders); ?>,
      backgroundColor: ORANGE, borderRadius: 6, borderSkipped: false
    }]
  },
  options: { ...chartDefaults, scales: {
    x: { grid:{display:false}, ticks:{font:{family:'Inter',size:10}} },
    y: { ticks:{font:{family:'Inter',size:10}} }
  }}
});

// Top food horizontal bar
new Chart(document.getElementById('topFoodChart'), {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($topNames); ?>,
    datasets: [
      { label:'Units Sold', data: <?php echo json_encode($topSold); ?>, backgroundColor: ORANGE, borderRadius:5, borderSkipped:false },
    ]
  },
  options: { ...chartDefaults, indexAxis:'y', scales: {
    x: { ticks:{font:{family:'Inter',size:10}} },
    y: { ticks:{font:{family:'Inter',size:10}} }
  }}
});

// Status donut
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: <?php echo json_encode($statusLabels); ?>,
    datasets: [{
      data: <?php echo json_encode($statusCounts); ?>,
      backgroundColor: [ORANGE,BLUE,PURPLE,BLUE,GREEN,RED,'#94a3b8'],
      borderWidth: 2, borderColor: '#fff'
    }]
  },
  options: { ...chartDefaults, cutout:'65%', plugins:{legend:{position:'bottom'}} }
});

<?php if (!empty($catLabels)): ?>
// Category bar
const catChart = new Chart(document.getElementById('catChart'), {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($catLabels); ?>,
    datasets: [{
      label: 'Revenue ($)',
      data: <?php echo json_encode($catRevArr); ?>,
      backgroundColor: [ORANGE,BLUE,GREEN,PURPLE,RED],
      borderRadius: 6, borderSkipped: false
    }]
  },
  options: { ...chartDefaults, scales: {
    x:{grid:{display:false},ticks:{font:{family:'Inter',size:11}}},
    y:{ticks:{font:{family:'Inter',size:10},callback:v=>'$'+v}}
  }}
});
<?php endif; ?>

// ── Print report ─────────────────────────────────────────────────
function printReport() {
  document.querySelectorAll('canvas').forEach(canvas => {
    const img     = document.createElement('img');
    img.src       = canvas.toDataURL('image/png');
    img.style.cssText = 'width:100%;display:block;max-height:220px;object-fit:contain;';
    img.className = 'print-chart-img';
    canvas.parentNode.insertBefore(img, canvas.nextSibling);
    canvas.style.display = 'none';
  });
  window.print();
  setTimeout(() => {
    document.querySelectorAll('.print-chart-img').forEach(i => i.remove());
    document.querySelectorAll('canvas').forEach(c => c.style.display = '');
  }, 3000);
}

// ── Export CSV ────────────────────────────────────────────────────
function exportCSV() {
  const rows = [['Order #','Customer','Item','Qty','Total','Status','Date']];
  document.querySelectorAll('#ordersTable .admin-table tbody tr').forEach(tr => {
    rows.push([...tr.querySelectorAll('td')].map(td =>
      '"' + td.innerText.trim().replace(/"/g, '""') + '"'
    ));
  });
  const blob = new Blob(['\uFEFF' + rows.map(r => r.join(',')).join('\r\n')],
                        { type: 'text/csv;charset=utf-8;' });
  const a = Object.assign(document.createElement('a'), {
    href:     URL.createObjectURL(blob),
    download: 'steroi_report_<?php echo $dateFrom . '_' . $dateTo; ?>.csv'
  });
  document.body.appendChild(a); a.click(); document.body.removeChild(a);
}
</script>

</body>
</html>
