<?php
require_once __DIR__ . '/../includes/auth.php';

if (isPatientLoggedIn()) {
    header('Location: ' . APP_URL . '/patient/dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf(post('csrf_token'))) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = post('email');
        $pass  = post('password');
        $db    = getDB();
        $stmt  = $db->prepare("SELECT * FROM patients WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $patient = $stmt->fetch();

        if ($patient && password_verify($pass, $patient['password_hash'])) {
            loginPatient($patient);
            $redirect = get('redirect', APP_URL . '/patient/dashboard.php');
            header('Location: ' . $redirect);
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Patient Sign In — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-cross">✚</div>
      <h2><?= APP_NAME ?></h2>
      <p>Patient portal sign in</p>
    </div>

    <?php if ($error): ?>
      <div class="flash flash-error"><span>✗</span> <?= clean($error) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" value="<?= clean($email) ?>" placeholder="you@example.com" required autofocus>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" placeholder="Your password" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full mt-4">Sign In</button>
    </form>

    <div class="auth-divider"><span>New patient?</span></div>
    <a href="<?= APP_URL ?>/patient/register.php" class="btn btn-outline-dark btn-full">Create Account</a>

    <p class="text-center mt-4" style="font-size:.82rem;color:var(--grey-500);">
      Are you an admin? <a href="<?= APP_URL ?>/admin/login.php">Admin Login →</a>
    </p>
  </div>
</div>
</body>
</html>
