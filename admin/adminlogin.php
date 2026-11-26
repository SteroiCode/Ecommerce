<?php
session_start();
include '../config.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php"); exit;
}

$message = "";
if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    $stmt = mysqli_prepare($conn, "SELECT id, username, password, role FROM admin WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $id = 0; $username = ""; $db_password = ""; $role = "staff";
        mysqli_stmt_bind_result($stmt, $id, $username, $db_password, $role);
        mysqli_stmt_fetch($stmt);
        if ($password === $db_password) {
            $_SESSION['admin_id']       = $id;
            $_SESSION['admin_username'] = $username;
            $_SESSION['admin_role']     = $role;
            header("Location: dashboard.php"); exit;
        } else { $message = "Incorrect password."; }
    } else { $message = "No admin found with that email."; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login – Steroi Foodie</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins',sans-serif; }
    body {
      min-height: 100vh;
      background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }
    .login-wrap {
      display: flex;
      width: 100%;
      max-width: 860px;
      border-radius: 20px;
      overflow: hidden;
      box-shadow: 0 20px 60px rgba(0,0,0,0.5);
    }
    /* Left brand panel */
    .login-brand {
      flex: 1;
      background: linear-gradient(145deg, #ff9800, #ff6b00);
      padding: 48px 36px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      color: #fff;
    }
    .brand-icon { font-size: 3.5rem; margin-bottom: 16px; }
    .brand-name { font-size: 1.8rem; font-weight: 700; margin-bottom: 6px; }
    .brand-sub  { font-size: 13px; opacity: 0.8; margin-bottom: 32px; }
    .brand-features { display: flex; flex-direction: column; gap: 12px; }
    .brand-feat {
      display: flex; align-items: center; gap: 10px;
      font-size: 14px; opacity: 0.9;
    }
    .brand-feat span:first-child { font-size: 1.2rem; }

    /* Right form panel */
    .login-form {
      flex: 1;
      background: #fff;
      padding: 48px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .login-form h2 { font-size: 1.5rem; font-weight: 700; color: #1a1a2e; margin-bottom: 6px; }
    .login-form p  { font-size: 13px; color: #888; margin-bottom: 28px; }

    .form-group { margin-bottom: 18px; }
    .form-group label { display: block; font-size: 12px; font-weight: 600; color: #888; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
    .form-group input {
      width: 100%;
      padding: 12px 16px;
      border: 1.5px solid #eee;
      border-radius: 10px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.2s;
    }
    .form-group input:focus { border-color: #ff9800; }

    .btn-login {
      width: 100%;
      padding: 13px;
      background: #ff9800;
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s, box-shadow 0.2s;
      margin-top: 4px;
    }
    .btn-login:hover { background: #ff6b00; box-shadow: 0 4px 16px rgba(255,152,0,0.4); }

    .error-msg {
      background: #fdecea; color: #c62828;
      padding: 10px 14px; border-radius: 8px;
      font-size: 13px; margin-bottom: 18px;
      border-left: 4px solid #c62828;
    }

    @media (max-width: 600px) {
      .login-brand { display: none; }
      .login-form  { padding: 36px 24px; }
      .login-wrap  { max-width: 400px; }
    }
  </style>
</head>
<body>
<div class="login-wrap">
  <div class="login-brand">
    <div class="brand-icon">🍔</div>
    <div class="brand-name">Steroi Foodie</div>
    <div class="brand-sub">Restaurant Management System</div>
    <div class="brand-features">
      <div class="brand-feat"><span>📦</span><span>Manage Orders & Delivery</span></div>
      <div class="brand-feat"><span>🍕</span><span>Control Food & Menu Items</span></div>
      <div class="brand-feat"><span>👥</span><span>User Management</span></div>
      <div class="brand-feat"><span>📊</span><span>Dashboard & Analytics</span></div>
    </div>
  </div>

  <div class="login-form">
    <h2>Welcome back</h2>
    <p>Sign in to your admin account</p>
    <?php if ($message): ?>
      <div class="error-msg"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" placeholder="admin@steroi.com" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required>
      </div>
      <button type="submit" name="login" class="btn-login">Sign In</button>
    </form>
  </div>
</div>
</body>
</html>
