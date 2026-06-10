<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();
$db = getDB();

$departments = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Handle add/edit/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');

    if ($action === 'save') {
        $id    = (int)post('id');
        $data  = [
            post('department_id'), post('name'), post('email'), post('phone'),
            post('specialization'), post('qualification'), (int)post('experience_years'),
            post('bio'), post('availability_days'), post('start_time'), post('end_time'),
            (int)post('slot_duration')
        ];
        if ($id) {
            $stmt = $db->prepare("UPDATE doctors SET department_id=?,name=?,email=?,phone=?,specialization=?,qualification=?,experience_years=?,bio=?,availability_days=?,start_time=?,end_time=?,slot_duration=? WHERE id=?");
            $stmt->execute([...$data, $id]);
            setFlash('success', 'Doctor updated.');
        } else {
            $stmt = $db->prepare("INSERT INTO doctors (department_id,name,email,phone,specialization,qualification,experience_years,bio,availability_days,start_time,end_time,slot_duration) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute($data);
            setFlash('success', 'Doctor added successfully.');
        }

    } elseif ($action === 'toggle') {
        $id = (int)post('id');
        $db->prepare("UPDATE doctors SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        setFlash('info', 'Doctor status updated.');
    }

    header('Location: doctors.php');
    exit;
}

$doctors = $db->query("
    SELECT d.*, dep.name AS dept_name 
    FROM doctors d JOIN departments dep ON d.department_id=dep.id
    ORDER BY d.name
")->fetchAll();

// Edit prefill
$edit = null;
if (get('edit')) {
    $stmt = $db->prepare("SELECT * FROM doctors WHERE id=?");
    $stmt->execute([(int)get('edit')]);
    $edit = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Doctors — <?= APP_NAME ?> Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>

<?= flashHtml() ?>

<div class="page-title flex items-center justify-between">
  <div><h2>Doctors</h2><p>Manage hospital medical staff</p></div>
  <button onclick="toggleForm()" class="btn btn-primary" id="addBtn">+ Add Doctor</button>
</div>

<!-- Add/Edit Form -->
<div id="formPanel" class="card mb-6 <?= $edit ? '' : 'hidden' ?>">
  <div class="card-header"><h3><?= $edit ? 'Edit Doctor' : 'Add New Doctor' ?></h3></div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
      <div class="form-row">
        <div class="form-group">
          <label>Full Name <span class="req">*</span></label>
          <input type="text" name="name" value="<?= clean($edit['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Department <span class="req">*</span></label>
          <select name="department_id" required>
            <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>" <?= ($edit['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= clean($d['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" value="<?= clean($edit['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input type="tel" name="phone" value="<?= clean($edit['phone'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Specialization</label>
          <input type="text" name="specialization" value="<?= clean($edit['specialization'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label>Qualification</label>
          <input type="text" name="qualification" value="<?= clean($edit['qualification'] ?? '') ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Experience (years)</label>
          <input type="number" name="experience_years" value="<?= $edit['experience_years'] ?? 0 ?>" min="0">
        </div>
        <div class="form-group">
          <label>Slot Duration (min)</label>
          <select name="slot_duration">
            <?php foreach ([15,20,30,45,60] as $m): ?>
              <option value="<?= $m ?>" <?= ($edit['slot_duration'] ?? 30) == $m ? 'selected' : '' ?>><?= $m ?> min</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Start Time</label>
          <input type="time" name="start_time" value="<?= $edit['start_time'] ?? '09:00' ?>">
        </div>
        <div class="form-group">
          <label>End Time</label>
          <input type="time" name="end_time" value="<?= $edit['end_time'] ?? '17:00' ?>">
        </div>
      </div>
      <div class="form-group">
        <label>Available Days (comma-separated: Mon,Tue,Wed,Thu,Fri,Sat,Sun)</label>
        <input type="text" name="availability_days" value="<?= clean($edit['availability_days'] ?? 'Mon,Tue,Wed,Thu,Fri') ?>">
      </div>
      <div class="form-group">
        <label>Bio</label>
        <textarea name="bio"><?= clean($edit['bio'] ?? '') ?></textarea>
      </div>
      <div style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-primary">Save Doctor</button>
        <button type="button" onclick="toggleForm()" class="btn btn-outline-dark">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Doctors Table -->
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Doctor</th><th>Department</th><th>Contact</th><th>Schedule</th><th>Exp.</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($doctors as $d): ?>
      <tr>
        <td>
          <strong><?= clean($d['name']) ?></strong><br>
          <small style="color:var(--teal)"><?= clean($d['specialization']) ?></small>
        </td>
        <td><?= clean($d['dept_name']) ?></td>
        <td>
          <?= clean($d['email']) ?><br>
          <small><?= clean($d['phone']) ?></small>
        </td>
        <td>
          <small><?= clean($d['availability_days']) ?></small><br>
          <small style="color:var(--grey-500)"><?= date('h:i A', strtotime($d['start_time'])) ?> – <?= date('h:i A', strtotime($d['end_time'])) ?></small>
        </td>
        <td><?= $d['experience_years'] ?> yrs</td>
        <td><span class="badge <?= $d['is_active'] ? 'badge-confirmed' : 'badge-cancelled' ?>"><?= $d['is_active'] ? 'Active' : 'Inactive' ?></span></td>
        <td style="display:flex;gap:6px;">
          <a href="?edit=<?= $d['id'] ?>#formPanel" class="btn btn-outline-dark btn-sm">Edit</a>
          <form method="post" style="display:inline;" onsubmit="return confirm('Toggle doctor status?');">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="id" value="<?= $d['id'] ?>">
            <button type="submit" class="btn btn-sm <?= $d['is_active'] ? 'btn-danger' : 'btn-primary' ?>"><?= $d['is_active'] ? 'Disable' : 'Enable' ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

  </div>
</div>

<script>
function toggleForm() {
  const panel = document.getElementById('formPanel');
  panel.classList.toggle('hidden');
}
</script>

<footer><p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. Administration.</p></footer>
</body>
</html>
