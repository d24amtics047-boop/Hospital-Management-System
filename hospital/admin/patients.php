<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();
$db = getDB();

// Toggle active
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'toggle') {
    $db->prepare("UPDATE patients SET is_active = NOT is_active WHERE id=?")->execute([(int)post('id')]);
    setFlash('info', 'Patient status updated.');
    header('Location: patients.php');
    exit;
}

$search = get('search', '');
$where = '1=1';
$params = [];
if ($search) { $where = 'name LIKE ? OR email LIKE ? OR phone LIKE ?'; $params = ["%$search%","%$search%","%$search%"]; }

$stmt = $db->prepare("SELECT p.*, (SELECT COUNT(*) FROM appointments WHERE patient_id=p.id) AS appt_count FROM patients p WHERE $where ORDER BY p.created_at DESC");
$stmt->execute($params);
$patients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Patients — <?= APP_NAME ?> Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<?= flashHtml() ?>

<div class="page-title flex items-center justify-between">
  <div><h2>Patients</h2><p><?= count($patients) ?> registered patients</p></div>
</div>

<div class="card mb-6">
  <div class="card-body">
    <form method="get" style="display:flex;gap:12px;">
      <input type="text" name="search" value="<?= clean($search) ?>" placeholder="Search by name, email, phone…" style="flex:1;">
      <button type="submit" class="btn btn-primary">Search</button>
      <a href="patients.php" class="btn btn-outline-dark">Clear</a>
    </form>
  </div>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th>#</th><th>Patient</th><th>Contact</th><th>Details</th><th>Appointments</th><th>Joined</th><th>Status</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($patients as $i => $p): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td>
          <strong><?= clean($p['name']) ?></strong><br>
          <small style="color:var(--grey-500)"><?= clean($p['email']) ?></small>
        </td>
        <td><?= clean($p['phone']) ?></td>
        <td>
          <?= $p['gender'] ?: '—' ?> · <?= $p['blood_group'] ?: '—' ?><br>
          <small><?= $p['dob'] ? date('d M Y', strtotime($p['dob'])) : '—' ?></small>
        </td>
        <td><?= $p['appt_count'] ?> appts</td>
        <td><?= date('d M Y', strtotime($p['created_at'])) ?></td>
        <td><span class="badge <?= $p['is_active'] ? 'badge-confirmed' : 'badge-cancelled' ?>"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></span></td>
        <td>
          <form method="post" onsubmit="return confirm('Toggle patient status?');" style="display:inline;">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-sm <?= $p['is_active'] ? 'btn-danger' : 'btn-primary' ?>"><?= $p['is_active'] ? 'Disable' : 'Enable' ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

  </div>
</div>
<footer><p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. Administration.</p></footer>
</body>
</html>
