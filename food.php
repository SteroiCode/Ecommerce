<?php
session_start();
include('config.php');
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
        body { padding-top: 70px; }

        .section-title {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 40px 0 20px;
        }

        .section-title h2 {
            font-size: 1.6rem;
            color: #222;
            margin: 0;
        }

        .section-badge {
            background: #ff9800;
            color: #fff;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }

        .section-badge.drink {
            background: #1565c0;
        }

        .divider {
            border: none;
            border-top: 2px solid #eee;
            margin: 10px 0 30px;
        }

        .card-btn {
            display: inline-block;
            background: #ff9800;
            color: #fff;
            padding: 8px 18px;
            border-radius: 8px;
            margin-bottom: 15px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.2s;
        }
        .card-btn:hover { background: #ff6b00; }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="container">

    <?php
    // Fetch all categories with their items
    // cat_id=1 → food, cat_id=2 → drink, others grouped accordingly
    $sections = [
        'food'  => ['label' => '🍔 Food',   'badge' => 'food',  'ids' => []],
        'drink' => ['label' => '🥤 Drinks',  'badge' => 'drink', 'ids' => []],
    ];

    // Get all food items with their category name
    $res = mysqli_query($conn, "
        SELECT f.*, c.name AS cat_name
        FROM food f
        LEFT JOIN categories c ON f.cat_id = c.cat_id
        ORDER BY f.cat_id, f.id
    ");

    $foods  = [];
    $drinks = [];

    while ($row = mysqli_fetch_assoc($res)) {
        $cat = strtolower($row['cat_name'] ?? '');
        // Treat 'drink' category as drinks, everything else as food
        if ($cat === 'drink' || $cat === 'drinks') {
            $drinks[] = $row;
        } else {
            $foods[] = $row;
        }
    }

    // Helper to render a grid of cards
    function renderCards($items) {
        if (empty($items)) {
            echo "<p style='color:#888;margin-bottom:30px;'>No items in this category yet.</p>";
            return;
        }
        echo "<div class='grid'>";
        foreach ($items as $row) {
            $img  = htmlspecialchars($row['image']);
            $name = htmlspecialchars($row['name']);
            $id   = (int)$row['id'];
            echo "
            <div class='card'>
                <img src='images/$img' alt='$name' onerror=\"this.src='images/placeholder.jpg'\">
                <h3>$name</h3>
                <p>\${$row['price']}</p>
                <a class='card-btn' href='cart.php?add=$id'>🛒 Add to Cart</a>
            </div>";
        }
        echo "</div>";
    }
    ?>

    <!-- ── FOOD section ── -->
    <div class="section-title">
        <h2>🍔 Food</h2>
        <span class="section-badge food">Food</span>
    </div>
    <hr class="divider">
    <?php renderCards($foods); ?>

    <!-- ── DRINKS section ── -->
    <div class="section-title">
        <h2>🥤 Drinks</h2>
        <span class="section-badge drink">Drinks</span>
    </div>
    <hr class="divider">
    <?php renderCards($drinks); ?>

</div>

<footer>© 2025 Foodie Paradise. All rights reserved.</footer>
</body>
</html>
