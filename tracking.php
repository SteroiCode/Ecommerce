<?php
session_start();
include('config.php');
include('lang.php');

if (!isset($_SESSION['id'])) {
    header("Location: userlogin.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$uid = (int)$_SESSION['id'];
$isKh = ($lang === 'kh');

// Accept either a group ID or a single order id
$grp      = isset($_GET['grp']) ? mysqli_real_escape_string($conn, $_GET['grp']) : null;
$singleId = isset($_GET['id'])  ? (int)$_GET['id'] : null;

// Fetch order(s)
$orders = [];
if ($grp) {
    $res = mysqli_query($conn, "
        SELECT o.*, f.name AS food_name, f.image
        FROM orders o JOIN food f ON o.food_id = f.id
        WHERE o.order_group = '$grp'
        ORDER BY o.id ASC
    ");
    while ($r = mysqli_fetch_assoc($res)) $orders[] = $r;
}
if (empty($orders) && $singleId) {
    $res = mysqli_query($conn, "
        SELECT o.*, f.name AS food_name, f.image
        FROM orders o JOIN food f ON o.food_id = f.id
        WHERE o.id = $singleId
    ");
    while ($r = mysqli_fetch_assoc($res)) $orders[] = $r;
}
if (empty($orders)) {
    die("<p style='text-align:center;padding:40px;'>Order not found.</p>");
}

$first      = $orders[0];
$status     = $first['status'];
$address    = $first['customer_address'];
$created_at = $first['created_at'];
$eta_min    = $first['estimated_delivery'] ?? 30;
$grand      = array_sum(array_column($orders, 'total_price'));

// Status steps definition
$steps = [
    'pending'     => ['icon' => '🧾', 'en' => 'Order Placed',      'kh' => 'បានបញ្ជាទិញ'],
    'confirmed'   => ['icon' => '✅', 'en' => 'Order Confirmed',    'kh' => 'បានបញ្ជាក់'],
    'preparing'   => ['icon' => '👨‍🍳','en' => 'Preparing Food',     'kh' => 'កំពុងរៀបចំ'],
    'on_the_way'  => ['icon' => '🛵', 'en' => 'On The Way',         'kh' => 'កំពុងដឹក'],
    'delivered'   => ['icon' => '🏠', 'en' => 'Delivered',          'kh' => 'បានដឹកជូន'],
];
$statusOrder = array_keys($steps);
$currentIdx  = array_search($status, $statusOrder);
if ($currentIdx === false) $currentIdx = 0;

// ETA calculation
$createdTs = $created_at ? strtotime($created_at) : time();
$etaTs     = $createdTs + ($eta_min * 60);
$remaining = max(0, $etaTs - time());
$remMin    = floor($remaining / 60);
$remSec    = $remaining % 60;

// Encode address for map link
$mapQuery  = urlencode($address . ', Phnom Penh, Cambodia');
$mapUrl    = "https://www.google.com/maps/search/?api=1&query=$mapQuery";
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="refresh" content="30"> <!-- auto-refresh every 30s -->
  <title><?php echo $isKh ? 'តាមដានការដឹក' : 'Track Delivery'; ?> – Steroi Foodie</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Battambang:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=6">
  <style>
    <?php if($isKh): ?>* { font-family: 'Battambang', sans-serif !important; }<?php endif; ?>
    body { padding-top: 62px; background: #f5f6fa; }

    .track-wrap {
      max-width: 680px;
      margin: 30px auto 60px;
      padding: 0 16px;
    }

    /* ── Top bar ── */
    .track-topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 20px;
      flex-wrap: wrap;
      gap: 10px;
    }
    .track-topbar h1 { font-size: 1.4rem; color: #222; margin: 0; }
    .track-order-id  { font-size: 13px; color: #888; }

    /* ── Status card ── */
    .track-card {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.09);
      overflow: hidden;
      margin-bottom: 16px;
    }

    .track-status-banner {
      background: linear-gradient(135deg, #1a1a2e, #16213e);
      padding: 24px;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 14px;
    }
    .tsb-left .label { font-size: 12px; opacity: 0.6; margin-bottom: 4px; letter-spacing: 0.5px; text-transform: uppercase; }
    .tsb-left .value { font-size: 1.3rem; font-weight: 700; }
    .tsb-right { text-align: right; }
    .tsb-right .eta-label { font-size: 12px; opacity: 0.6; margin-bottom: 4px; }
    .tsb-right .eta-time  { font-size: 1.5rem; font-weight: 700; color: #ff9800; font-variant-numeric: tabular-nums; }
    .tsb-right .eta-sub   { font-size: 11px; opacity: 0.5; margin-top: 2px; }

    /* ── Progress stepper ── */
    .stepper {
      padding: 28px 24px 20px;
    }
    .steps-row {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      position: relative;
    }
    /* connecting line */
    .steps-row::before {
      content: '';
      position: absolute;
      top: 20px;
      left: 20px;
      right: 20px;
      height: 3px;
      background: #eee;
      z-index: 0;
    }
    .steps-progress {
      position: absolute;
      top: 20px;
      left: 20px;
      height: 3px;
      background: linear-gradient(90deg, #ff9800, #ff6b00);
      z-index: 1;
      border-radius: 3px;
      transition: width 0.6s ease;
    }

    .step {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 8px;
      flex: 1;
      position: relative;
      z-index: 2;
    }

    .step-circle {
      width: 42px;
      height: 42px;
      border-radius: 50%;
      background: #eee;
      color: #bbb;
      font-size: 1.1rem;
      display: flex;
      align-items: center;
      justify-content: center;
      border: 3px solid #fff;
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
      transition: all 0.3s;
    }
    .step.done   .step-circle { background: #ff9800; color: #fff; box-shadow: 0 2px 10px rgba(255,152,0,0.4); }
    .step.active .step-circle { background: #fff; border: 3px solid #ff9800; color: #ff9800; box-shadow: 0 0 0 4px rgba(255,152,0,0.2); animation: pulse 1.5s infinite; }

    @keyframes pulse {
      0%,100% { box-shadow: 0 0 0 4px rgba(255,152,0,0.2); }
      50%      { box-shadow: 0 0 0 8px rgba(255,152,0,0.08); }
    }

    .step-label {
      font-size: 11px;
      text-align: center;
      color: #aaa;
      max-width: 70px;
      line-height: 1.3;
    }
    .step.done   .step-label { color: #ff9800; font-weight: 600; }
    .step.active .step-label { color: #ff6b00; font-weight: 700; }

    /* ── Delivery info ── */
    .delivery-info {
      padding: 0 24px 22px;
    }
    .info-row {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      padding: 10px 0;
      border-top: 1px solid #f5f5f5;
      font-size: 14px;
    }
    .info-row .info-icon { font-size: 1.1rem; flex-shrink: 0; margin-top: 1px; }
    .info-row .info-label { font-size: 11px; color: #aaa; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 2px; }
    .info-row .info-value { color: #333; font-weight: 500; }

    /* ── Map card ── */
    .map-card {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.09);
      overflow: hidden;
      margin-bottom: 16px;
    }
    .map-header {
      padding: 16px 20px 10px;
      font-weight: 600;
      font-size: 14px;
      color: #333;
      border-bottom: 1px solid #f0f0f0;
    }
    .map-frame {
      width: 100%;
      height: 240px;
      border: none;
      display: block;
    }
    .map-open-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 14px;
      background: #f8f9fa;
      color: #1565c0;
      font-weight: 600;
      font-size: 14px;
      text-decoration: none;
      border-top: 1px solid #eee;
      transition: background 0.2s;
    }
    .map-open-btn:hover { background: #e8f0fe; }

    /* ── Items list ── */
    .items-card {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.09);
      overflow: hidden;
      margin-bottom: 16px;
    }
    .items-header {
      padding: 16px 20px 10px;
      font-weight: 600;
      font-size: 14px;
      color: #333;
      border-bottom: 1px solid #f0f0f0;
    }
    .order-item {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 12px 20px;
      border-bottom: 1px solid #f8f8f8;
    }
    .order-item:last-child { border-bottom: none; }
    .order-item img { width: 52px; height: 52px; border-radius: 10px; object-fit: cover; flex-shrink: 0; }
    .order-item-name { flex: 1; font-size: 14px; font-weight: 500; color: #222; }
    .order-item-qty  { font-size: 13px; color: #888; }
    .order-item-price { font-size: 14px; font-weight: 700; color: #ff6b00; }
    .items-total {
      display: flex;
      justify-content: space-between;
      padding: 14px 20px;
      font-weight: 700;
      font-size: 15px;
      color: #222;
      background: #fff8ee;
    }

    /* ── Refresh note ── */
    .refresh-note {
      text-align: center;
      font-size: 12px;
      color: #bbb;
      margin-top: 10px;
    }

    @media (max-width: 500px) {
      .step-label { font-size: 9px; max-width: 52px; }
      .step-circle { width: 34px; height: 34px; font-size: 0.9rem; }
      .steps-row::before { top: 17px; }
      .steps-progress { top: 17px; }
      .track-status-banner { padding: 18px; }
    }
  </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="track-wrap">

  <div class="track-topbar">
    <h1>📍 <?php echo $isKh ? 'តាមដានការដឹក' : 'Track Your Delivery'; ?></h1>
    <span class="track-order-id">
      <?php echo $isKh ? 'លេខបញ្ជា' : 'Order'; ?>:
      <strong><?php echo htmlspecialchars($first['order_group'] ?? '#'.$first['id']); ?></strong>
    </span>
  </div>

  <!-- ── Status banner + stepper ── -->
  <div class="track-card">
    <div class="track-status-banner">
      <div class="tsb-left">
        <div class="label"><?php echo $isKh ? 'ស្ថានភាព' : 'Current Status'; ?></div>
        <div class="value">
          <?php
          $s = $steps[$status] ?? $steps['pending'];
          echo $s['icon'] . ' ' . ($isKh ? $s['kh'] : $s['en']);
          ?>
        </div>
      </div>
      <?php if ($status !== 'delivered' && $status !== 'cancelled'): ?>
      <div class="tsb-right">
        <div class="eta-label"><?php echo $isKh ? 'ពេលវេលាដែលរំពឹង' : 'Estimated Arrival'; ?></div>
        <div class="eta-time" id="etaTimer">
          <?php
          if ($remaining > 0) {
              echo str_pad($remMin,2,'0',STR_PAD_LEFT) . ':' . str_pad($remSec,2,'0',STR_PAD_LEFT);
          } else {
              echo $isKh ? 'ឆាប់ៗនេះ' : 'Any moment';
          }
          ?>
        </div>
        <div class="eta-sub"><?php echo $isKh ? 'នាទី' : 'min remaining'; ?></div>
      </div>
      <?php elseif ($status === 'delivered'): ?>
      <div class="tsb-right">
        <div class="eta-time" style="color:#4caf50">🎉</div>
        <div class="eta-sub"><?php echo $isKh ? 'បានដឹកជូនរួចហើយ!' : 'Delivered!'; ?></div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Stepper -->
    <div class="stepper">
      <div class="steps-row">
        <?php
        // progress bar width
        $pct = $currentIdx / (count($steps) - 1) * 100;
        echo "<div class='steps-progress' style='width:calc(" . $pct . "% - 40px + " . (40 * $pct/100) . "px)'></div>";

        foreach ($statusOrder as $i => $key):
            if ($key === 'cancelled') continue;
            $cls = '';
            if ($i < $currentIdx)      $cls = 'done';
            elseif ($i === $currentIdx) $cls = 'active';
            $st = $steps[$key];
        ?>
        <div class="step <?php echo $cls; ?>">
          <div class="step-circle"><?php echo $st['icon']; ?></div>
          <div class="step-label"><?php echo $isKh ? $st['kh'] : $st['en']; ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Delivery details -->
    <div class="delivery-info">
      <div class="info-row">
        <span class="info-icon">🏠</span>
        <div>
          <div class="info-label"><?php echo $isKh ? 'អាសយដ្ឋានដឹក' : 'Delivery Address'; ?></div>
          <div class="info-value"><?php echo nl2br(htmlspecialchars($address)); ?></div>
        </div>
      </div>
      <div class="info-row">
        <span class="info-icon">👤</span>
        <div>
          <div class="info-label"><?php echo $isKh ? 'អតិថិជន' : 'Customer'; ?></div>
          <div class="info-value"><?php echo htmlspecialchars($first['customer_name']); ?></div>
        </div>
      </div>
      <div class="info-row">
        <span class="info-icon">📞</span>
        <div>
          <div class="info-label"><?php echo $isKh ? 'ទូរស័ព្ទ' : 'Phone'; ?></div>
          <div class="info-value"><?php echo htmlspecialchars($first['customer_phone']); ?></div>
        </div>
      </div>
      <div class="info-row">
        <span class="info-icon">🕐</span>
        <div>
          <div class="info-label"><?php echo $isKh ? 'ពេលបញ្ជាទិញ' : 'Ordered At'; ?></div>
          <div class="info-value"><?php echo $created_at ? date('d M Y, H:i', strtotime($created_at)) : date('d M Y, H:i'); ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Map ── -->
  <div class="map-card">
    <div class="map-header">🗺️ <?php echo $isKh ? 'ទីតាំងដឹក' : 'Delivery Location'; ?></div>
    <iframe
      class="map-frame"
      loading="lazy"
      referrerpolicy="no-referrer-when-downgrade"
      src="https://www.google.com/maps?q=<?php echo urlencode($address . ', Phnom Penh, Cambodia'); ?>&output=embed">
    </iframe>
    <a class="map-open-btn" href="<?php echo $mapUrl; ?>" target="_blank" rel="noopener">
      🔍 <?php echo $isKh ? 'បើក Google Maps' : 'Open in Google Maps'; ?>
    </a>
  </div>

  <!-- ── Order items ── -->
  <div class="items-card">
    <div class="items-header">🧾 <?php echo $isKh ? 'មុខទំនិញ' : 'Your Order'; ?></div>
    <?php foreach ($orders as $item): ?>
    <div class="order-item">
      <img src="images/<?php echo htmlspecialchars($item['image']); ?>" alt="">
      <div class="order-item-name"><?php echo htmlspecialchars($item['food_name']); ?></div>
      <div class="order-item-qty">×<?php echo $item['quantity']; ?></div>
      <div class="order-item-price">$<?php echo number_format($item['total_price'],2); ?></div>
    </div>
    <?php endforeach; ?>
    <div class="items-total">
      <span><?php echo $isKh ? 'សរុប' : 'Grand Total'; ?></span>
      <span>$<?php echo number_format($grand, 2); ?></span>
    </div>
  </div>

  <p class="refresh-note">
    🔄 <?php echo $isKh ? 'ទំព័រនេះធ្វើបច្ចុប្បន្នភាពរៀងរាល់ ៣០ វិនាទី' : 'Page auto-refreshes every 30 seconds'; ?>
  </p>

</div>

<footer><?php echo $isKh ? '© ២០២៥ Steroi Foodie' : '© 2025 Steroi Foodie. All rights reserved.'; ?></footer>

<script>
// Live countdown timer
(function(){
  let remaining = <?php echo (int)$remaining; ?>;
  const el = document.getElementById('etaTimer');
  if (!el || remaining <= 0) return;
  setInterval(function(){
    if (remaining <= 0) { el.textContent = '<?php echo $isKh ? "ឆាប់ៗ" : "Any moment"; ?>'; return; }
    remaining--;
    const m = Math.floor(remaining / 60);
    const s = remaining % 60;
    el.textContent = String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
  }, 1000);
})();
</script>

</body>
</html>
