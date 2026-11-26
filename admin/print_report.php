<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }

// ── Date range ────────────────────────────────────────────────────
$range  = $_GET['range'] ?? '30';
$custom = false;
if ($range === 'custom' && !empty($_GET['from']) && !empty($_GET['to'])) {
    $dateFrom = $_GET['from'];
    $dateTo   = $_GET['to'];
    $custom   = true;
} else {
    $days     = max(1, (int)$range);
    $dateFrom = date('Y-m-d', strtotime("-{$days} days"));
    $dateTo   = date('Y-m-d');
}
$dfEsc = mysqli_real_escape_string($conn, $dateFrom);
$dtEsc = mysqli_real_escape_string($conn, $dateTo);

// ── KPI ───────────────────────────────────────────────────────────
$kpi = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*)                                              AS total_orders,
        COALESCE(SUM(total_price), 0)                        AS total_revenue,
        COALESCE(AVG(total_price), 0)                        AS avg_order,
        SUM(CASE WHEN status='delivered'  THEN 1 ELSE 0 END) AS delivered,
        SUM(CASE WHEN status='cancelled'  THEN 1 ELSE 0 END) AS cancelled,
        SUM(CASE WHEN status='pending'    THEN 1 ELSE 0 END) AS pending
    FROM orders
    WHERE DATE(created_at) BETWEEN '$dfEsc' AND '$dtEsc'
")) ?: ['total_orders'=>0,'total_revenue'=>0,'avg_order'=>0,'delivered'=>0,'cancelled'=>0,'pending'=>0];

// ── Revenue by day ────────────────────────────────────────────────
$revByDay = mysqli_query($conn, "
    SELECT DATE(created_at) AS day, SUM(total_price) AS revenue, COUNT(*) AS orders
    FROM orders
    WHERE status != 'cancelled'
      AND DATE(created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY DATE(created_at) ORDER BY day ASC
");
$dayLabels = $dayRevenue = $dayOrders = [];
while ($r = mysqli_fetch_assoc($revByDay)) {
    $dayLabels[]  = date('d M', strtotime($r['day']));
    $dayRevenue[] = round($r['revenue'], 2);
    $dayOrders[]  = (int)$r['orders'];
}

// ── Top food ─────────────────────────────────────────────────────
$topFood = mysqli_query($conn, "
    SELECT f.name, SUM(o.quantity) AS sold, SUM(o.total_price) AS revenue
    FROM orders o JOIN food f ON o.food_id = f.id
    WHERE o.status != 'cancelled'
      AND DATE(o.created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY o.food_id ORDER BY sold DESC LIMIT 8
");
$topNames = $topSold = $topRev = [];
while ($r = mysqli_fetch_assoc($topFood)) {
    $topNames[] = $r['name'];
    $topSold[]  = (int)$r['sold'];
    $topRev[]   = round($r['revenue'], 2);
}

// ── Status distribution ───────────────────────────────────────────
$statusDist = mysqli_query($conn, "
    SELECT status, COUNT(*) AS cnt FROM orders
    WHERE DATE(created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY status
");
$statusLabels = $statusCounts = [];
while ($r = mysqli_fetch_assoc($statusDist)) {
    $statusLabels[] = ucfirst(str_replace('_', ' ', $r['status']));
    $statusCounts[] = (int)$r['cnt'];
}

// ── Category revenue ─────────────────────────────────────────────
$catRev = mysqli_query($conn, "
    SELECT c.name AS cat, SUM(o.total_price) AS revenue
    FROM orders o
    JOIN food f ON o.food_id = f.id
    JOIN categories c ON f.cat_id = c.cat_id
    WHERE o.status != 'cancelled'
      AND DATE(o.created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    GROUP BY c.cat_id ORDER BY revenue DESC
");
$catLabels = $catRevArr = [];
while ($r = mysqli_fetch_assoc($catRev)) {
    $catLabels[] = $r['cat'];
    $catRevArr[] = round($r['revenue'], 2);
}

// ── All orders in range ───────────────────────────────────────────
$allOrders = mysqli_query($conn, "
    SELECT o.*, f.name AS food_name
    FROM orders o LEFT JOIN food f ON o.food_id = f.id
    WHERE DATE(o.created_at) BETWEEN '$dfEsc' AND '$dtEsc'
    ORDER BY o.created_at DESC
");

$admin    = htmlspecialchars($_SESSION['admin_username']);
$printedAt = date('d M Y, H:i');
$periodStr = date('d M Y', strtotime($dateFrom)) . ' — ' . date('d M Y', strtotime($dateTo));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Report — <?php echo $periodStr; ?></title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    * { margin:0; padding:0; box-sizing:border-box; }
    body {
      font-family: 'Inter', sans-serif;
      font-size: 13px;
      color: #1e293b;
      background: #fff;
      padding: 32px 40px;
      max-width: 1100px;
      margin: 0 auto;
    }

    /* ── Report header ── */
    .report-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      padding-bottom: 18px;
      border-bottom: 3px solid #f97316;
      margin-bottom: 24px;
    }
    .report-logo   { font-size: 1.4rem; font-weight: 700; color: #f97316; }
    .report-title  { font-size: 11px; color: #64748b; margin-top: 3px; text-transform: uppercase; letter-spacing: 0.8px; }
    .report-meta   { text-align: right; font-size: 11px; color: #64748b; line-height: 1.8; }
    .report-meta strong { color: #1e293b; }

    /* ── Print toolbar (screen only) ── */
    .print-toolbar {
      display: flex;
      gap: 10px;
      justify-content: flex-end;
      margin-bottom: 20px;
    }
    .btn {
      padding: 8px 18px;
      border-radius: 7px;
      border: none;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      font-family: 'Inter', sans-serif;
      transition: all 0.15s;
    }
    .btn-print  { background: #f97316; color: #fff; }
    .btn-print:hover  { background: #ea580c; }
    .btn-close  { background: #f1f5f9; color: #475569; border: 1.5px solid #e2e8f0; }
    .btn-close:hover  { background: #e2e8f0; }

    /* ── KPI row ── */
    .kpi-row {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 12px;
      margin-bottom: 24px;
    }
    .kpi-box {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 14px 12px;
      text-align: center;
    }
    .kpi-box .label {
      font-size: 10px;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 6px;
    }
    .kpi-box .val {
      font-size: 1.2rem;
      font-weight: 700;
      color: #1e293b;
      line-height: 1;
    }

    /* ── Charts grid ── */
    .charts-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      margin-bottom: 20px;
    }
    .chart-box {
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      overflow: hidden;
    }
    .chart-box-title {
      padding: 10px 14px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #64748b;
      border-bottom: 1px solid #f1f5f9;
      background: #fafbfc;
    }
    .chart-box canvas { display: block; }
    .chart-pad { padding: 14px; }

    .charts-row-3 {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 16px;
      margin-bottom: 20px;
    }

    /* ── Section title ── */
    .section-title {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      color: #64748b;
      margin-bottom: 10px;
      padding-bottom: 6px;
      border-bottom: 1px solid #f1f5f9;
    }

    /* ── Orders table ── */
    .orders-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 4px;
    }
    .orders-table thead th {
      background: #f8fafc;
      padding: 8px 10px;
      text-align: left;
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #64748b;
      border-bottom: 1px solid #e2e8f0;
    }
    .orders-table tbody td {
      padding: 7px 10px;
      font-size: 12px;
      border-bottom: 1px solid #f1f5f9;
      color: #334155;
    }
    .orders-table tbody tr:last-child td { border-bottom: none; }
    .orders-table tbody tr:nth-child(even) td { background: #fafbfc; }

    .status-pill {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 20px;
      font-size: 10px;
      font-weight: 600;
    }
    .s-pending    { background:#fff7ed; color:#c2410c; }
    .s-confirmed  { background:#eff6ff; color:#1d4ed8; }
    .s-preparing  { background:#faf5ff; color:#7c3aed; }
    .s-on_the_way { background:#eff6ff; color:#1d4ed8; }
    .s-delivered  { background:#f0fdf4; color:#15803d; }
    .s-cancelled  { background:#fef2f2; color:#b91c1c; }

    /* ── Summary stats ── */
    .summary-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      margin-bottom: 20px;
    }
    .summary-table {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      overflow: hidden;
    }
    .summary-table td {
      padding: 7px 12px;
      font-size: 12px;
      border-bottom: 1px solid #f1f5f9;
    }
    .summary-table td:first-child { color: #64748b; font-weight: 500; }
    .summary-table td:last-child  { font-weight: 600; color: #1e293b; text-align: right; }
    .summary-table tr:last-child td { border-bottom: none; }

    /* ── Footer ── */
    .report-footer {
      margin-top: 28px;
      padding-top: 12px;
      border-top: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      font-size: 10px;
      color: #94a3b8;
    }

    /* ── Print media ── */
    @media print {
      .print-toolbar { display: none !important; }
      body { padding: 16px 20px; }
      .charts-row   { gap: 10px; }
      .charts-row-3 { gap: 10px; }
    }

    @media (max-width: 700px) {
      .kpi-row      { grid-template-columns: repeat(3,1fr); }
      .charts-row   { grid-template-columns: 1fr; }
      .charts-row-3 { grid-template-columns: 1fr; }
      .summary-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

  <!-- Print toolbar (screen only) -->
  <div class="print-toolbar">
    <button class="btn btn-close" onclick="window.close()">Close</button>
    <button class="btn btn-close" onclick="exportCSV()">Export CSV</button>
    <button class="btn btn-print" onclick="doPrint()">Print / Save PDF</button>
  </div>

  <!-- Report header -->
  <div class="report-header">
    <div>
      <div class="report-logo">Steroi Foodie</div>
      <div class="report-title">Sales &amp; Orders Report</div>
    </div>
    <div class="report-meta">
      <div><strong>Period:</strong> <?php echo $periodStr; ?></div>
      <div><strong>Printed:</strong> <?php echo $printedAt; ?></div>
      <div><strong>Prepared by:</strong> <?php echo $admin; ?></div>
    </div>
  </div>

  <!-- KPI summary -->
  <div class="kpi-row">
    <div class="kpi-box">
      <div class="label">Revenue</div>
      <div class="val" style="color:#16a34a;">$<?php echo number_format($kpi['total_revenue'],2); ?></div>
    </div>
    <div class="kpi-box">
      <div class="label">Orders</div>
      <div class="val"><?php echo number_format($kpi['total_orders']); ?></div>
    </div>
    <div class="kpi-box">
      <div class="label">Avg Value</div>
      <div class="val">$<?php echo number_format($kpi['avg_order'],2); ?></div>
    </div>
    <div class="kpi-box">
      <div class="label">Delivered</div>
      <div class="val" style="color:#16a34a;"><?php echo $kpi['delivered']; ?></div>
    </div>
    <div class="kpi-box">
      <div class="label">Pending</div>
      <div class="val" style="color:#f97316;"><?php echo $kpi['pending']; ?></div>
    </div>
    <div class="kpi-box">
      <div class="label">Cancelled</div>
      <div class="val" style="color:#dc2626;"><?php echo $kpi['cancelled']; ?></div>
    </div>
  </div>

  <!-- Charts row 1: Revenue + Orders per day -->
  <div class="charts-row">
    <div class="chart-box">
      <div class="chart-box-title">Revenue Over Time</div>
      <div class="chart-pad"><canvas id="revenueChart" height="160"></canvas></div>
    </div>
    <div class="chart-box">
      <div class="chart-box-title">Orders Per Day</div>
      <div class="chart-pad"><canvas id="ordersChart" height="160"></canvas></div>
    </div>
  </div>

  <!-- Charts row 2: Top items + Status + Category -->
  <div class="charts-row-3">
    <div class="chart-box">
      <div class="chart-box-title">Top Selling Items</div>
      <div class="chart-pad"><canvas id="topFoodChart" height="180"></canvas></div>
    </div>
    <div class="chart-box">
      <div class="chart-box-title">Order Status</div>
      <div class="chart-pad" style="display:flex;align-items:center;justify-content:center;">
        <canvas id="statusChart" height="180" style="max-width:200px;"></canvas>
      </div>
    </div>
    <?php if (!empty($catLabels)): ?>
    <div class="chart-box">
      <div class="chart-box-title">Revenue by Category</div>
      <div class="chart-pad"><canvas id="catChart" height="180"></canvas></div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Summary tables -->
  <div class="summary-grid">
    <div>
      <div class="section-title">Top Items by Revenue</div>
      <table class="summary-table">
        <tr><td>Item</td><td>Units Sold</td></tr>
        <?php
        foreach (array_map(null, $topNames, $topSold, $topRev) as [$name, $sold, $rev]):
        ?>
        <tr>
          <td><?php echo htmlspecialchars($name); ?></td>
          <td>$<?php echo number_format($rev,2); ?> (<?php echo $sold; ?> units)</td>
        </tr>
        <?php endforeach; ?>
      </table>
    </div>
    <div>
      <div class="section-title">Revenue by Category</div>
      <table class="summary-table">
        <?php foreach (array_map(null, $catLabels, $catRevArr) as [$cat, $rev]): ?>
        <tr>
          <td><?php echo htmlspecialchars($cat); ?></td>
          <td>$<?php echo number_format($rev,2); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($catLabels)): ?>
        <tr><td colspan="2" style="color:#94a3b8;text-align:center;">No data</td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <!-- Full orders table -->
  <div class="section-title" style="margin-top:4px;">All Orders (<?php echo $periodStr; ?>)</div>
  <table class="orders-table" id="ordersTablePrint">
    <thead>
      <tr>
        <th>#</th>
        <th>Customer</th>
        <th>Phone</th>
        <th>Item</th>
        <th>Qty</th>
        <th>Total</th>
        <th>Status</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody>
    <?php while ($row = mysqli_fetch_assoc($allOrders)): ?>
      <tr>
        <td><strong>#<?php echo $row['id']; ?></strong></td>
        <td><?php echo htmlspecialchars($row['customer_name']); ?></td>
        <td><?php echo htmlspecialchars($row['customer_phone']); ?></td>
        <td><?php echo htmlspecialchars($row['food_name'] ?? '—'); ?></td>
        <td><?php echo $row['quantity']; ?></td>
        <td><strong>$<?php echo number_format($row['total_price'],2); ?></strong></td>
        <td>
          <span class="status-pill s-<?php echo $row['status']; ?>">
            <?php echo ucfirst(str_replace('_',' ',$row['status'])); ?>
          </span>
        </td>
        <td><?php echo $row['created_at'] ? date('d M Y, H:i', strtotime($row['created_at'])) : '—'; ?></td>
      </tr>
    <?php endwhile; ?>
    </tbody>
  </table>

  <!-- Report footer -->
  <div class="report-footer">
    <span>Steroi Foodie — Confidential</span>
    <span>Generated <?php echo $printedAt; ?> by <?php echo $admin; ?></span>
  </div>

<script>
const O='#f97316', B='#3b82f6', G='#22c55e', R='#ef4444', P='#a855f7';
const base = {
  responsive: true,
  maintainAspectRatio: false,
  plugins:{ legend:{ labels:{ font:{family:'Inter',size:10}, boxWidth:9 } } }
};

new Chart(document.getElementById('revenueChart'),{
  type:'line',
  data:{
    labels: <?php echo json_encode($dayLabels); ?>,
    datasets:[{ label:'Revenue ($)',
      data:<?php echo json_encode($dayRevenue); ?>,
      borderColor:O, backgroundColor:'rgba(249,115,22,0.08)',
      borderWidth:2, pointRadius:2, fill:true, tension:0.4 }]
  },
  options:{...base, scales:{
    x:{grid:{display:false}, ticks:{font:{family:'Inter',size:9}}},
    y:{ticks:{font:{family:'Inter',size:9}, callback:v=>'$'+v}}
  }}
});

new Chart(document.getElementById('ordersChart'),{
  type:'bar',
  data:{
    labels:<?php echo json_encode($dayLabels); ?>,
    datasets:[{ label:'Orders',
      data:<?php echo json_encode($dayOrders); ?>,
      backgroundColor:O, borderRadius:4, borderSkipped:false }]
  },
  options:{...base, scales:{
    x:{grid:{display:false}, ticks:{font:{family:'Inter',size:9}}},
    y:{ticks:{font:{family:'Inter',size:9}}}
  }}
});

new Chart(document.getElementById('topFoodChart'),{
  type:'bar',
  data:{
    labels:<?php echo json_encode($topNames); ?>,
    datasets:[{ label:'Units Sold',
      data:<?php echo json_encode($topSold); ?>,
      backgroundColor:O, borderRadius:4, borderSkipped:false }]
  },
  options:{...base, indexAxis:'y', scales:{
    x:{ticks:{font:{family:'Inter',size:9}}},
    y:{ticks:{font:{family:'Inter',size:9}}}
  }}
});

new Chart(document.getElementById('statusChart'),{
  type:'doughnut',
  data:{
    labels:<?php echo json_encode($statusLabels); ?>,
    datasets:[{ data:<?php echo json_encode($statusCounts); ?>,
      backgroundColor:[O,B,P,B,G,R,'#94a3b8'],
      borderWidth:2, borderColor:'#fff' }]
  },
  options:{...base, cutout:'60%',
    plugins:{legend:{position:'bottom', labels:{font:{family:'Inter',size:9}, boxWidth:8}}}}
});

<?php if (!empty($catLabels)): ?>
new Chart(document.getElementById('catChart'),{
  type:'bar',
  data:{
    labels:<?php echo json_encode($catLabels); ?>,
    datasets:[{ label:'Revenue ($)',
      data:<?php echo json_encode($catRevArr); ?>,
      backgroundColor:[O,B,G,P,R],
      borderRadius:4, borderSkipped:false }]
  },
  options:{...base, scales:{
    x:{grid:{display:false}, ticks:{font:{family:'Inter',size:9}}},
    y:{ticks:{font:{family:'Inter',size:9}, callback:v=>'$'+v}}
  }}
});
<?php endif; ?>

// ── Print: convert canvases to images first ───────────────────────
function doPrint() {
  document.querySelectorAll('canvas').forEach(canvas => {
    const img = document.createElement('img');
    img.src   = canvas.toDataURL('image/png');
    img.style.cssText = 'width:100%;display:block;';
    img.className = 'pci';
    canvas.parentNode.insertBefore(img, canvas.nextSibling);
    canvas.style.display = 'none';
  });
  window.print();
  setTimeout(() => {
    document.querySelectorAll('.pci').forEach(i => i.remove());
    document.querySelectorAll('canvas').forEach(c => c.style.display = '');
  }, 3000);
}

// ── CSV export ────────────────────────────────────────────────────
function exportCSV() {
  const rows = [['Order #','Customer','Phone','Item','Qty','Total','Status','Date']];
  document.querySelectorAll('#ordersTablePrint tbody tr').forEach(tr => {
    rows.push([...tr.querySelectorAll('td')].map(td =>
      '"' + td.innerText.trim().replace(/"/g,'""') + '"'
    ));
  });
  const blob = new Blob(['\uFEFF' + rows.map(r=>r.join(',')).join('\r\n')],
                        {type:'text/csv;charset=utf-8;'});
  const a = Object.assign(document.createElement('a'), {
    href:     URL.createObjectURL(blob),
    download: 'report_<?php echo $dateFrom . '_' . $dateTo; ?>.csv'
  });
  document.body.appendChild(a); a.click(); document.body.removeChild(a);
}
</script>
</body>
</html>
