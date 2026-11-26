<?php
session_start();
include('config.php');
include('lang.php');

if (!isset($_SESSION['id'])) {
    header("Location: userlogin.php");
    exit;
}

$uid     = (int)$_SESSION['id'];
$success = '';
$error   = '';
$isKh    = ($lang === 'kh');

// ── Fetch current user data ───────────────────────────────────────
$res  = mysqli_query($conn, "SELECT * FROM user_register WHERE id = $uid");
$user = mysqli_fetch_assoc($res);

// ── Handle form submit ────────────────────────────────────────────
if (isset($_POST['update_profile'])) {
    $full_name = trim(mysqli_real_escape_string($conn, $_POST['full_name']));
    $phone     = trim(mysqli_real_escape_string($conn, $_POST['phone']));
    $email     = trim(mysqli_real_escape_string($conn, $_POST['email']));
    $avatarVal = $user['avatar']; // keep existing unless new upload

    // Handle avatar upload
    if (!empty($_FILES['avatar']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (!in_array($ext, $allowed)) {
            $error = $isKh ? 'ប្រភេទឯកសាររូបភាពមិនត្រឹមត្រូវ។' : 'Invalid image type. Use JPG, PNG, or WEBP.';
        } elseif ($_FILES['avatar']['size'] > 2 * 1024 * 1024) {
            $error = $isKh ? 'រូបភាពធំពេក (អតិបរមា 2MB)។' : 'Image too large (max 2MB).';
        } else {
            $newName  = $uid . '_' . time() . '.' . $ext;
            $dest     = __DIR__ . '/uploads/avatars/' . $newName;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) {
                // delete old avatar file
                if ($user['avatar'] && file_exists(__DIR__ . '/uploads/avatars/' . $user['avatar'])) {
                    unlink(__DIR__ . '/uploads/avatars/' . $user['avatar']);
                }
                $avatarVal = $newName;
            } else {
                $error = $isKh ? 'បញ្ហាក្នុងការផ្ទុករូបភាព។' : 'Failed to upload image.';
            }
        }
    }

    // Check email uniqueness (not taken by another user)
    $emailCheck = mysqli_query($conn, "SELECT id FROM user_register WHERE email='$email' AND id != $uid");
    if (mysqli_num_rows($emailCheck) > 0) {
        $error = $isKh ? 'អ៊ីមែលនេះត្រូវបានប្រើហើយ។' : 'That email is already in use.';
    }

    if (!$error) {
        mysqli_query($conn, "UPDATE user_register SET
            full_name='$full_name', phone='$phone', email='$email', avatar='$avatarVal'
            WHERE id=$uid");
        $success = $isKh ? 'ព័ត៌មានត្រូវបានរក្សាទុក!' : 'Profile updated successfully!';
        // Re-fetch
        $res  = mysqli_query($conn, "SELECT * FROM user_register WHERE id = $uid");
        $user = mysqli_fetch_assoc($res);
    }
}

// ── Handle password change ────────────────────────────────────────
$pwSuccess = '';
$pwError   = '';
if (isset($_POST['change_password'])) {
    $cur  = $_POST['current_password'];
    $new  = $_POST['new_password'];
    $conf = $_POST['confirm_password'];

    if (!password_verify($cur, $user['password'])) {
        $pwError = $isKh ? 'លេខសម្ងាត់បច្ចុប្បន្នមិនត្រឹមត្រូវ។' : 'Current password is incorrect.';
    } elseif (strlen($new) < 6) {
        $pwError = $isKh ? 'លេខសម្ងាត់ថ្មីត្រូវមានយ៉ាងតិច ៦ តួអក្សរ។' : 'New password must be at least 6 characters.';
    } elseif ($new !== $conf) {
        $pwError = $isKh ? 'លេខសម្ងាត់ថ្មីមិនដូចគ្នា។' : 'Passwords do not match.';
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        mysqli_query($conn, "UPDATE user_register SET password='$hashed' WHERE id=$uid");
        $pwSuccess = $isKh ? 'លេខសម្ងាត់ត្រូវបានផ្លាស់ប្តូរ!' : 'Password changed successfully!';
    }
}

$avatarSrc = (!empty($user['avatar']) && file_exists(__DIR__ . '/uploads/avatars/' . $user['avatar']))
    ? 'uploads/avatars/' . htmlspecialchars($user['avatar'])
    : null;
$initials = strtoupper(substr($user['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $isKh ? 'គណនីរបស់ខ្ញុំ' : 'My Profile'; ?> – Steroi Foodie</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&family=Battambang:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=6">
  <style>
    body { padding-top: 62px; background: #f5f6fa; }
    <?php if($isKh): ?>
    * { font-family: 'Battambang', sans-serif !important; }
    <?php endif; ?>

    .profile-wrap {
      max-width: 760px;
      margin: 36px auto 60px;
      padding: 0 16px;
    }

    .profile-wrap h1 {
      font-size: 1.5rem;
      margin-bottom: 24px;
      color: #222;
    }

    /* ── Avatar card ── */
    .avatar-card {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 4px 18px rgba(0,0,0,0.08);
      padding: 28px 24px;
      display: flex;
      align-items: center;
      gap: 24px;
      margin-bottom: 24px;
      flex-wrap: wrap;
    }

    .avatar-preview {
      width: 90px;
      height: 90px;
      border-radius: 50%;
      background: #ff9800;
      color: #fff;
      font-size: 2rem;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      flex-shrink: 0;
      border: 3px solid #ff9800;
    }
    .avatar-preview img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .avatar-info h2 {
      font-size: 1.2rem;
      color: #222;
      margin-bottom: 4px;
    }
    .avatar-info p {
      color: #888;
      font-size: 13px;
      margin-bottom: 12px;
    }

    .avatar-upload-label {
      display: inline-block;
      background: #ff9800;
      color: #fff;
      padding: 8px 18px;
      border-radius: 8px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
    }
    .avatar-upload-label:hover { background: #ff6b00; }
    .avatar-upload-label input { display: none; }

    /* ── Form cards ── */
    .form-card {
      background: #fff;
      border-radius: 18px;
      box-shadow: 0 4px 18px rgba(0,0,0,0.08);
      padding: 28px 28px;
      margin-bottom: 20px;
    }

    .form-card h3 {
      font-size: 1rem;
      font-weight: 600;
      color: #333;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #f0f0f0;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .form-group.full { grid-column: 1 / -1; }

    .form-group label {
      font-size: 12px;
      font-weight: 600;
      color: #888;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 0;
    }

    .form-group input {
      width: 100%;
      padding: 11px 14px;
      border: 1.5px solid #e8e8e8;
      border-radius: 10px;
      font-size: 14px;
      color: #333;
      outline: none;
      transition: border-color 0.2s;
      margin-bottom: 0;
    }

    .form-group input:focus { border-color: #ff9800; }

    .form-group input[readonly] {
      background: #fafafa;
      color: #aaa;
      cursor: not-allowed;
    }

    .btn-save {
      display: inline-block;
      margin-top: 20px;
      background: #ff9800;
      color: #fff;
      border: none;
      padding: 12px 30px;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.2s;
    }
    .btn-save:hover { background: #ff6b00; }

    /* Alerts */
    .alert {
      padding: 12px 16px;
      border-radius: 10px;
      font-size: 13px;
      margin-bottom: 16px;
      font-weight: 500;
    }
    .alert-success { background: #e8f5e9; color: #2e7d32; }
    .alert-error   { background: #fdecea; color: #c62828; }

    @media (max-width: 540px) {
      .form-row { grid-template-columns: 1fr; }
      .avatar-card { gap: 16px; }
      .form-card { padding: 20px 16px; }
    }
  </style>
</head>
<body>
<?php include('header.php'); ?>

<div class="profile-wrap">
  <h1>👤 <?php echo $isKh ? 'គណនីរបស់ខ្ញុំ' : 'My Profile'; ?></h1>

  <!-- ── Avatar + name banner ── -->
  <form method="POST" enctype="multipart/form-data">
    <div class="avatar-card">
      <div class="avatar-preview" id="avatarPreview">
        <?php if ($avatarSrc): ?>
          <img src="<?php echo $avatarSrc; ?>" id="avatarImg" alt="">
        <?php else: ?>
          <span id="avatarInitial"><?php echo $initials; ?></span>
        <?php endif; ?>
      </div>
      <div class="avatar-info">
        <h2><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h2>
        <p><?php echo htmlspecialchars($user['email']); ?></p>
        <label class="avatar-upload-label">
          📷 <?php echo $isKh ? 'ផ្លាស់ប្តូររូបភាព' : 'Change Photo'; ?>
          <input type="file" name="avatar" accept="image/*" onchange="previewAvatar(this)">
        </label>
      </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success">✅ <?php echo $success; ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-error">❌ <?php echo $error; ?></div><?php endif; ?>

    <!-- ── Personal info ── -->
    <div class="form-card">
      <h3><?php echo $isKh ? 'ព័ត៌មានផ្ទាល់ខ្លួន' : 'Personal Information'; ?></h3>
      <div class="form-row">
        <div class="form-group">
          <label><?php echo $isKh ? 'ឈ្មោះអ្នកប្រើ' : 'Username'; ?></label>
          <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
        </div>
        <div class="form-group">
          <label><?php echo $isKh ? 'ឈ្មោះពេញ' : 'Full Name'; ?></label>
          <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>"
                 placeholder="<?php echo $isKh ? 'ឈ្មោះពេញ' : 'Your full name'; ?>">
        </div>
        <div class="form-group">
          <label><?php echo $isKh ? 'អ៊ីមែល' : 'Email'; ?></label>
          <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
        </div>
        <div class="form-group">
          <label><?php echo $isKh ? 'លេខទូរស័ព្ទ' : 'Phone'; ?></label>
          <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                 placeholder="<?php echo $isKh ? 'លេខទូរស័ព្ទ' : '012 345 678'; ?>">
        </div>
        <div class="form-group">
          <label><?php echo $isKh ? 'ចូលរួមតាំងពី' : 'Member Since'; ?></label>
          <input type="text" value="<?php echo date('d M Y', strtotime($user['created_at'])); ?>" readonly>
        </div>
      </div>
      <button type="submit" name="update_profile" class="btn-save">
        💾 <?php echo $isKh ? 'រក្សាទុក' : 'Save Changes'; ?>
      </button>
    </div>
  </form>

  <!-- ── Change password ── -->
  <form method="POST">
    <div class="form-card">
      <h3>🔒 <?php echo $isKh ? 'ផ្លាស់ប្តូរលេខសម្ងាត់' : 'Change Password'; ?></h3>

      <?php if ($pwSuccess): ?><div class="alert alert-success">✅ <?php echo $pwSuccess; ?></div><?php endif; ?>
      <?php if ($pwError):   ?><div class="alert alert-error">❌ <?php echo $pwError; ?></div><?php endif; ?>

      <div class="form-row">
        <div class="form-group">
          <label><?php echo $isKh ? 'លេខសម្ងាត់បច្ចុប្បន្ន' : 'Current Password'; ?></label>
          <input type="password" name="current_password" placeholder="••••••••" required>
        </div>
        <div class="form-group">
          <label><?php echo $isKh ? 'លេខសម្ងាត់ថ្មី' : 'New Password'; ?></label>
          <input type="password" name="new_password" placeholder="••••••••" required>
        </div>
        <div class="form-group">
          <label><?php echo $isKh ? 'បញ្ជាក់លេខសម្ងាត់ថ្មី' : 'Confirm New Password'; ?></label>
          <input type="password" name="confirm_password" placeholder="••••••••" required>
        </div>
      </div>
      <button type="submit" name="change_password" class="btn-save">
        🔑 <?php echo $isKh ? 'ផ្លាស់ប្តូរ' : 'Change Password'; ?>
      </button>
    </div>
  </form>

</div>

<footer><?php echo $isKh ? '© ២០២៥ Steroi Foodie។ រក្សាសិទ្ធិគ្រប់យ៉ាង។' : '© 2025 Steroi Foodie. All rights reserved.'; ?></footer>

<script>
function previewAvatar(input) {
  if (!input.files || !input.files[0]) return;
  const reader = new FileReader();
  reader.onload = function(e) {
    const preview = document.getElementById('avatarPreview');
    preview.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover;">';
  };
  reader.readAsDataURL(input.files[0]);
}
</script>
</body>
</html>
