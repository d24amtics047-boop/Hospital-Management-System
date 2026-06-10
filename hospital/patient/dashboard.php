<?php
require_once __DIR__ . '/../includes/auth.php';
requirePatientLogin();

$db = getDB();
$pid = $_SESSION['patient_id'];

// Patient info
$patient = $db->prepare("SELECT * FROM patients WHERE id = ?");
$patient->execute([$pid]);
$patient = $patient->fetch();

// Appointments
$appointments = $db->prepare("
    SELECT a.*, d.name AS doctor_name, d.specialization, dep.name AS dept_name
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN departments dep ON d.department_id = dep.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$appointments->execute([$pid]);
$appointments = $appointments->fetchAll();

// Stats
$total   = count($appointments);
$pending = count(array_filter($appointments, fn($a) => $a['status'] === 'pending'));
$confirmed = count(array_filter($appointments, fn($a) => $a['status'] === 'confirmed'));
$completed = count(array_filter($appointments, fn($a) => $a['status'] === 'completed'));

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'cancel') {
    $aid = (int)post('appointment_id');
    $stmt = $db->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND patient_id=? AND status IN ('pending','confirmed')");
    $stmt->execute([$aid, $pid]);
    setFlash('success', 'Appointment cancelled successfully.');
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Dashboard — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= APP_URL ?>" class="nav-brand"><span class="cross">✚</span> <?= APP_NAME ?></a>
    <ul class="nav-links">
      <li><a href="dashboard.php" class="active">Dashboard</a></li>
      <li><a href="book.php" class="btn-nav">+ Book Appointment</a></li>
      <li><a href="logout.php">Sign Out</a></li>
    </ul>
  </div>
</nav>

<div class="main-content">
  <div class="container">
    <?= flashHtml() ?>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:32px;flex-wrap:wrap;gap:12px;">
      <div>
        <h2>Welcome back, <?= clean($patient['name']) ?> 👋</h2>
        <p style="color:var(--grey-500);margin-top:4px;"><?= clean($patient['email']) ?> · <?= clean($patient['phone']) ?></p>
      </div>
      <a href="book.php" class="btn btn-primary">📅 Book New Appointment</a>
    </div>

    <!-- Stats -->
    <div class="grid-4 mb-6">
      <div class="stat-card">
        <div class="stat-icon navy">📋</div>
        <div><div class="stat-num"><?= $total ?></div><div class="stat-label">Total Appointments</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon amber">⏳</div>
        <div><div class="stat-num"><?= $pending ?></div><div class="stat-label">Pending</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon teal">✅</div>
        <div><div class="stat-num"><?= $confirmed ?></div><div class="stat-label">Confirmed</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">🎯</div>
        <div><div class="stat-num"><?= $completed ?></div><div class="stat-label">Completed</div></div>
      </div>
    </div>

    <!-- Appointments table -->
    <div class="card">
      <div class="card-header flex items-center justify-between">
        <h3>My Appointments</h3>
      </div>
      <div class="card-body" style="padding:0;">
        <?php if (empty($appointments)): ?>
          <div style="text-align:center;padding:60px 24px;">
            <div style="font-size:3rem;margin-bottom:12px;">📅</div>
            <h3>No appointments yet</h3>
            <p style="color:var(--grey-500);margin:8px 0 20px;">Book your first consultation with one of our specialists.</p>
            <a href="book.php" class="btn btn-primary">Book Appointment</a>
          </div>
        <?php else: ?>
          <div class="table-wrap" style="border-radius:0;">
            <table>
              <thead>
                <tr>
                  <th>#</th>
                  <th>Doctor</th>
                  <th>Department</th>
                  <th>Date & Time</th>
                  <th>Reason</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($appointments as $i => $a): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td>
                    <strong><?= clean($a['doctor_name']) ?></strong><br>
                    <small style="color:var(--grey-500)"><?= clean($a['specialization']) ?></small>
                  </td>
                  <td><?= clean($a['dept_name']) ?></td>
                  <td>
                    <?= date('d M Y', strtotime($a['appointment_date'])) ?><br>
                    <small style="color:var(--teal)"><?= date('h:i A', strtotime($a['appointment_time'])) ?></small>
                  </td>
                  <td style="max-width:160px;"><?= clean($a['reason'] ?: '—') ?></td>
                  <td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
                  <td>
                    <?php if (in_array($a['status'], ['pending','confirmed']) && strtotime($a['appointment_date']) >= strtotime('today')): ?>
                      <form method="post" onsubmit="return confirm('Cancel this appointment?');" style="display:inline;">
                        <input type="hidden" name="action" value="cancel">
                        <input type="hidden" name="appointment_id" value="<?= $a['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                      </form>
                    <?php else: ?>
                      <span style="color:var(--grey-300);font-size:.8rem;">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>

<footer><p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. All rights reserved.</p></footer>
</body>
</html>
