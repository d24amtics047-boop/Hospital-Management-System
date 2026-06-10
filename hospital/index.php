<?php
require_once __DIR__ . '/includes/auth.php';
$db = getDB();

// Fetch departments
$departments = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Fetch doctors
$doctors = $db->query("
    SELECT d.*, dep.name AS dept_name 
    FROM doctors d 
    JOIN departments dep ON d.department_id = dep.id 
    WHERE d.is_active = 1 
    ORDER BY d.experience_years DESC 
    LIMIT 6
")->fetchAll();

$deptFilter = get('dept', '');
if ($deptFilter) {
    $stmt = $db->prepare("
        SELECT d.*, dep.name AS dept_name 
        FROM doctors d 
        JOIN departments dep ON d.department_id = dep.id 
        WHERE d.is_active = 1 AND dep.id = ?
        ORDER BY d.name
    ");
    $stmt->execute([$deptFilter]);
    $doctors = $stmt->fetchAll();
}

$icons = ['heart'=>'❤️','brain'=>'🧠','bone'=>'🦴','baby'=>'👶','shield'=>'🛡️','stethoscope'=>'🩺'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= APP_NAME ?> — Book Your Appointment</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="page-wrap">

<!-- Navbar -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= APP_URL ?>" class="nav-brand">
      <span class="cross">✚</span> <?= APP_NAME ?>
    </a>
    <ul class="nav-links">
      <li><a href="#departments">Departments</a></li>
      <li><a href="#doctors">Doctors</a></li>
      <?php if (isPatientLoggedIn()): ?>
        <li><a href="<?= APP_URL ?>/patient/dashboard.php">My Dashboard</a></li>
        <li><a href="<?= APP_URL ?>/patient/book.php" class="btn-nav">Book Appointment</a></li>
      <?php else: ?>
        <li><a href="<?= APP_URL ?>/patient/login.php">Sign In</a></li>
        <li><a href="<?= APP_URL ?>/patient/register.php" class="btn-nav">Register</a></li>
      <?php endif; ?>
    </ul>
  </div>
</nav>

<!-- Hero -->
<section class="hero">
  <div class="container">
    <h1>Your Health,<br><span>Our Priority</span></h1>
    <p>Book appointments with experienced specialists — online, instantly, without waiting on hold.</p>
    <div class="hero-btns">
      <?php if (isPatientLoggedIn()): ?>
        <a href="<?= APP_URL ?>/patient/book.php" class="btn btn-primary">📅 Book Appointment</a>
        <a href="<?= APP_URL ?>/patient/dashboard.php" class="btn btn-outline">My Appointments</a>
      <?php else: ?>
        <a href="<?= APP_URL ?>/patient/register.php" class="btn btn-primary">Get Started</a>
        <a href="<?= APP_URL ?>/patient/login.php" class="btn btn-outline">Sign In</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Departments -->
<section class="section section-alt" id="departments">
  <div class="container">
    <div class="section-title">
      <h2>Our Specialties</h2>
      <p>World-class care across all major medical disciplines</p>
    </div>
    <div class="grid-3">
      <?php foreach ($departments as $d): 
        $icon = $icons[$d['icon']] ?? '🏥';
      ?>
      <a href="index.php?dept=<?= $d['id'] ?>#doctors" class="dept-card">
        <div class="dept-icon"><?= $icon ?></div>
        <h3><?= clean($d['name']) ?></h3>
        <p><?= clean($d['description']) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Doctors -->
<section class="section" id="doctors">
  <div class="container">
    <div class="section-title">
      <h2>Meet Our Specialists</h2>
      <p>Experienced doctors committed to exceptional patient care</p>
    </div>

    <!-- Filter -->
    <form method="get" style="margin-bottom:32px;display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
      <select name="dept" onchange="this.form.submit()" style="max-width:240px;">
        <option value="">All Departments</option>
        <?php foreach ($departments as $d): ?>
          <option value="<?= $d['id'] ?>" <?= $deptFilter == $d['id'] ? 'selected' : '' ?>>
            <?= clean($d['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </form>

    <div class="grid-3">
      <?php foreach ($doctors as $doc): ?>
      <div class="doctor-card">
        <div style="display:flex;gap:14px;align-items:flex-start;">
          <div class="doctor-avatar"><?= strtoupper(substr($doc['name'], 3, 1)) ?></div>
          <div class="doctor-info">
            <h3><?= clean($doc['name']) ?></h3>
            <div class="spec"><?= clean($doc['specialization']) ?></div>
            <div class="dept"><?= clean($doc['dept_name']) ?></div>
          </div>
        </div>
        <div class="doctor-meta">
          <span class="meta-tag">🎓 <?= clean($doc['qualification']) ?></span>
          <span class="meta-tag">⏱ <?= $doc['experience_years'] ?>+ yrs</span>
        </div>
        <?php if (isPatientLoggedIn()): ?>
          <a href="<?= APP_URL ?>/patient/book.php?doctor=<?= $doc['id'] ?>" class="btn btn-outline-dark btn-sm">Book Appointment</a>
        <?php else: ?>
          <a href="<?= APP_URL ?>/patient/login.php" class="btn btn-outline-dark btn-sm">Sign In to Book</a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if (empty($doctors)): ?>
      <p class="text-center" style="color:var(--grey-500);padding:40px 0;">No doctors found for this department.</p>
    <?php endif; ?>
  </div>
</section>

<!-- Footer -->
<footer>
  <p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. All rights reserved.</p>
</footer>

</body>
</html>
