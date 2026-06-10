<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();
$db = getDB();

// Stats
$stats = [
    'appointments' => $db->query("SELECT COUNT(*) FROM appointments")->fetchColumn(),
    'today'        => $db->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()")->fetchColumn(),
    'pending'      => $db->query("SELECT COUNT(*) FROM appointments WHERE status='pending'")->fetchColumn(),
    'doctors'      => $db->query("SELECT COUNT(*) FROM doctors WHERE is_active=1")->fetchColumn(),
    'patients'     => $db->query("SELECT COUNT(*) FROM patients WHERE is_active=1")->fetchColumn(),
    'completed'    => $db->query("SELECT COUNT(*) FROM appointments WHERE status='completed'")->fetchColumn(),
];

// Recent appointments
$recent = $db->query("
    SELECT a.*, p.name AS patient_name, d.name AS doctor_name, dep.name AS dept_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN departments dep ON d.department_id = dep.id
    ORDER BY a.created_at DESC LIMIT 10
")->fetchAll();

// Upcoming today
$todayAppts = $db->query("
    SELECT a.*, p.name AS patient_name, d.name AS doctor_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.appointment_date = CURDATE() AND a.status NOT IN ('cancelled')
    ORDER BY a.appointment_time ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<?= flashHtml() ?>

<div class="page-title">
  <h2>Dashboard</h2>
  <p>Overview of <?= APP_NAME ?> — <?= date('l, d F Y') ?></p>
</div>

<!-- Stats -->
<div class="grid-4 mb-6">
  <div class="stat-card">
    <div class="stat-icon teal">📅</div>
    <div><div class="stat-num"><?= $stats['today'] ?></div><div class="stat-label">Today's Appointments</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber">⏳</div>
    <div><div class="stat-num"><?= $stats['pending'] ?></div><div class="stat-label">Pending Approvals</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon navy">👨‍⚕️</div>
    <div><div class="stat-num"><?= $stats['doctors'] ?></div><div class="stat-label">Active Doctors</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon green">🧑‍🤝‍🧑</div>
    <div><div class="stat-num"><?= $stats['patients'] ?></div><div class="stat-label">Registered Patients</div></div>
  </div>
</div>

<div class="grid-2">

  <!-- Today's schedule -->
  <div class="card">
    <div class="card-header"><h3>📋 Today's Schedule</h3></div>
    <div class="card-body" style="padding:0;">
      <?php if (empty($todayAppts)): ?>
        <p style="padding:24px;color:var(--grey-500);text-align:center;">No appointments scheduled today.</p>
      <?php else: ?>
        <table>
          <thead><tr><th>Time</th><th>Patient</th><th>Doctor</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($todayAppts as $a): ?>
            <tr>
              <td><?= date('h:i A', strtotime($a['appointment_time'])) ?></td>
              <td><?= clean($a['patient_name']) ?></td>
              <td><?= clean($a['doctor_name']) ?></td>
              <td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- Recent bookings -->
  <div class="card">
    <div class="card-header flex items-center justify-between">
      <h3>🕐 Recent Bookings</h3>
      <a href="appointments.php" class="btn btn-outline-dark btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding:0;">
      <table>
        <thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recent as $a): ?>
          <tr>
            <td><?= clean($a['patient_name']) ?></td>
            <td><?= clean($a['doctor_name']) ?></td>
            <td><?= date('d M', strtotime($a['appointment_date'])) ?></td>
            <td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

  </div><!-- /admin-content -->
</div><!-- /admin-layout -->

<footer><p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. Administration Panel.</p></footer>
</body>
</html>
