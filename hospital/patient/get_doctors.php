<?php
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json');

$deptId = (int)($_GET['dept'] ?? 0);
if (!$deptId) { echo '[]'; exit; }

$db   = getDB();
$stmt = $db->prepare("SELECT id, name, specialization, qualification, experience_years, availability_days, start_time, end_time, slot_duration FROM doctors WHERE department_id = ? AND is_active = 1 ORDER BY name");
$stmt->execute([$deptId]);
echo json_encode($stmt->fetchAll());
