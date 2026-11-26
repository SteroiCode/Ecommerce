<?php
session_start();
if (isset($_SESSION['id'])) {
    header("Location: index.php"); // Redirect if already logged in
    exit;
}
include 'config.php';

$message = "";

if(isset($_POST['login'])) {
    $user_input = trim($_POST['user_input']); // username or email
    $password = trim($_POST['password']);

    // Select user by username OR email
    $stmt = mysqli_prepare($conn, "SELECT id, username, password FROM user_register WHERE username = ? OR email = ?");
    mysqli_stmt_bind_param($stmt, "ss", $user_input, $user_input);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if(mysqli_stmt_num_rows($stmt) > 0){
        $id = 0;
        $username = "";
        $hashed_password = "";

        mysqli_stmt_bind_result($stmt, $id, $username, $hashed_password);
        mysqli_stmt_fetch($stmt);

        if(password_verify($password, $hashed_password)) {
            $_SESSION['id'] = $id;
            $_SESSION['username'] = $username;
            header("Location: index.php");
            exit;
        } else {
            $message = "Incorrect password!";
        }
    } else {
        $message = "No user found with that username or email!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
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
    <h2>Login</h2>
    <?php if($message) echo "<div class='message'>$message</div>"; ?>
    <form method="POST">
        <input type="text" name="user_input" placeholder="Username or Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>
    <p>Don't have an account? <a href="register.php">Register here</a></p>
</div>
</body>
</html>
