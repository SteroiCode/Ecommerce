<?php
session_start();
include '../config.php';
if (!isset($_SESSION['admin_id'])) { header("Location: adminlogin.php"); exit; }
$adminId   = (int)$_SESSION['admin_id'];
$adminRole = $_SESSION['admin_role'] ?? 'staff';

// ── Restock / adjustment ──────────────────────────────────────────
if (isset($_POST['update_stock'])) {
    $fid    = (int)$_POST['food_id'];
    $change = (int)$_POST['change_qty'];
    $reason = in_array($_POST['reason'], ['restock','adjustment','waste']) ? $_POST['reason'] : 'adjustment';
    $note   = trim(mysqli_real_escape_string($conn, $_POST['note'] ?? ''));

    if ($change !== 0) {
        mysqli_query($conn, "UPDATE food SET stock = GREATEST(0, stock + ($change)) WHERE id = $fid");
        mysqli_query($conn, "INSERT INTO stock_log (food_id, change_qty, reason, note, admin_id)
                             VALUES ($fid, $change, '$reason', '$note', $adminId)");
    }
    // toggle availability
    if (isset($_POST['is_available'])) {
        $avail = (int)$_POST['is_available'];
        mysqli_query($conn, "UPDATE food SET is_available=$avail WHERE id=$fid");
    }
    header("Location: manage_stock.php?msg=updated"); exit;
}

// ── Set alert threshold ───────────────────────────────────────────
if (isset($_POST['set_alert'])) {
    $fid   = (int)$_POST['food_id'];
    $alert = max(1,(int)$_POST['stock_alert']);
    mysqli_query($conn, "UPDATE food SET stock_alert=$alert WHERE id=$fid");
    header("Location: manage_stock.php?msg=alert_set"); exit;
}

$msg = $_GET['msg'] ?? '';

// Fetch all food with stock info
$foods = mysqli_query($conn, "
    SELECT f.*, c.name AS cat_name
    FROM food f
    LEFT JOIN categories c ON f.cat_id = c.cat_id
    ORDER BY f.stock ASC, f.name ASC
");

// Recent stock log
$log = mysqli_query($conn, "
    SELECT sl.*, f.name AS food_name, a.username AS admin_name
    FROM stock_log sl
    LEFT JOIN food f ON sl.food_id = f.id
    LEFT JOIN admin a ON sl.admin_id = a.id
    ORDER BY sl.created_at DESC
    LIMIT 30
");

// Summary counts
$lowStock  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM food WHERE stock <= stock_alert AND stock > 0"))[0];
$outStock  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM food WHERE stock = 0"))[0];
$goodStock = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM food WHERE stock > stock_alert"))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stock Management — Steroi Foodie</title>
  <link rel="stylesheet" href="admin.css">
  <style>
    .stock-bar-wrap { background:#f1f5f9; border-radius:20px; height:6px; overflow:hidden; min-width:80px; }
    .stock-bar      { height:6px; border-radius:20px; transition:width 0.3s; }
    .stock-inline   { display:flex;align-items:center;gap:8px; }
    .modal-overlay  { display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:999;align-items:center;justify-content:center; }
    .modal-overlay.open { display:flex; }
    .modal-box { background:#fff;border-radius:16px;padding:28px;width:400px;max-width:94vw;box-shadow:0 20px 60px rgba(0,0,0,0.2); }
    .modal-box h3 { font-size:15px;font-weight:700;margin-bottom:18px;color:#1e293b; }
    .reason-tabs  { display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap; }
    .reason-tab   { padding:5px 12px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;transition:all 0.15s;background:#fff;color:#64748b; }
    .reason-tab.active { background:#f97316;border-color:#f97316;color:#fff; }
    .qty-row      { display:flex;align-items:center;gap:8px;margin-bottom:14px; }
    .qty-btn      { width:34px;height:34px;border:1.5px solid #e2e8f0;border-radius:7px;background:#f8fafc;font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;font-weight:600;color:#334155;transition:all 0.15s; }
    .qty-btn:hover { border-color:#f97316;color:#f97316;background:#fff7ed; }
    .qty-input    { width:70px;text-align:center;padding:7px;border:1.5px solid #e2e8f0;border-radius:7px;font-size:14px;font-family:Inter,sans-serif;font-weight:600; }
    .log-reason-sold { color:#dc2626;font-weight:600; }
    .log-reason-restock { color:#16a34a;font-weight:600; }
    .log-reason-adjustment { color:#1d4ed8;font-weight:600; }
    .log-reason-waste { color:#92400e;font-weight:600; }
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
      <span class="topbar-title">Stock Management</span>
    </div>
    <div class="topbar-right">
      <button id="themeTopbarBtn" class="theme-topbar-btn" title="Toggle dark/light mode"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9c0-.46-.04-.92-.1-1.36-.98 1.37-2.58 2.26-4.4 2.26-2.98 0-5.4-2.42-5.4-5.4 0-1.81.89-3.42 2.26-4.4-.44-.06-.9-.1-1.36-.1z"/></svg></button>
      <?php include 'admin_topbar_user.php'; ?>
    </div>
  </div>

  <div class="admin-content">
    <?php if ($msg === 'updated'):  ?><div class="alert alert-success">Stock updated successfully.</div><?php endif; ?>
    <?php if ($msg === 'alert_set'): ?><div class="alert alert-success">Alert threshold saved.</div><?php endif; ?>

    <!-- Summary -->
    <div class="stat-grid" style="margin-bottom:20px;">
      <div class="stat-card">
        <div class="stat-icon" style="background:#f0fdf4;">
          <svg viewBox="0 0 24 24" fill="#16a34a"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">In Stock</div>
          <div class="value" style="color:#16a34a"><?php echo $goodStock; ?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#fffbeb;">
          <svg viewBox="0 0 24 24" fill="#d97706"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">Low Stock</div>
          <div class="value" style="color:#d97706"><?php echo $lowStock; ?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:#fef2f2;">
          <svg viewBox="0 0 24 24" fill="#dc2626"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
        </div>
        <div class="stat-info">
          <div class="label">Out of Stock</div>
          <div class="value" style="color:#dc2626"><?php echo $outStock; ?></div>
        </div>
      </div>
    </div>

    <!-- Stock table -->
    <div class="admin-card" style="margin-bottom:24px;">
      <div class="card-header">
        <h2>Inventory</h2>
        <span style="font-size:12px;color:#94a3b8;">Click "Adjust" to restock or modify quantities</span>
      </div>
      <div style="overflow-x:auto;">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Item</th><th>Category</th><th>Price</th>
              <th>Stock Level</th><th>Alert At</th>
              <th>Status</th><th>Available</th><th>Adjust</th>
            </tr>
          </thead>
          <tbody>
          <?php
          $foodRows = [];
          while ($f = mysqli_fetch_assoc($foods)) $foodRows[] = $f;
          foreach ($foodRows as $f):
            $pct    = $f['stock_alert'] > 0 ? min(100, round($f['stock'] / max($f['stock_alert'] * 2, 1) * 100)) : 100;
            $pct    = min($pct, 100);
            if ($f['stock'] == 0)                     { $barColor='#dc2626'; $badgeClass='badge-red';    $badgeText='Out of Stock'; }
            elseif ($f['stock'] <= $f['stock_alert']) { $barColor='#f59e0b'; $badgeClass='badge-orange'; $badgeText='Low Stock'; }
            else                                       { $barColor='#16a34a'; $badgeClass='badge-green';  $badgeText='In Stock'; }
          ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <img src="../images/<?php echo htmlspecialchars($f['image']); ?>" alt="">
                  <strong><?php echo htmlspecialchars($f['name']); ?></strong>
                </div>
              </td>
              <td><span class="badge badge-gray"><?php echo htmlspecialchars($f['cat_name'] ?? '—'); ?></span></td>
              <td>$<?php echo number_format($f['price'],2); ?></td>
              <td>
                <div class="stock-inline">
                  <span style="font-weight:700;font-size:15px;min-width:28px;"><?php echo $f['stock']; ?></span>
                  <div class="stock-bar-wrap" style="width:90px;">
                    <div class="stock-bar" style="width:<?php echo $pct; ?>%;background:<?php echo $barColor; ?>;"></div>
                  </div>
                </div>
              </td>
              <td>
                <form method="POST" style="display:inline-flex;gap:4px;align-items:center;">
                  <input type="hidden" name="food_id" value="<?php echo $f['id']; ?>">
                  <input type="number" name="stock_alert" value="<?php echo $f['stock_alert']; ?>"
                         min="1" style="width:52px;padding:4px 6px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;font-family:Inter,sans-serif;">
                  <button type="submit" name="set_alert" class="btn btn-secondary btn-xs">Set</button>
                </form>
              </td>
              <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $badgeText; ?></span></td>
              <td>
                <form method="POST">
                  <input type="hidden" name="food_id" value="<?php echo $f['id']; ?>">
                  <input type="hidden" name="change_qty" value="0">
                  <input type="hidden" name="reason" value="adjustment">
                  <select name="is_available" onchange="this.form.submit()"
                          style="padding:4px 8px;border:1.5px solid #e2e8f0;border-radius:6px;font-size:12px;font-family:Inter,sans-serif;outline:none;">
                    <option value="1" <?php echo $f['is_available'] ? 'selected' : ''; ?>>Available</option>
                    <option value="0" <?php echo !$f['is_available'] ? 'selected' : ''; ?>>Hidden</option>
                  </select>
                  <button type="submit" name="update_stock" style="display:none;"></button>
                </form>
              </td>
              <td>
                <button class="btn btn-primary btn-sm"
                        onclick="openModal(<?php echo $f['id']; ?>,'<?php echo addslashes($f['name']); ?>',<?php echo $f['stock']; ?>)">
                  Adjust
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Stock log -->
    <div class="admin-card">
      <div class="card-header"><h2>Stock Activity Log</h2></div>
      <div style="overflow-x:auto;">
        <table class="admin-table">
          <thead>
            <tr><th>Time</th><th>Item</th><th>Change</th><th>Reason</th><th>Note</th><th>By</th></tr>
          </thead>
          <tbody>
          <?php while ($l = mysqli_fetch_assoc($log)): ?>
            <tr>
              <td style="font-size:12px;color:#94a3b8;"><?php echo date('d M, H:i', strtotime($l['created_at'])); ?></td>
              <td><?php echo htmlspecialchars($l['food_name']); ?></td>
              <td>
                <span style="font-weight:700;color:<?php echo $l['change_qty'] >= 0 ? '#16a34a' : '#dc2626'; ?>">
                  <?php echo ($l['change_qty'] >= 0 ? '+' : '') . $l['change_qty']; ?>
                </span>
              </td>
              <td><span class="log-reason-<?php echo $l['reason']; ?>"><?php echo ucfirst($l['reason']); ?></span></td>
              <td style="color:#64748b;font-size:12px;"><?php echo htmlspecialchars($l['note'] ?? '—'); ?></td>
              <td style="font-size:12px;"><?php echo htmlspecialchars($l['admin_name'] ?? '—'); ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<!-- Adjust Modal -->
<div class="modal-overlay" id="stockModal">
  <div class="modal-box">
    <h3 id="modalTitle">Adjust Stock</h3>
    <form method="POST">
      <input type="hidden" name="food_id" id="modalFoodId">

      <div style="background:#f8fafc;border-radius:8px;padding:12px;margin-bottom:16px;font-size:13px;color:#475569;">
        Current stock: <strong id="modalCurrentStock" style="color:#1e293b;font-size:15px;"></strong>
      </div>

      <div style="font-size:11px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;">Reason</div>
      <div class="reason-tabs">
        <div class="reason-tab active" data-reason="restock" onclick="setReason('restock',this)">Restock</div>
        <div class="reason-tab" data-reason="adjustment" onclick="setReason('adjustment',this)">Adjustment</div>
        <div class="reason-tab" data-reason="waste" onclick="setReason('waste',this)">Waste</div>
      </div>
      <input type="hidden" name="reason" id="modalReason" value="restock">

      <div style="font-size:11px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px;">Quantity Change</div>
      <div class="qty-row">
        <button type="button" class="qty-btn" onclick="changeQty(-10)">−10</button>
        <button type="button" class="qty-btn" onclick="changeQty(-1)">−1</button>
        <input type="number" class="qty-input" name="change_qty" id="modalQty" value="10">
        <button type="button" class="qty-btn" onclick="changeQty(1)">+1</button>
        <button type="button" class="qty-btn" onclick="changeQty(10)">+10</button>
      </div>

      <div class="form-group" style="margin-bottom:16px;">
        <label>Note (optional)</label>
        <input type="text" name="note" placeholder="e.g. Weekly restock from supplier">
      </div>

      <div style="display:flex;gap:10px;">
        <button type="submit" name="update_stock" class="btn btn-primary" style="flex:1;">Save</button>
        <button type="button" class="btn btn-secondary" style="flex:1;" onclick="closeModal()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(id, name, stock) {
  document.getElementById('modalFoodId').value = id;
  document.getElementById('modalTitle').textContent = 'Adjust: ' + name;
  document.getElementById('modalCurrentStock').textContent = stock;
  document.getElementById('modalQty').value = 10;
  document.getElementById('stockModal').classList.add('open');
}
function closeModal() {
  document.getElementById('stockModal').classList.remove('open');
}
document.getElementById('stockModal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
function changeQty(delta) {
  const inp = document.getElementById('modalQty');
  inp.value = parseInt(inp.value || 0) + delta;
}
function setReason(reason, el) {
  document.getElementById('modalReason').value = reason;
  document.querySelectorAll('.reason-tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
}
</script>
</body>
</html>
