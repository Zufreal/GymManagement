<?php
// Konfigurasi koneksi database MySQL
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'db_gym';

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die('Koneksi database gagal: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// helper: base url sederhana
if (!function_exists('base_url')) {
    function base_url($path = '') {
        $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/\\'));
        $projectRoot = str_replace('\\', '/', dirname(__DIR__)); // .../gym-management
        $root = str_replace($docRoot, '', $projectRoot);
        return rtrim($root, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset($path) { return base_url('assets/' . ltrim($path, '/')); }
}

if (!function_exists('redirect')) {
    function redirect($path) { header('Location: ' . base_url($path)); exit; }
}

if (!function_exists('rupiah')) {
    function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
}

if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = sanitize_input($value);
            }
            return $data;
        }
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            die('CSRF token validation failed.');
        }
    }
}

// Load global settings
$gym_settings = [];
$res_settings = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($res_settings) {
    while ($r = $res_settings->fetch_assoc()) {
        $gym_settings[$r['setting_key']] = $r['setting_value'];
    }
}
// Set defaults if missing
$gym_settings['gym_name'] = $gym_settings['gym_name'] ?? 'AmbaGym';
$gym_settings['gym_address'] = $gym_settings['gym_address'] ?? '';
$gym_settings['gym_phone'] = $gym_settings['gym_phone'] ?? '';
$gym_settings['operational_hours'] = $gym_settings['operational_hours'] ?? '';
