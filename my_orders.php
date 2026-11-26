<?php
session_start();
include('config.php');
include('lang.php');

if (!isset($_SESSION['id'])) {
    header("Location: userlogin.php"); exit;
}

$uid  = (int)$_SESSION['id'];
$isKh = ($lang === 'kh');

// Get distinct order groups (or single orders) for this user
$res = mysqli_query($conn, "
    SELECT
        o.order_group,
        MIN(o.id)          AS first_id,
        MIN(o.created_at)  AS created_at,
        o.status,
        o.customer_name,
        o.customer_address,
        SUM(o.total_price) AS grand_total,
        COUNT(*)           AS item_count
    FROM orders o
    WHERE o.user_id = $uid
    GROUP BY COALESCE(o.order_group, o.id), o.status, o.customer_name, o.customer_address
    ORDER BY MIN(o.created_at) DESC
");

$statusMeta = [
    'pending'    => ['color'=>'#ff9800','bg'=>'#fff8ee','en'=>'Pending',   'kh'=>'រង់ចាំ'],
    'confirmed'  => ['color'=>'#1565c0','bg'=>'#e8f0fe','en'=>'Confirmed', 'kh'=>'បានបញ្ជាក់'],
    'preparing'  => ['color'=>'#6a1b9a','bg'=>'#f3e5f5','en'=>'Preparing', 'kh'=>'កំពុងរៀបចំ'],
    'on_the_way' => ['color'=>'#00897b','bg'=>'#e0f2f1','en'=>'On The Way','kh'=>'កំពុងដឹក'],
    'delivered'  => ['color'=>'#2e7d32','bg'=>'#e8f5e9','en'=>'Delivered', 'kh'=>'ដឹកជូនរួច'],
    'cancelled'  => ['color'=>'#c62828','bg'=>'#fdecea','en'=>'Cancelled', 'kh'=>'បានបោះបង់'],
];
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $isKh ? 'ការបញ្ជាទិញរបស់ខ្ញុំ' : 'My Orders'; ?> – Steroi Foodie</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Battambang:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=6">
  <style>
    <?php if($isKh): ?>* { font-family: 'Battambang', sans-serif !important; }<?php endif; ?>
    body { padding-top: 62px; background: #f5f6fa; }

    .orders-wrap { max-width: 700px; margin: 32px auto 60px; padding: 0 16px; }
    .orders-wrap h1 { font-size: 1.5rem; color: #222; margin-bottom: 22px; }

    .order-card {
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 3px 16px rgba(0,0,0,0.08);
      padding: 18px 20px;
      margin-bottom: 14px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .oc-left { flex: 1; min-width: 180px; }
    .oc-id   { font-size: 13px; color: #aaa; margin-bottom: 4px; }
    .oc-name { font-size: 15px; font-weight: 600; color: #222; margin-bottom: 4px; }
    .oc-meta { font-size: 12px; color: #888; }
    .oc-total { font-size: 1.1rem; font-weight: 700; color: #ff6b00; white-space: nowrap; }

    .oc-right { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; }

    .status-pill {
      display: inline-block;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
    }

    .btn-track-sm {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 7px 16px;
      background: #ff9800;
      color: #fff;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      transition: background 0.2s;
      white-space: nowrap;
    }
    .btn-track-sm:hover { background: #ff6b00; }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 3px 16px rgba(0,0,0,0.07);
    }
    .empty-state .icon { font-size: 3.5rem; margin-bottom: 14px; }
    .empty-state p { color: #888; margin-bottom: 18px; }
    .empty-state a {
      background: #ff9800; color: #fff; padding: 10px 24px;
      border-radius: 8px; text-decoration: none; font-weight: 600;
    }
  </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="orders-wrap">
  <h1>📦 <?php echo $isKh ? 'ការបញ្ជាទិញរបស់ខ្ញុំ' : 'My Orders'; ?></h1>

  <?php if (!$res || mysqli_num_rows($res) === 0): ?>
    <div class="empty-state">
      <div class="icon">🛒</div>
      <p><?php echo $isKh ? 'អ្នកមិនទាន់មានការបញ្ជាទិញ។' : "You haven't placed any orders yet."; ?></p>
      <a href="menu.php"><?php echo $isKh ? 'ចូលទស្សនាមុខម្ហូប' : 'Browse Menu'; ?></a>
    </div>
  <?php else: ?>
    <?php while ($row = mysqli_fetch_assoc($res)):
      $sm    = $statusMeta[$row['status']] ?? $statusMeta['pending'];
      $grpId = $row['order_group'] ?? $row['first_id'];
      $date  = $row['created_at'] ? date('d M Y, H:i', strtotime($row['created_at'])) : '—';
    ?>
    <div class="order-card">
      <div class="oc-left">
        <div class="oc-id"><?php echo htmlspecialchars($grpId); ?></div>
        <div class="oc-name"><?php echo htmlspecialchars($row['customer_name']); ?></div>
        <div class="oc-meta">
          <?php echo $date; ?> &nbsp;·&nbsp;
          <?php echo $row['item_count']; ?> <?php echo $isKh ? 'មុខ' : 'item(s)'; ?>
        </div>
      </div>

      <div class="oc-total">$<?php echo number_format($row['grand_total'], 2); ?></div>

      <div class="oc-right">
        <span class="status-pill" style="color:<?php echo $sm['color']; ?>;background:<?php echo $sm['bg']; ?>">
          <?php echo $isKh ? $sm['kh'] : $sm['en']; ?>
        </span>
        <?php if ($row['status'] !== 'cancelled'): ?>
        <a class="btn-track-sm"
           href="tracking.php?grp=<?php echo urlencode($grpId); ?>&id=<?php echo $row['first_id']; ?>">
          📍 <?php echo $isKh ? 'តាមដាន' : 'Track'; ?>
        </a>
        <?php endif; ?>
      </div>
    </div>
    <?php endwhile; ?>
  <?php endif; ?>
</div>

<footer><?php echo $isKh ? '© ២០២៥ Steroi Foodie' : '© 2025 Steroi Foodie. All rights reserved.'; ?></footer>
</body>
</html>
