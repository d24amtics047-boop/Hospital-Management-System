<?php
require_once __DIR__ . '/../includes/auth.php';
requirePatientLogin();

$db = getDB();
$departments = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll();

// Pre-select doctor if passed via URL
$preDoctor = (int)get('doctor', 0);

// Get doctors for selected department
$deptId = (int)post('department_id', (int)get('dept', 0));
$doctors = [];
if ($deptId) {
    $stmt = $db->prepare("SELECT * FROM doctors WHERE department_id = ? AND is_active = 1 ORDER BY name");
    $stmt->execute([$deptId]);
    $doctors = $stmt->fetchAll();
}

// Fetch a single doctor if pre-selected
$selectedDoctor = null;
if ($preDoctor) {
    $stmt = $db->prepare("SELECT d.*, dep.name AS dept_name FROM doctors d JOIN departments dep ON d.department_id=dep.id WHERE d.id=?");
    $stmt->execute([$preDoctor]);
    $selectedDoctor = $stmt->fetch();
}

// Get booked slots for a doctor on a date (AJAX)
if (isset($_GET['get_slots'])) {
    $docId = (int)$_GET['doctor_id'];
    $date  = $_GET['date'] ?? '';
    
    // Fetch doctor schedule
    $doc = $db->prepare("SELECT * FROM doctors WHERE id=?");
    $doc->execute([$docId]);
    $doc = $doc->fetch();
    
    if (!$doc) { echo json_encode(['slots' => []]); exit; }
    
    // Check day availability
    $dayName = date('D', strtotime($date));
    $availDays = explode(',', $doc['availability_days']);
    $dayMap = ['Mon'=>'Mon','Tue'=>'Tue','Wed'=>'Wed','Thu'=>'Thu','Fri'=>'Fri','Sat'=>'Sat','Sun'=>'Sun'];
    
    if (!in_array($dayName, $availDays)) {
        echo json_encode(['slots' => [], 'unavailable' => true]);
        exit;
    }
    
    // Generate slots
    $slots = [];
    $start = strtotime($doc['start_time']);
    $end   = strtotime($doc['end_time']);
    $dur   = (int)$doc['slot_duration'] * 60;
    for ($t = $start; $t < $end; $t += $dur) {
        $slots[] = date('H:i', $t);
    }
    
    // Booked slots
    $booked = $db->prepare("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=? AND status NOT IN ('cancelled')");
    $booked->execute([$docId, $date]);
    $bookedTimes = array_column($booked->fetchAll(), 'appointment_time');
    $bookedTimes = array_map(fn($t) => substr($t, 0, 5), $bookedTimes);
    
    echo json_encode(['slots' => $slots, 'booked' => $bookedTimes]);
    exit;
}

// Handle booking submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'book') {
    if (!verifyCsrf(post('csrf_token'))) {
        $errors[] = 'Invalid request.';
    } else {
        $docId  = (int)post('doctor_id');
        $date   = post('appointment_date');
        $time   = post('appointment_time');
        $reason = post('reason');

        if (!$docId) $errors[] = 'Please select a doctor.';
        if (!$date)  $errors[] = 'Please select a date.';
        if (!$time)  $errors[] = 'Please select a time slot.';
        if (strtotime($date) < strtotime('today')) $errors[] = 'Please select a future date.';

        if (empty($errors)) {
            // Check slot not already taken
            $check = $db->prepare("SELECT id FROM appointments WHERE doctor_id=? AND appointment_date=? AND appointment_time=? AND status NOT IN ('cancelled')");
            $check->execute([$docId, $date, $time]);
            if ($check->fetch()) {
                $errors[] = 'This slot is no longer available. Please choose another.';
            } else {
                $stmt = $db->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$_SESSION['patient_id'], $docId, $date, $time, $reason]);
                setFlash('success', 'Appointment booked successfully! You will receive confirmation shortly.');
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
<title>Book Appointment — <?= APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= APP_URL ?>" class="nav-brand"><span class="cross">✚</span> <?= APP_NAME ?></a>
    <ul class="nav-links">
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="logout.php">Sign Out</a></li>
    </ul>
  </div>
</nav>

<div class="main-content">
  <div class="container-sm" style="max-width:680px;">
    <div class="page-title text-center mb-6">
      <h2>Book an Appointment</h2>
      <p style="color:var(--grey-500);">Select your doctor, date, and preferred time slot</p>
    </div>

    <?php foreach ($errors as $e): ?>
      <div class="flash flash-error"><span>✗</span> <?= clean($e) ?></div>
    <?php endforeach; ?>

    <div class="card">
      <div class="card-body">

        <!-- Steps indicator -->
        <div class="steps mb-6">
          <div class="step active" id="step1-ind">
            <div class="step-circle">1</div>
            <div class="step-label">Select Doctor</div>
          </div>
          <div class="step" id="step2-ind">
            <div class="step-circle">2</div>
            <div class="step-label">Pick Date</div>
          </div>
          <div class="step" id="step3-ind">
            <div class="step-circle">3</div>
            <div class="step-label">Choose Slot</div>
          </div>
          <div class="step" id="step4-ind">
            <div class="step-circle">4</div>
            <div class="step-label">Confirm</div>
          </div>
        </div>

        <form method="post" id="bookForm">
          <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
          <input type="hidden" name="action" value="book">
          <input type="hidden" name="appointment_time" id="selected_time">

          <!-- Step 1: Doctor -->
          <div id="stepDept">
            <div class="form-group">
              <label>Department <span class="req">*</span></label>
              <select id="deptSelect" name="department_id_ui" onchange="loadDoctors(this.value)">
                <option value="">Choose a department</option>
                <?php foreach ($departments as $d): ?>
                  <option value="<?= $d['id'] ?>" <?= ($deptId == $d['id'] || ($selectedDoctor && $selectedDoctor['department_id'] == $d['id'])) ? 'selected' : '' ?>>
                    <?= clean($d['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group" id="doctorGroup">
              <label>Doctor <span class="req">*</span></label>
              <select id="doctorSelect" name="doctor_id">
                <option value="">Select department first</option>
                <?php if ($selectedDoctor): ?>
                  <option value="<?= $selectedDoctor['id'] ?>" selected><?= clean($selectedDoctor['name']) ?> — <?= clean($selectedDoctor['specialization']) ?></option>
                <?php endif; ?>
              </select>
            </div>

            <div id="doctorCard" class="hidden" style="background:var(--sky);border-radius:10px;padding:16px;margin-bottom:20px;">
              <div style="display:flex;gap:14px;align-items:center;">
                <div class="doctor-avatar" id="dcAvatar" style="width:50px;height:50px;font-size:1.2rem;"></div>
                <div>
                  <strong id="dcName"></strong><br>
                  <small id="dcSpec" style="color:var(--teal);"></small><br>
                  <small id="dcDays" style="color:var(--grey-500);"></small>
                </div>
              </div>
            </div>
          </div>

          <!-- Step 2: Date -->
          <div id="stepDate" class="hidden">
            <div class="form-group">
              <label>Appointment Date <span class="req">*</span></label>
              <input type="date" id="dateInput" name="appointment_date"
                     min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                     max="<?= date('Y-m-d', strtotime('+3 months')) ?>"
                     onchange="loadSlots()">
              <p class="form-hint" id="dateHint"></p>
            </div>
          </div>

          <!-- Step 3: Time slots -->
          <div id="stepSlots" class="hidden">
            <div class="form-group">
              <label>Available Time Slots <span class="req">*</span></label>
              <div id="slotsContainer">
                <p style="color:var(--grey-500);font-size:.9rem;">Loading slots…</p>
              </div>
            </div>
          </div>

          <!-- Step 4: Reason + Confirm -->
          <div id="stepConfirm" class="hidden">
            <div class="form-group">
              <label>Reason for Visit</label>
              <textarea name="reason" placeholder="Briefly describe your symptoms or reason for consultation…"></textarea>
            </div>

            <div id="summaryBox" style="background:var(--sky);border-radius:10px;padding:16px;margin-bottom:20px;font-size:.9rem;">
              <strong style="color:var(--navy);">Appointment Summary</strong>
              <div style="margin-top:10px;display:grid;grid-template-columns:auto 1fr;gap:6px 14px;">
                <span style="color:var(--grey-500);">Doctor</span><span id="sumDoctor">—</span>
                <span style="color:var(--grey-500);">Date</span><span id="sumDate">—</span>
                <span style="color:var(--grey-500);">Time</span><span id="sumTime">—</span>
              </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full">Confirm Booking</button>
          </div>

        </form>
      </div>
    </div>

  </div>
</div>

<footer><p>&copy; <?= date('Y') ?> <span><?= APP_NAME ?></span>. All rights reserved.</p></footer>

<script>
const APP_URL = '<?= APP_URL ?>';
let currentStep = 1;
let doctorData = {};

function updateSteps(step) {
  currentStep = step;
  for (let i = 1; i <= 4; i++) {
    const ind = document.getElementById(`step${i}-ind`);
    if (i < step)       { ind.className = 'step done'; ind.querySelector('.step-circle').textContent = '✓'; }
    else if (i === step){ ind.className = 'step active'; }
    else                { ind.className = 'step'; }
  }
  document.getElementById('stepDept').classList.toggle('hidden', step > 1 && step !== 1);
  document.getElementById('stepDate').classList.toggle('hidden', step < 2);
  document.getElementById('stepSlots').classList.toggle('hidden', step < 3);
  document.getElementById('stepConfirm').classList.toggle('hidden', step < 4);
  
  // Always show previous steps too
  if (step >= 2) document.getElementById('stepDept').classList.remove('hidden');
  if (step >= 3) document.getElementById('stepDate').classList.remove('hidden');
}

async function loadDoctors(deptId) {
  const sel = document.getElementById('doctorSelect');
  sel.innerHTML = '<option value="">Loading…</option>';
  if (!deptId) return;
  const res = await fetch(`${APP_URL}/patient/get_doctors.php?dept=${deptId}`);
  const docs = await res.json();
  sel.innerHTML = '<option value="">Select a doctor</option>';
  docs.forEach(d => {
    sel.innerHTML += `<option value="${d.id}" data-name="${d.name}" data-spec="${d.specialization}" data-days="${d.availability_days}" data-start="${d.start_time}" data-end="${d.end_time}">${d.name} — ${d.specialization}</option>`;
  });
}

document.getElementById('doctorSelect').addEventListener('change', function() {
  const opt = this.options[this.selectedIndex];
  if (!opt.value) return;
  doctorData = {
    id: opt.value, name: opt.dataset.name,
    spec: opt.dataset.spec, days: opt.dataset.days
  };
  document.getElementById('dcName').textContent = opt.dataset.name;
  document.getElementById('dcSpec').textContent = opt.dataset.spec;
  document.getElementById('dcDays').textContent = `Available: ${opt.dataset.days}`;
  document.getElementById('dcAvatar').textContent = opt.dataset.name[3]?.toUpperCase() || 'D';
  document.getElementById('doctorCard').classList.remove('hidden');
  updateSteps(2);
});

async function loadSlots() {
  const date = document.getElementById('dateInput').value;
  const docId = document.getElementById('doctorSelect').value;
  if (!date || !docId) return;
  
  updateSteps(3);
  document.getElementById('slotsContainer').innerHTML = '<p style="color:var(--grey-500);">Loading available slots…</p>';
  
  const res = await fetch(`${APP_URL}/patient/book.php?get_slots=1&doctor_id=${docId}&date=${date}`);
  const data = await res.json();
  
  if (data.unavailable) {
    document.getElementById('slotsContainer').innerHTML = '<p style="color:var(--red);">Doctor is not available on this day. Please choose another date.</p>';
    document.getElementById('dateHint').textContent = '';
    return;
  }

  if (!data.slots.length) {
    document.getElementById('slotsContainer').innerHTML = '<p style="color:var(--grey-500);">No slots available.</p>';
    return;
  }
  
  let html = '<div class="slots-grid">';
  data.slots.forEach(slot => {
    const booked = data.booked.includes(slot);
    const label = new Date(`2000-01-01T${slot}`).toLocaleTimeString('en-IN', {hour:'2-digit',minute:'2-digit',hour12:true});
    html += `<div class="slot${booked?' booked':''}" onclick="${booked?'':''}" data-time="${slot}">${label}</div>`;
  });
  html += '</div>';
  document.getElementById('slotsContainer').innerHTML = html;
  
  document.querySelectorAll('.slot:not(.booked)').forEach(el => {
    el.addEventListener('click', () => {
      document.querySelectorAll('.slot').forEach(s => s.classList.remove('selected'));
      el.classList.add('selected');
      const time24 = el.dataset.time;
      document.getElementById('selected_time').value = time24;
      
      // Summary
      const dateFormatted = new Date(document.getElementById('dateInput').value + 'T00:00').toLocaleDateString('en-IN', {day:'numeric',month:'long',year:'numeric'});
      const timeLabel = el.textContent;
      document.getElementById('sumDoctor').textContent = doctorData.name || document.getElementById('doctorSelect').options[document.getElementById('doctorSelect').selectedIndex].dataset.name;
      document.getElementById('sumDate').textContent = dateFormatted;
      document.getElementById('sumTime').textContent = timeLabel;
      
      updateSteps(4);
    });
  });
}

// Init if doctor pre-selected
<?php if ($preDoctor && $selectedDoctor): ?>
document.addEventListener('DOMContentLoaded', () => {
  const docSel = document.getElementById('doctorSelect');
  doctorData = { id: <?= $preDoctor ?>, name: '<?= addslashes($selectedDoctor['name']) ?>', spec: '<?= addslashes($selectedDoctor['specialization']) ?>' };
  document.getElementById('dcName').textContent = doctorData.name;
  document.getElementById('dcSpec').textContent = doctorData.spec;
  document.getElementById('dcDays').textContent = 'Available: <?= $selectedDoctor['availability_days'] ?>';
  document.getElementById('dcAvatar').textContent = '<?= strtoupper(substr($selectedDoctor['name'], 3, 1)) ?>';
  document.getElementById('doctorCard').classList.remove('hidden');
  
  // Load doctors for this dept
  loadDoctors(<?= $selectedDoctor['department_id'] ?>).then(() => {
    document.getElementById('doctorSelect').value = <?= $preDoctor ?>;
    updateSteps(2);
  });
});
<?php else: ?>
updateSteps(1);
<?php endif; ?>
</script>
</body>
</html>
