<?php
session_start();
include 'config.php';

$message = "";

if(isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if($password !== $confirm_password) {
        $message = "Passwords do not match!";
    } else {
        // Check for duplicate username or email
        $check = mysqli_prepare($conn, "SELECT id FROM user_register WHERE username = ? OR email = ?");
        mysqli_stmt_bind_param($check, "ss", $username, $email);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if(mysqli_stmt_num_rows($check) > 0) {
            $message = "Username or email already exists. Please choose another.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO user_register (username, email, password) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sss", $username, $email, $hashed_password);

            if(mysqli_stmt_execute($stmt)) {
                $message = "success:Registration successful! You can <a href='userlogin.php'>login</a> now.";
            } else {
                $message = "Registration failed. Please try again.";
            }
        }
        mysqli_stmt_close($check);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body {
            background: #121212;
            color: #fff;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .form-container {
            background: #1f1f1f;
            padding: 40px 30px;
            border-radius: 12px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.6);
            width: 350px;
        }
        .form-container h2 {
            text-align: center;
            margin-bottom: 25px;
            font-weight: 600;
            color: #f8f8f8;
        }
        input {
            width: 100%;
            padding: 12px 15px;
            margin: 8px 0;
            border-radius: 8px;
            border: none;
            background: #2c2c2c;
            color: #fff;
            font-size: 14px;
        }
        input::placeholder {
            color: #aaa;
        }
        button {
            width: 100%;
            padding: 12px;
            margin-top: 15px;
            border-radius: 8px;
            border: none;
            background: #4caf50;
            color: #fff;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        button:hover {
            background: #43a047;
        }
        .message {
            margin-bottom: 15px;
            padding: 10px;
            background: #d32f2f;
            color: #fff;
            border-radius: 6px;
            text-align: center;
        }
        .message.success {
            background: #2e7d32;
        }
        .message a {
            color: #fff;
            text-decoration: underline;
        }
        p {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
            color: #ccc;
        }
        p a {
            color: #4caf50;
            text-decoration: none;
        }
        p a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="form-container">
    <h2>Register</h2>
    <?php if($message): 
        $isSuccess = str_starts_with($message, 'success:');
        $displayMsg = $isSuccess ? substr($message, 8) : $message;
    ?>
        <div class="message <?php echo $isSuccess ? 'success' : ''; ?>"><?php echo $displayMsg; ?></div>
    <?php endif; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="password" name="confirm_password" placeholder="Confirm Password" required>
        <button type="submit" name="register">Register</button>
    </form>
    <p>Already have an account? <a href="userlogin.php">Login here</a></p>
</div>
</body>
</html>
