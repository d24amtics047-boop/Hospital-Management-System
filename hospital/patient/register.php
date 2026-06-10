<?php
require_once __DIR__ . '/../includes/auth.php';

if (isPatientLoggedIn()) {
    header('Location: ' . APP_URL . '/patient/dashboard.php');
    exit;
}

$errors = [];
$data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf(post('csrf_token'))) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $data = [
            'name'    => post('name'),
            'email'   => post('email'),
            'phone'   => post('phone'),
            'dob'     => post('dob'),
            'gender'  => post('gender'),
            'blood'   => post('blood_group'),
            'address' => post('address'),
            'pass'    => post('password'),
            'pass2'   => post('confirm_password'),
        ];

        if (strlen($data['name']) < 2)         $errors[] = 'Full name is required.';
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (!preg_match('/^[0-9]{10}$/', $data['phone'])) $errors[] = 'Enter a valid 10-digit phone number.';
        if (strlen($data['pass']) < 8)          $errors[] = 'Password must be at least 8 characters.';
        if ($data['pass'] !== $data['pass2'])    $errors[] = 'Passwords do not match.';

        if (empty($errors)) {
            $db = getDB();
            $exists = $db->prepare("SELECT id FROM patients WHERE email = ?");
            $exists->execute([$data['email']]);
            if ($exists->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $hash = password_hash($data['pass'], PASSWORD_BCRYPT, ['cost' => 12]);
                $stmt = $db->prepare("INSERT INTO patients (name, email, phone, dob, gender, blood_group, address, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$data['name'], $data['email'], $data['phone'], $data['dob'] ?: null, $data['gender'], $data['blood'], $data['address'], $hash]);
                $patient = ['id' => $db->lastInsertId(), 'name' => $data['name'], 'email' => $data['email']];
                loginPatient($patient);
                setFlash('success', 'Welcome, ' . $data['name'] . '! Your account is ready.');
                header('Location: ' . APP_URL . '/patient/dashboard.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<div class="auth-page" style="align-items:flex-start;padding-top:60px;">
  <div class="auth-card" style="max-width:580px;">
    <div class="auth-logo">
      <div class="logo-cross">✚</div>
      <h2><?= APP_NAME ?></h2>
      <p>Create your patient account</p>
    </div>

    <?php foreach ($errors as $e): ?>
      <div class="flash flash-error"><span>✗</span> <?= clean($e) ?></div>
    <?php endforeach; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">

      <div class="form-row">
        <div class="form-group">
          <label>Full Name <span class="req">*</span></label>
          <input type="text" name="name" value="<?= clean($data['name'] ?? '') ?>" placeholder="e.g. Raj Kumar" required>
        </div>
        <div class="form-group">
          <label>Phone Number <span class="req">*</span></label>
          <input type="tel" name="phone" value="<?= clean($data['phone'] ?? '') ?>" placeholder="10-digit mobile" required>
        </div>
      </div>

      <div class="form-group">
        <label>Email Address <span class="req">*</span></label>
        <input type="email" name="email" value="<?= clean($data['email'] ?? '') ?>" placeholder="you@example.com" required>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Date of Birth</label>
          <input type="date" name="dob" value="<?= clean($data['dob'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label>Gender</label>
          <select name="gender">
            <option value="">Select</option>
            <?php foreach (['Male','Female','Other'] as $g): ?>
              <option value="<?= $g ?>" <?= ($data['gender'] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Blood Group</label>
          <select name="blood_group">
            <option value="">Not sure</option>
            <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
              <option value="<?= $bg ?>" <?= ($data['blood'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Address</label>
          <input type="text" name="address" value="<?= clean($data['address'] ?? '') ?>" placeholder="City, State">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Password <span class="req">*</span></label>
          <input type="password" name="password" placeholder="Min 8 characters" required>
        </div>
        <div class="form-group">
          <label>Confirm Password <span class="req">*</span></label>
          <input type="password" name="confirm_password" placeholder="Repeat password" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-full mt-4">Create Account</button>
    </form>

    <div class="auth-divider"><span>Already have an account?</span></div>
    <a href="<?= APP_URL ?>/patient/login.php" class="btn btn-outline-dark btn-full">Sign In</a>
  </div>
</div>
</body>
</html>
