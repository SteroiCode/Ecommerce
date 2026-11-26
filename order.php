<?php
session_start();
include('config.php');

if (!isset($_SESSION['id'])) {
    $redirect_url = urlencode("order.php?id=$food_id");
    header("Location: userlogin.php?redirect=$redirect_url");
    exit;
}

$food = null;
$error = "";

// Load selected food
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $res = mysqli_query($conn, "SELECT * FROM food WHERE id = $id");
    if ($res && mysqli_num_rows($res) > 0) {
        $food = mysqli_fetch_assoc($res);
    } else {
        $error = "Food not found.";
    }
} else {
    $error = "No food selected.";
}

// Process order form
if (isset($_POST['order'])) {
    $food_id = (int)$_POST['food_id'];
    $qty = (int)$_POST['quantity'];
    $price = (float)$_POST['price'];
    $name = $_POST['customer_name'];
    $phone = $_POST['customer_phone'];
    $address = $_POST['customer_address'];
    $total = $qty * $price;

    $sql = "INSERT INTO orders (food_id, quantity, total_price, customer_name, customer_phone, customer_address)
            VALUES ($food_id, $qty, $total, '$name', '$phone', '$address')";

    if (mysqli_query($conn, $sql)) {
        $order_id = mysqli_insert_id($conn);
        header("Location: receipt.php?id=$order_id");
        exit;
    } else {
        $error = "Order failed: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Order Food</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php include('header.php'); ?>

<div class="container">
<?php if ($error): ?>
    <div class="error"><?php echo $error; ?></div>
<?php elseif ($food): ?>
    <h2>Order: <?php echo htmlspecialchars($food['name']); ?></h2>
    <div style="max-width:400px;margin:0 auto;text-align:left;">
        <img src="images/<?php echo htmlspecialchars($food['image']); ?>" alt="" style="width:100%;border-radius:8px;">
        <p><strong>Price:</strong> $<?php echo number_format($food['price'], 2); ?></p>

        <form method="POST">
            <input type="hidden" name="food_id" value="<?php echo (int)$food['id']; ?>">
            <input type="hidden" name="price" value="<?php echo htmlspecialchars($food['price']); ?>">

            <label>Quantity:</label>
            <input type="number" name="quantity" value="1" min="1"><br><br>

            <label>Name:</label>
            <input type="text" name="customer_name" required><br><br>

            <label>Phone:</label>
            <input type="text" name="customer_phone" required><br><br>

            <label>Address:</label>
            <textarea name="customer_address" rows="3" required></textarea><br><br>
            
                <!-- QR CODE IMAGE -->
            <label><strong>Scan QR To Pay:</strong></label><br>
            <img src="images/qr.jpg" alt="QR Code" style="width:200px;border:1px solid #ccc;margin-bottom:10px;"><br><br>

            <!-- FILE UPLOAD FOR PAYMENT PROOF -->
            <label>Upload Payment Screenshot:</label><br>
            <input type="file" name="payment_file" required><br><br>

            <button name="order">Confirm Order</button>
        </form>
    </div>
<?php endif; ?>
</div>

</body>
</html>
