<?php
// One-time installer: jalankan sekali via browser untuk membuat database & user awal
require_once __DIR__ . '/config/database.php';

$pwd = password_hash('admin123', PASSWORD_DEFAULT);

$conn->query("UPDATE users SET password = '" . $conn->real_escape_string($pwd) . "'");

echo "Password semua user di-reset ke <b>admin123</b>. Hapus file install.php setelah ini.";
