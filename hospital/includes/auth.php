<?php
require_once __DIR__ . '/config.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Auth helpers ──────────────────────────────────────────────────

function isPatientLoggedIn(): bool {
    return isset($_SESSION['patient_id']) && !empty($_SESSION['patient_id']);
}

function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requirePatientLogin(): void {
    if (!isPatientLoggedIn()) {
        header('Location: ' . APP_URL . '/patient/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireAdminLogin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

function loginPatient(array $patient): void {
    $_SESSION['patient_id']   = $patient['id'];
    $_SESSION['patient_name'] = $patient['name'];
    $_SESSION['patient_email']= $patient['email'];
}

function loginAdmin(array $admin): void {
    $_SESSION['admin_id']   = $admin['id'];
    $_SESSION['admin_name'] = $admin['name'];
    $_SESSION['admin_role'] = $admin['role'];
}

function logout(): void {
    session_destroy();
    session_start();
    session_regenerate_id(true);
}

// ── CSRF ──────────────────────────────────────────────────────────

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Flash messages ────────────────────────────────────────────────

function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function flashHtml(): string {
    $f = getFlash();
    if (!$f) return '';
    $icon = $f['type'] === 'success' ? '✓' : ($f['type'] === 'error' ? '✗' : 'ℹ');
    return "<div class=\"flash flash-{$f['type']}\"><span>{$icon}</span> " . htmlspecialchars($f['msg']) . "</div>";
}

// ── Sanitize ──────────────────────────────────────────────────────

function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function post(string $key, string $default = ''): string {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

function get(string $key, string $default = ''): string {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}
