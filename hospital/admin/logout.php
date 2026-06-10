<?php
require_once __DIR__ . '/../includes/auth.php';
logout();
header('Location: ' . APP_URL . '/admin/login.php');
exit;
