<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/database.php';

if (!isset($_SESSION['user'])) {
    redirect('auth/login.php');
}
$current_user = $_SESSION['user'];

function check_access($allowed_roles) {
    global $current_user;
    if (!in_array($current_user['role'], $allowed_roles)) {
        echo "<div style='font-family:sans-serif;text-align:center;margin-top:50px;'>";
        echo "<h2>Akses Ditolak</h2>";
        echo "<p>Anda tidak memiliki izin untuk mengakses halaman ini.</p>";
        echo "<a href='../dashboard/index.php'>Kembali ke Dashboard</a>";
        echo "</div>";
        exit;
    }
}

