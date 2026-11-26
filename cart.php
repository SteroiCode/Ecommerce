<?php
session_start();
include('config.php');
include('lang.php');

if (!isset($_SESSION['id'])) {
    header("Location: userlogin.php?redirect=" . urlencode("cart.php"));
    exit;
}

// ── Add item to cart ──────────────────────────────────────────────
if (isset($_GET['add']) && is_numeric($_GET['add'])) {
    $add_id  = (int)$_GET['add'];
    $add_qty = (isset($_GET['qty']) && is_numeric($_GET['qty'])) ? max(1, (int)$_GET['qty']) : 1;
    $res = mysqli_query($conn, "SELECT * FROM food WHERE id = $add_id");
    if ($res && mysqli_num_rows($res) > 0) {
        $item = mysqli_fetch_assoc($res);
        if (isset($_SESSION['cart'][$add_id])) {
            $_SESSION['cart'][$add_id]['qty'] += $add_qty;
        } else {
            $_SESSION['cart'][$add_id] = [
                'id'    => $item['id'],
                'name'  => $item['name'],
                'price' => $item['price'],
                'image' => $item['image'],
                'qty'   => $add_qty
            ];
        }
    }
    header("Location: cart.php");
    exit;
}

// ── Remove item from cart ─────────────────────────────────────────
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $rem_id = (int)$_GET['remove'];
    unset($_SESSION['cart'][$rem_id]);
    header("Location: cart.php");
    exit;
}

// ── Update quantity ───────────────────────────────────────────────
if (isset($_POST['update_cart'])) {
    foreach ($_POST['qty'] as $item_id => $qty) {
        $item_id = (int)$item_id;
        $qty     = (int)$qty;
        if ($qty <= 0) {
            unset($_SESSION['cart'][$item_id]);
        } elseif (isset($_SESSION['cart'][$item_id])) {
            $_SESSION['cart'][$item_id]['qty'] = $qty;
        }
    }
    header("Location: cart.php");
    exit;
}

// ── Place order (checkout) ────────────────────────────────────────
if (isset($_POST['checkout'])) {
    $name    = trim(mysqli_real_escape_string($conn, $_POST['customer_name']));
    $phone   = trim(mysqli_real_escape_string($conn, $_POST['customer_phone']));
    $address = trim(mysqli_real_escape_string($conn, $_POST['customer_address']));
    $uid     = (int)$_SESSION['id'];

    if (!empty($_SESSION['cart']) && $name && $phone && $address) {
        // Unique group ID ties all items in this checkout together
        $order_group = 'ORD-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $last_id = 0;
        foreach ($_SESSION['cart'] as $item) {
            $fid   = (int)$item['id'];
            $qty   = (int)$item['qty'];
            $total = round($qty * $item['price'], 2);
            $sql   = "INSERT INTO orders (user_id, order_group, food_id, quantity, total_price, customer_name, customer_phone, customer_address, status)
                      VALUES ($uid, '$order_group', $fid, $qty, $total, '$name', '$phone', '$address', 'pending')";
            if (mysqli_query($conn, $sql)) {
                $last_id = mysqli_insert_id($conn);
            }
        }
        $_SESSION['cart'] = [];
        // Pass order_group so tracking page can show all items
        header("Location: receipt.php?id=$last_id&grp=" . urlencode($order_group));
        exit;
    }
}

// ── Cart totals ───────────────────────────────────────────────────
$cart      = $_SESSION['cart'] ?? [];
$grand_total = 0;
foreach ($cart as $item) {
    $grand_total += $item['price'] * $item['qty'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart – Foodie Paradise</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { padding-top: 70px; }

        .cart-wrapper {
            width: 92%;
            max-width: 900px;
            margin: 30px auto;
        }

        .cart-wrapper h2 {
            font-size: 1.8rem;
            margin-bottom: 25px;
            color: #222;
        }

        /* ── Cart table ── */
        .cart-table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        }

        .cart-table thead {
            background: #ff9800;
            color: #fff;
        }

        .cart-table th, .cart-table td {
            padding: 14px 16px;
            text-align: center;
            font-size: 14px;
        }

        .cart-table tbody tr:nth-child(even) { background: #fafafa; }
        .cart-table tbody tr:hover           { background: #fff8ee; }

        .cart-table img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .cart-table input[type="number"] {
            width: 65px;
            padding: 6px 8px;
            border: 1px solid #ddd;
            border-radius: 6px;
            text-align: center;
            font-size: 14px;
            margin-bottom: 0;
        }

        .btn-remove {
            background: #e53935;
            color: #fff;
            border: none;
            padding: 6px 14px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            transition: background 0.2s;
        }
        .btn-remove:hover { background: #b71c1c; }

        .btn-update {
            background: #1565c0;
            color: #fff;
            border: none;
            padding: 10px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.2s;
            margin-top: 16px;
        }
        .btn-update:hover { background: #0d47a1; }

        /* ── Empty cart ── */
        .empty-cart {
            text-align: center;
            padding: 60px 20px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.07);
        }
        .empty-cart .icon { font-size: 4rem; margin-bottom: 15px; }
        .empty-cart p { color: #888; font-size: 1rem; margin-bottom: 20px; }
        .empty-cart a {
            background: #ff9800;
            color: #fff;
            padding: 10px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.2s;
        }
        .empty-cart a:hover { background: #ff6b00; }

        /* ── Summary + checkout panel ── */
        .checkout-panel {
            margin-top: 30px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
            padding: 28px 30px;
        }

        .checkout-panel h3 {
            margin-bottom: 18px;
            font-size: 1.2rem;
            color: #333;
            border-bottom: 2px solid #ff9800;
            padding-bottom: 8px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 22px;
            color: #222;
        }
        .total-row span:last-child { color: #ff6b00; }

        .checkout-form .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        .checkout-form label {
            font-weight: 500;
            font-size: 13px;
            color: #555;
            margin-bottom: 4px;
        }

        .checkout-form input,
        .checkout-form textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
            margin-bottom: 0;
        }
        .checkout-form input:focus,
        .checkout-form textarea:focus { border-color: #ff9800; }

        .checkout-form .addr-group {
            grid-column: 1 / -1;
        }

        .qr-section {
            margin: 20px 0;
            text-align: center;
        }
        .qr-section img {
            width: 160px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .qr-section p { font-size: 13px; color: #666; margin-top: 6px; }

        .btn-checkout {
            width: 100%;
            padding: 14px;
            margin-top: 20px;
            background: #ff9800;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-checkout:hover { background: #ff6b00; }

        /* ── Keep shopping link ── */
        .keep-shopping {
            display: inline-block;
            margin-top: 18px;
            color: #ff9800;
            font-weight: 500;
            text-decoration: none;
            font-size: 14px;
        }
        .keep-shopping:hover { text-decoration: underline; }
    </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="cart-wrapper">
    <h2>🛒 My Cart</h2>

    <?php if (empty($cart)): ?>
        <div class="empty-cart">
            <div class="icon">🛒</div>
            <p>Your cart is empty. Add some delicious items!</p>
            <a href="food.php">Browse Menu</a>
        </div>

    <?php else: ?>

        <!-- ── Item list (with update qty) ── -->
        <form method="POST">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Item</th>
                        <th>Price</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th>Remove</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart as $id => $item): ?>
                        <tr>
                            <td><img src="images/<?php echo htmlspecialchars($item['image']); ?>" alt=""></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td>
                                <input type="number" name="qty[<?php echo (int)$id; ?>]"
                                       value="<?php echo (int)$item['qty']; ?>" min="1" max="99">
                            </td>
                            <td>$<?php echo number_format($item['price'] * $item['qty'], 2); ?></td>
                            <td>
                                <a href="cart.php?remove=<?php echo (int)$id; ?>">
                                    <button type="button" class="btn-remove">✕ Remove</button>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <button type="submit" name="update_cart" class="btn-update">↻ Update Cart</button>
        </form>

        <a href="food.php" class="keep-shopping">← Keep Shopping</a>

        <!-- ── Checkout panel ── -->
        <div class="checkout-panel">
            <h3>Order Summary</h3>
            <div class="total-row">
                <span>Grand Total (<?php echo count($cart); ?> item<?php echo count($cart) > 1 ? 's' : ''; ?>)</span>
                <span>$<?php echo number_format($grand_total, 2); ?></span>
            </div>

            <form method="POST" class="checkout-form">
                <h3>Delivery Details</h3>
                <div class="form-row">
                    <div>
                        <label>Full Name</label>
                        <input type="text" name="customer_name" placeholder="Your name" required>
                    </div>
                    <div>
                        <label>Phone Number</label>
                        <input type="text" name="customer_phone" placeholder="012 345 678" required>
                    </div>
                    <div class="addr-group">
                        <label>Delivery Address</label>
                        <textarea name="customer_address" rows="3" placeholder="Street, City…" required></textarea>
                    </div>
                </div>

                <div class="qr-section">
                    <p><strong>Scan QR to Pay:</strong></p>
                    <img src="images/qr.jpg" alt="QR Code">
                    <p>Upload your payment screenshot below</p>
                    <input type="file" name="payment_file" accept="image/*" style="margin-top:8px;">
                </div>

                <button type="submit" name="checkout" class="btn-checkout">
                    ✅ Place Order — $<?php echo number_format($grand_total, 2); ?>
                </button>
            </form>
        </div>

    <?php endif; ?>
</div>

<footer>© 2025 Foodie Paradise. All rights reserved.</footer>
</body>
</html>
