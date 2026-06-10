<?php
require_once __DIR__ . '/../includes/auth.php';

if (isAdminLoggedIn()) {
    header('Location: ' . APP_URL . '/admin/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf(post('csrf_token'))) {
        $error = 'Invalid request.';
    } else {
        $email = post('email');
        $pass  = post('password');
        $db    = getDB();
        $stmt  = $db->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($pass, $admin['password_hash'])) {
            loginAdmin($admin);
            header('Location: ' . APP_URL . '/admin/dashboard.php');
            exit;
        }
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-cross">🔐</div>
      <h2>Admin Portal</h2>
      <p><?= APP_NAME ?> — Administration</p>
    </div>

    <?php if ($error): ?>
      <div class="flash flash-error"><span>✗</span> <?= clean($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
      <div class="form-group">
        <label>Admin Email</label>
        <input type="email" name="email" placeholder="admin@hospital.com" required autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Your password" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full mt-4">Sign In to Admin</button>
    </form>

    <p class="text-center mt-4" style="font-size:.82rem;color:var(--grey-500);">
      Default: admin@hospital.com / Admin@123
    </p>
    <p class="text-center mt-4" style="font-size:.82rem;">
      <a href="<?= APP_URL ?>/patient/login.php">← Patient Login</a>
    </p>
  </div>
</div>
</body>
</html>
