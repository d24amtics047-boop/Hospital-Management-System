<?php
// Admin shared navigation sidebar
$currentPage = basename($_SERVER['PHP_SELF']);
function isActive(string $page): string {
    global $currentPage;
    return $currentPage === $page ? ' active' : '';
}
?>
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-brand">
      <span class="cross">✚</span> <?= APP_NAME ?> <small style="opacity:.6;font-weight:400;font-size:.75rem;">Admin</small>
    </a>
    <ul class="nav-links">
      <li><a href="<?= APP_URL ?>" target="_blank">View Site</a></li>
      <li><span style="color:rgba(255,255,255,.5);font-size:.85rem;">👤 <?= clean($_SESSION['admin_name']) ?></span></li>
      <li><a href="<?= APP_URL ?>/admin/logout.php">Sign Out</a></li>
    </ul>
  </div>
</nav>

<div class="admin-layout">
  <aside class="sidebar">
    <div class="sidebar-section">Overview</div>
    <a href="<?= APP_URL ?>/admin/dashboard.php" class="<?= isActive('dashboard.php') ?>">📊 Dashboard</a>

    <div class="sidebar-section">Appointments</div>
    <a href="<?= APP_URL ?>/admin/appointments.php" class="<?= isActive('appointments.php') ?>">📅 All Appointments</a>

    <div class="sidebar-section">Management</div>
    <a href="<?= APP_URL ?>/admin/doctors.php" class="<?= isActive('doctors.php') ?>">👨‍⚕️ Doctors</a>
    <a href="<?= APP_URL ?>/admin/patients.php" class="<?= isActive('patients.php') ?>">🧑‍🤝‍🧑 Patients</a>
    <a href="<?= APP_URL ?>/admin/departments.php" class="<?= isActive('departments.php') ?>">🏥 Departments</a>
  </aside>

  <div class="admin-content">
