<?php
session_start();
require_once __DIR__ . '/config/database.php';
if (isset($_SESSION['user'])) redirect('dashboard/index.php');
redirect('auth/login.php');
