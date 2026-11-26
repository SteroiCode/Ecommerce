<?php
session_start();
include('config.php');
include('lang.php');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: menu.php");
    exit;
}

$id  = (int)$_GET['id'];
$res = mysqli_query($conn, "
    SELECT f.*, c.name AS cat_name
    FROM food f
    LEFT JOIN categories c ON f.cat_id = c.cat_id
    WHERE f.id = $id
");

if (!$res || mysqli_num_rows($res) === 0) {
    header("Location: menu.php");
    exit;
}

$food = mysqli_fetch_assoc($res);
$cat  = strtolower(trim($food['cat_name'] ?? ''));
$isDrink = ($cat === 'drink' || $cat === 'drinks');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($food['name']); ?> – Foodie Paradise</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { padding-top: 80px; background: #f5f6fa; }

        .detail-wrapper {
            width: 92%;
            max-width: 820px;
            margin: 36px auto 60px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #ff9800;
            font-weight: 500;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 24px;
        }
        .back-link:hover { text-decoration: underline; }

        /* ── Card ── */
        .detail-card {
            background: #fff;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 6px 28px rgba(0,0,0,0.10);
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        .detail-card img {
            width: 100%;
            height: 100%;
            min-height: 320px;
            object-fit: cover;
            display: block;
        }

        .detail-info {
            padding: 36px 32px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 14px;
        }

        .detail-category {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            width: fit-content;
        }
        .cat-food  { background: #ff9800; }
        .cat-drink { background: #1565c0; }

        .detail-info h1 {
            font-size: 1.8rem;
            color: #1a1a1a;
            margin: 0;
            line-height: 1.2;
        }

        .detail-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ff6b00;
        }

        .detail-desc {
            font-size: 14px;
            color: #666;
            line-height: 1.7;
        }

        /* ── Qty + Add row ── */
        .add-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 8px;
            flex-wrap: wrap;
        }

        .qty-box {
            display: flex;
            align-items: center;
            border: 2px solid #eee;
            border-radius: 10px;
            overflow: hidden;
        }

        .qty-box button {
            width: 36px;
            height: 40px;
            background: #f5f5f5;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: #333;
            transition: background 0.2s;
            padding: 0;
            border-radius: 0;
        }
        .qty-box button:hover { background: #ffe0b2; }

        .qty-box input {
            width: 48px;
            height: 40px;
            text-align: center;
            border: none;
            font-size: 1rem;
            font-weight: 600;
            color: #222;
            outline: none;
            margin: 0;
            padding: 0;
            border-radius: 0;
        }

        .btn-add {
            flex: 1;
            min-width: 160px;
            padding: 12px 20px;
            background: #ff9800;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            text-align: center;
            text-decoration: none;
            display: inline-block;
        }
        .btn-add:hover { background: #ff6b00; }

        /* ── Success toast ── */
        .toast {
            display: none;
            background: #2e7d32;
            color: #fff;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 14px;
            margin-top: 10px;
        }

        @media (max-width: 680px) {
            .detail-card { grid-template-columns: 1fr; }
            .detail-card img { min-height: 220px; height: 220px; }
            .detail-info { padding: 24px 20px; }
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="detail-wrapper">

    <a class="back-link" href="menu.php">← Back to Menu</a>

    <div class="detail-card">
        <img src="images/<?php echo htmlspecialchars($food['image']); ?>"
             alt="<?php echo htmlspecialchars($food['name']); ?>"
             onerror="this.src='images/placeholder.jpg'">

        <div class="detail-info">
            <span class="detail-category <?php echo $isDrink ? 'cat-drink' : 'cat-food'; ?>">
                <?php echo $isDrink ? '🥤 Drink' : '🍔 Food'; ?>
            </span>

            <h1><?php echo htmlspecialchars($food['name']); ?></h1>

            <div class="detail-price">$<?php echo number_format($food['price'], 2); ?></div>

            <p class="detail-desc">
                Fresh and delicious — made with quality ingredients.<br>
                Order now and enjoy fast delivery right to your door.
            </p>

            <!-- Add to Cart form -->
            <form method="GET" action="cart.php" class="add-row" id="addForm">
                <input type="hidden" name="add" value="<?php echo $id; ?>">

                <div class="qty-box">
                    <button type="button" onclick="changeQty(-1)">−</button>
                    <input type="number" id="qtyInput" name="qty" value="1" min="1" max="99" readonly>
                    <button type="button" onclick="changeQty(1)">+</button>
                </div>

                <button type="submit" class="btn-add">🛒 Add to Cart</button>
            </form>

            <div class="toast" id="toast">✅ Added to cart!</div>
        </div>
    </div>

</div>

<footer>© 2025 Foodie Paradise. All rights reserved.</footer>

<script>
function changeQty(delta) {
    const input = document.getElementById('qtyInput');
    const val = parseInt(input.value) + delta;
    if (val >= 1 && val <= 99) input.value = val;
}
</script>
</body>
</html>
