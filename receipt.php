<?php
session_start();
include('config.php');
include('lang.php');

if (!isset($_GET['id'])) {
    die("No order selected.");
}

$id  = (int)$_GET['id'];
$grp = isset($_GET['grp']) ? mysqli_real_escape_string($conn, $_GET['grp']) : null;

$sql = "
    SELECT orders.*, food.name AS food_name, food.price AS food_price, food.image
    FROM orders
    JOIN food ON orders.food_id = food.id
    WHERE orders.id = ?
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) == 0) die("Order not found.");
$order = mysqli_fetch_assoc($result);
$total = $order['quantity'] * $order['food_price'];

// Pull all items in the same group if available
$groupItems = [];
$groupTotal = 0;
$trackGroup = $grp ?? $order['order_group'] ?? null;
if ($trackGroup) {
    $gs = mysqli_query($conn, "
        SELECT o.*, f.name AS food_name, f.image
        FROM orders o JOIN food f ON o.food_id = f.id
        WHERE o.order_group = '$trackGroup'
    ");
    while ($gr = mysqli_fetch_assoc($gs)) {
        $groupItems[] = $gr;
        $groupTotal  += $gr['total_price'];
    }
}
$isKh = ($lang === 'kh');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
<title><?php echo $isKh ? 'វិក្កយបត្រ' : 'Receipt'; ?> #<?php echo $order['id']; ?> – Steroi Foodie</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Battambang:wght@400;700&display=swap" rel="stylesheet">
<style>
<?php if($isKh): ?>* { font-family: 'Battambang', sans-serif !important; }<?php endif; ?>

body { font-family: 'Poppins', sans-serif; background: #f5f6fa; padding-top: 20px; margin: 0; }

.receipt-wrap {
  max-width: 480px;
  margin: 20px auto 60px;
  padding: 0 14px;
}

.receipt-card {
  background: #fff;
  border-radius: 18px;
  box-shadow: 0 6px 24px rgba(0,0,0,0.10);
  overflow: hidden;
  margin-bottom: 16px;
}

.receipt-header {
  background: linear-gradient(135deg, #ff9800, #ff6b00);
  padding: 22px 24px;
  color: #fff;
  text-align: center;
}
.receipt-header h2 { margin: 0 0 4px; font-size: 1.3rem; }
.receipt-header p  { margin: 0; font-size: 13px; opacity: 0.85; }

.receipt-body { padding: 20px 24px; }

.receipt-items { margin-bottom: 14px; }
.receipt-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 0;
  border-bottom: 1px solid #f0f0f0;
}
.receipt-item:last-child { border-bottom: none; }
.receipt-item img { width: 48px; height: 48px; border-radius: 8px; object-fit: cover; flex-shrink: 0; }
.receipt-item-name { flex: 1; font-size: 14px; font-weight: 500; color: #222; }
.receipt-item-qty  { font-size: 13px; color: #888; }
.receipt-item-price { font-size: 14px; font-weight: 600; color: #ff6b00; }

.receipt-row {
  display: flex;
  justify-content: space-between;
  font-size: 13px;
  color: #666;
  padding: 5px 0;
}
.receipt-row.total {
  font-size: 15px;
  font-weight: 700;
  color: #222;
  border-top: 2px solid #f0f0f0;
  margin-top: 8px;
  padding-top: 10px;
}
.receipt-row strong { color: #222; }

.divider { border: none; border-top: 1px dashed #ddd; margin: 14px 0; }

.btn-row {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 20px;
}
.btn-track {
  flex: 1;
  min-width: 140px;
  padding: 12px;
  background: #ff9800;
  color: #fff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  text-align: center;
  text-decoration: none;
  transition: background 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}
.btn-track:hover { background: #ff6b00; }
.btn-print {
  flex: 1;
  min-width: 120px;
  padding: 12px;
  background: #333;
  color: #fff;
  border: none;
  border-radius: 10px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s;
}
.btn-print:hover { background: #111; }

.home-link {
  display: block;
  text-align: center;
  margin-top: 14px;
  color: #ff9800;
  font-size: 14px;
  text-decoration: none;
  font-weight: 500;
}
.home-link:hover { text-decoration: underline; }

@media print {
  .btn-row, .home-link { display: none; }
  body { background: #fff; padding: 0; }
  .receipt-card { box-shadow: none; border: 1px solid #ddd; }
}
</style>
</head>
<body>
<div class="receipt-wrap">
  <div class="receipt-card">
    <div class="receipt-header">
      <h2>✅ <?php echo $isKh ? 'បញ្ជាទិញបានជោគជ័យ!' : 'Order Placed!'; ?></h2>
      <p><?php echo $isKh ? 'Steroi Foodie – ប្រព័ន្ធបញ្ជាទិញអាហារ' : 'Steroi Foodie – Food Ordering System'; ?></p>
    </div>

    <div class="receipt-body">
      <!-- Items -->
      <div class="receipt-items">
        <?php if (!empty($groupItems)): ?>
          <?php foreach ($groupItems as $gi): ?>
          <div class="receipt-item">
            <img src="images/<?php echo htmlspecialchars($gi['image']); ?>" alt="">
            <div class="receipt-item-name"><?php echo htmlspecialchars($gi['food_name']); ?></div>
            <div class="receipt-item-qty">×<?php echo $gi['quantity']; ?></div>
            <div class="receipt-item-price">$<?php echo number_format($gi['total_price'],2); ?></div>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="receipt-item">
            <img src="images/<?php echo htmlspecialchars($order['image']); ?>" alt="">
            <div class="receipt-item-name"><?php echo htmlspecialchars($order['food_name']); ?></div>
            <div class="receipt-item-qty">×<?php echo $order['quantity']; ?></div>
            <div class="receipt-item-price">$<?php echo number_format($total,2); ?></div>
          </div>
        <?php endif; ?>
      </div>

      <div class="receipt-row total">
        <span><?php echo $isKh ? 'សរុប' : 'Total'; ?></span>
        <span>$<?php echo number_format($groupTotal ?: $total, 2); ?></span>
      </div>

      <div class="divider"></div>

      <div class="receipt-row"><span><?php echo $isKh ? 'អតិថិជន' : 'Customer'; ?></span><strong><?php echo htmlspecialchars($order['customer_name']); ?></strong></div>
      <div class="receipt-row"><span><?php echo $isKh ? 'ទូរស័ព្ទ' : 'Phone'; ?></span><strong><?php echo htmlspecialchars($order['customer_phone']); ?></strong></div>
      <div class="receipt-row"><span><?php echo $isKh ? 'អាសយដ្ឋាន' : 'Address'; ?></span><strong><?php echo nl2br(htmlspecialchars($order['customer_address'])); ?></strong></div>

      <div class="divider"></div>

      <div class="receipt-row"><span><?php echo $isKh ? 'លេខបញ្ជាទិញ' : 'Order #'; ?></span><strong>#<?php echo $order['id']; ?></strong></div>
      <div class="receipt-row"><span><?php echo $isKh ? 'ថ្ងៃខែ' : 'Date'; ?></span><strong><?php echo date("d M Y, H:i"); ?></strong></div>
      <div class="receipt-row"><span><?php echo $isKh ? 'ស្ថានភាព' : 'Status'; ?></span><strong style="color:#ff9800">⏳ <?php echo $isKh ? 'កំពុងរង់ចាំ' : 'Pending'; ?></strong></div>

      <div class="btn-row">
        <a class="btn-track" href="tracking.php?grp=<?php echo urlencode($trackGroup ?? $order['id']); ?>&id=<?php echo $order['id']; ?>">
          📍 <?php echo $isKh ? 'តាមដានការដឹក' : 'Track Delivery'; ?>
        </a>
        <button class="btn-print" onclick="window.print()">
          🖨 <?php echo $isKh ? 'បោះពុម្ព' : 'Print'; ?>
        </button>
      </div>
    </div>
  </div>
  <a class="home-link" href="index.php">← <?php echo $isKh ? 'ត្រឡប់ទៅទំព័រដើម' : 'Back to Home'; ?></a>
</div>
</body>
</html>
