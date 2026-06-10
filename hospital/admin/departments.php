<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    if ($action === 'save') {
        $id = (int)post('id');
        $name = post('name'); $desc = post('description'); $icon = post('icon');
        if ($id) {
            $db->prepare("UPDATE departments SET name=?,description=?,icon=? WHERE id=?")->execute([$name,$desc,$icon,$id]);
            setFlash('success', 'Department updated.');
        } else {
            $db->prepare("INSERT INTO departments (name,description,icon) VALUES (?,?,?)")->execute([$name,$desc,$icon]);
            setFlash('success', 'Department added.');
        }
    } elseif ($action === 'delete') {
        $id = (int)post('id');
        $has = $db->prepare("SELECT COUNT(*) FROM doctors WHERE department_id=?");
        $has->execute([$id]);
        if ($has->fetchColumn() > 0) {
            setFlash('error', 'Cannot delete: department has doctors assigned.');
        } else {
            $db->prepare("DELETE FROM departments WHERE id=?")->execute([$id]);
            setFlash('success', 'Department deleted.');
        }
    }
    header('Location: departments.php'); exit;
}

$departments = $db->query("SELECT d.*, (SELECT COUNT(*) FROM doctors WHERE department_id=d.id) AS doc_count FROM departments d ORDER BY d.name")->fetchAll();
$edit = null;
if (get('edit')) {
    $s = $db->prepare("SELECT * FROM departments WHERE id=?");
    $s->execute([(int)get('edit')]);
    $edit = $s->fetch();
}
$icons = ['heart','brain','bone','baby','shield','stethoscope','eye','lungs','tooth','kidney'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Departments — <?= APP_NAME ?> Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/sidebar.php'; ?>
<?= flashHtml() ?>

<div class="page-title flex items-center justify-between">
  <div><h2>Departments</h2><p>Manage hospital departments</p></div>
  <button onclick="document.getElementById('formPanel').classList.toggle('hidden')" class="btn btn-primary">+ Add Department</button>
</div>

<div id="formPanel" class="card mb-6 <?= $edit ? '' : 'hidden' ?>">
  <div class="card-header"><h3><?= $edit ? 'Edit' : 'Add' ?> Department</h3></div>
  <div class="card-body">
    <form method="post">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>">
      <div class="form-row">
        <div class="form-group">
          <label>Department Name <span class="req">*</span></label>
          <input type="text" name="name" value="<?= clean($edit['name'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label>Icon Key</label>
          <select name="icon">
            <?php foreach ($icons as $ic): ?>
              <option value="<?= $ic ?>" <?= ($edit['icon'] ?? '') === $ic ? 'selected' : '' ?>><?= ucfirst($ic) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description"><?= clean($edit['description'] ?? '') ?></textarea>
      </div>
      <div style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="departments.php" class="btn btn-outline-dark">Cancel</a>
      </div>
    </form>
  </div>
</div>

<div class="table-wrap">
  <table>
    <thead><tr><th>#</th><th>Name</th><th>Description</th><th>Doctors</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($departments as $i => $d): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><strong><?= clean($d['name']) ?></strong></td>
        <td><?= clean($d['description']) ?></td>
        <td><?= $d['doc_count'] ?> doctors</td>
        <td style="display:flex;gap:6px;">
          <a href="?edit=<?= $d['id'] ?>" class="btn btn-outline-dark btn-sm">Edit</a>
          <?php if ($d['doc_count'] == 0): ?>
          <form method="post" onsubmit="return confirm('Delete this department?');" style="display:inline;">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= $d['id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
          </form>
          <?php endif; ?>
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
