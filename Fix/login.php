<?php
session_start();
include 'config.php';

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        echo "Please enter both username and password!";
        exit;
    }

    $stmt = mysqli_prepare($conn, "SELECT id, username, password, role FROM users WHERE username=?");
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
        $id = 0; $username_db = ''; $hashed_password_db = ''; $role = '';
        mysqli_stmt_bind_result($stmt, $id, $username_db, $hashed_password_db, $role);
        mysqli_stmt_fetch($stmt);

        if (password_verify($password, $hashed_password_db)) {
            $_SESSION['id'] = $id;
            $_SESSION['username'] = $username_db;
            $_SESSION['role'] = $role;
            echo "Login successful!";
        } else {
            echo "Incorrect password!";
        }
    } else {
        echo "Username not found!";
    }

    mysqli_stmt_close($stmt);
}
?>


<!DOCTYPE html>
<html>
<head>
    <title>Login - Food Website</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="login-box">
    <h2>Login</h2>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <button name="login">Login</button>
    </form>
</div>
</body>
</html>
