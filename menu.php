<?php
session_start();
include('config.php');
include('lang.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu – Foodie Paradise</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { padding-top: 80px; }

        .menu-wrapper {
            width: 92%;
            max-width: 1200px;
            margin: 0 auto 60px;
        }

        /* ── Section header ── */
        .section-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 48px 0 18px;
        }

        .section-header h2 {
            font-size: 1.7rem;
            color: #222;
            margin: 0;
        }

        .section-badge {
            padding: 4px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            color: #fff;
        }
        .badge-food  { background: #ff9800; }
        .badge-drink { background: #1565c0; }

        .section-divider {
            border: none;
            border-top: 2px solid #eee;
            margin: 0 0 28px;
        }

        /* ── Cards grid ── */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 24px;
        }

        /* ── Individual card ── */
        .menu-card {
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            transition: transform 0.25s, box-shadow 0.25s;
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
        }

        .menu-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.14);
        }

        .menu-card img {
            width: 100%;
            height: 170px;
            object-fit: cover;
        }

        .menu-card-body {
            padding: 14px 16px 18px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .menu-card-body h3 {
            font-size: 1rem;
            color: #222;
            margin: 0;
        }

        .menu-card-price {
            font-size: 0.95rem;
            color: #ff6b00;
            font-weight: 600;
        }

        .menu-card-hint {
            font-size: 12px;
            color: #aaa;
            margin-top: auto;
        }

        /* Empty state */
        .empty-section {
            color: #aaa;
            font-size: 14px;
            padding: 10px 0 20px;
        }

        @media (max-width: 600px) {
            .menu-grid { grid-template-columns: repeat(2, 1fr); gap: 14px; }
        }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="menu-wrapper">

<?php
// Pull all food items with their category name
$res = mysqli_query($conn, "
    SELECT f.id, f.name, f.price, f.image, c.name AS cat_name
    FROM food f
    LEFT JOIN categories c ON f.cat_id = c.cat_id
    ORDER BY f.cat_id, f.name
");

$foods  = [];
$drinks = [];

while ($row = mysqli_fetch_assoc($res)) {
    $cat = strtolower(trim($row['cat_name'] ?? ''));
    if ($cat === 'drink' || $cat === 'drinks') {
        $drinks[] = $row;
    } else {
        $foods[] = $row;
    }
}

function renderMenuSection(array $items): void {
    if (empty($items)) {
        echo "<p class='empty-section'>No items available yet.</p>";
        return;
    }
    echo "<div class='menu-grid'>";
    foreach ($items as $row) {
        $img   = htmlspecialchars($row['image']);
        $name  = htmlspecialchars($row['name']);
        $price = number_format($row['price'], 2);
        $id    = (int)$row['id'];
        echo "
        <a class='menu-card' href='food_detail.php?id=$id'>
            <img src='images/$img' alt='$name'
                 onerror=\"this.src='images/placeholder.jpg'\">
            <div class='menu-card-body'>
                <h3>$name</h3>
                <span class='menu-card-price'>\$$price</span>
                <span class='menu-card-hint'>Tap to see details →</span>
            </div>
        </a>";
    }
    echo "</div>";
}
?>

    <!-- ── FOOD ── -->
    <div class="section-header">
        <h2>🍔 Food</h2>
        <span class="section-badge badge-food">Food</span>
    </div>
    <hr class="section-divider">
    <?php renderMenuSection($foods); ?>

    <!-- ── DRINKS ── -->
    <div class="section-header">
        <h2>🥤 Drinks</h2>
        <span class="section-badge badge-drink">Drinks</span>
    </div>
    <hr class="section-divider">
    <?php renderMenuSection($drinks); ?>

</div>

<footer>© 2025 Foodie Paradise. All rights reserved.</footer>
</body>
</html>
