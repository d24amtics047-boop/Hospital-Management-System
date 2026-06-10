<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();
$db = getDB();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aid    = (int)post('appointment_id');
    $status = post('status');
    $notes  = post('notes', '');
    if (in_array($status, ['pending','confirmed','completed','cancelled']) && $aid) {
        $stmt = $db->prepare("UPDATE appointments SET status=?, notes=? WHERE id=?");
        $stmt->execute([$status, $notes, $aid]);
        setFlash('success', 'Appointment status updated.');
    }
    header('Location: appointments.php' . ($_GET ? '?' . http_build_query($_GET) : ''));
    exit;
}

// Filters
$statusF = get('status', '');
$dateF   = get('date', '');
$search  = get('search', '');

$where = ['1=1'];
$params = [];
if ($statusF) { $where[] = 'a.status = ?'; $params[] = $statusF; }
if ($dateF)   { $where[] = 'a.appointment_date = ?'; $params[] = $dateF; }
if ($search)  { $where[] = '(p.name LIKE ? OR d.name LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$whereStr = implode(' AND ', $where);
$stmt = $db->prepare("
    SELECT a.*, p.name AS patient_name, p.phone AS patient_phone,
           d.name AS doctor_name, d.specialization,
           dep.name AS dept_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN departments dep ON d.department_id = dep.id
    WHERE $whereStr
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 100
");
$stmt->execute($params);
$appointments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Appointments — <?= APP_NAME ?> Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<style>
.modal-overlay { position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;display:flex;align-items:center;justify-content:center; }
.modal { background:var(--white);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:480px;box-shadow:var(--shadow-lg); }
</style>
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<?= flashHtml() ?>

<div class="page-title flex items-center justify-between">
  <div>
    <h2>Appointments</h2>
    <p>Manage all patient appointments</p>
  </div>
</div>

<!-- Filters -->
<div class="card mb-6">
  <div class="card-body">
    <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="form-group" style="margin:0;flex:1;min-width:160px;">
        <label>Search</label>
        <input type="text" name="search" value="<?= clean($search) ?>" placeholder="Patient or doctor name…">
      </div>
      <div class="form-group" style="margin:0;">
        <label>Status</label>
        <select name="status">
          <option value="">All</option>
          <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
            <option value="<?= $s ?>" <?= $statusF===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin:0;">
        <label>Date</label>
        <input type="date" name="date" value="<?= clean($dateF) ?>">
      </div>
      <button type="submit" class="btn btn-primary">Filter</button>
      <a href="appointments.php" class="btn btn-outline-dark">Reset</a>
    </form>
  </div>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Patient</th>
        <th>Doctor / Dept</th>
        <th>Date</th>
        <th>Time</th>
        <th>Reason</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($appointments)): ?>
        <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--grey-500);">No appointments found.</td></tr>
      <?php endif; ?>
      <?php foreach ($appointments as $i => $a): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td>
          <strong><?= clean($a['patient_name']) ?></strong><br>
          <small style="color:var(--grey-500)"><?= clean($a['patient_phone']) ?></small>
        </td>
        <td>
          <?= clean($a['doctor_name']) ?><br>
          <small style="color:var(--teal)"><?= clean($a['dept_name']) ?></small>
        </td>
        <td><?= date('d M Y', strtotime($a['appointment_date'])) ?></td>
        <td><?= date('h:i A', strtotime($a['appointment_time'])) ?></td>
        <td style="max-width:140px;font-size:.82rem;"><?= clean($a['reason'] ?: '—') ?></td>
        <td><span class="badge badge-<?= $a['status'] ?>"><?= ucfirst($a['status']) ?></span></td>
        <td>
          <button onclick="openModal(<?= $a['id'] ?>, '<?= $a['status'] ?>', `<?= addslashes($a['notes'] ?? '') ?>`)"
                  class="btn btn-outline-dark btn-sm">Update</button>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Update Modal -->
<div id="modal" class="modal-overlay hidden">
  <div class="modal">
    <h3 style="margin-bottom:20px;">Update Appointment</h3>
    <form method="post">
      <input type="hidden" name="appointment_id" id="modalId">
      <div class="form-group">
        <label>Status</label>
        <select name="status" id="modalStatus">
          <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
            <option value="<?= $s ?>"><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Doctor's Notes</label>
        <textarea name="notes" id="modalNotes" placeholder="Internal notes about this appointment…"></textarea>
      </div>
      <div style="display:flex;gap:12px;justify-content:flex-end;">
        <button type="button" onclick="closeModal()" class="btn btn-outline-dark">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>

  </div>
</div>

<script>
function openModal(id, status, notes) {
  document.getElementById('modalId').value = id;
  document.getElementById('modalStatus').value = status;
  document.getElementById('modalNotes').value = notes;
  document.getElementById('modal').classList.remove('hidden');
}
function closeModal() {
  document.getElementById('modal').classList.add('hidden');
}
document.getElementById('modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>

<footer><p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. Administration.</p></footer>
</body>
</html>
