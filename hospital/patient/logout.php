<?php
require_once __DIR__ . '/../includes/auth.php';
logout();
header('Location: ' . APP_URL . '/patient/login.php');
exit;
