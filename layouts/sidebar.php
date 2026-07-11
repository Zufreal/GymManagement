<?php
$current = basename($_SERVER['SCRIPT_NAME']);
$dir = basename(dirname($_SERVER['SCRIPT_NAME']));
function nav_active($d, $current_dir) { return $d === $current_dir ? 'active' : ''; }
?>
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
  <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= base_url('dashboard/index.php') ?>">
    <div class="sidebar-brand-icon"><i class="fas fa-dumbbell"></i></div>
    <div class="sidebar-brand-text mx-3"><?= htmlspecialchars($gym_settings['gym_name'] ?? 'AmbaGym') ?> Admin</div>
  </a>
  <hr class="sidebar-divider my-0">
  <li class="nav-item <?= nav_active('dashboard', $dir) ?>">
    <a class="nav-link" href="<?= base_url('dashboard/index.php') ?>"><i class="fas fa-fw fa-tachometer-alt"></i><span>Dashboard</span></a>
  </li>
  <hr class="sidebar-divider">
  <div class="sidebar-heading">Master Data</div>
  <?php if (in_array($current_user['role'], ['admin', 'kasir', 'owner'])): ?>
  <li class="nav-item <?= nav_active('member', $dir) ?>"><a class="nav-link" href="<?= base_url('member/index.php') ?>"><i class="fas fa-fw fa-users"></i><span>Member</span></a></li>
  <?php endif; ?>
  <?php if (in_array($current_user['role'], ['admin', 'owner'])): ?>
  <li class="nav-item <?= nav_active('trainer', $dir) ?>"><a class="nav-link" href="<?= base_url('trainer/index.php') ?>"><i class="fas fa-fw fa-user-tie"></i><span>Trainer</span></a></li>
  <?php endif; ?>
  <?php if (in_array($current_user['role'], ['admin', 'kasir', 'owner'])): ?>
  <li class="nav-item <?= nav_active('membership', $dir) ?>"><a class="nav-link" href="<?= base_url('membership/index.php') ?>"><i class="fas fa-fw fa-id-card"></i><span>Membership</span></a></li>
  <?php endif; ?>
  <?php if (in_array($current_user['role'], ['admin', 'owner'])): ?>
  <li class="nav-item <?= nav_active('package', $dir) ?>"><a class="nav-link" href="<?= base_url('package/index.php') ?>"><i class="fas fa-fw fa-box"></i><span>Paket Gym</span></a></li>
  <?php endif; ?>

  <hr class="sidebar-divider">
  <div class="sidebar-heading">Transaksi</div>
  <?php if (in_array($current_user['role'], ['admin', 'kasir'])): ?>
  <li class="nav-item <?= nav_active('payment', $dir) ?>"><a class="nav-link" href="<?= base_url('payment/index.php') ?>"><i class="fas fa-fw fa-money-bill"></i><span>Pembayaran</span></a></li>
  <?php endif; ?>
  <?php if (in_array($current_user['role'], ['admin', 'kasir', 'trainer'])): ?>
  <li class="nav-item <?= nav_active('attendance', $dir) ?>"><a class="nav-link" href="<?= base_url('attendance/index.php') ?>"><i class="fas fa-fw fa-check-square"></i><span>Absensi Member</span></a></li>
  <?php endif; ?>
  <?php if (in_array($current_user['role'], ['admin', 'trainer'])): ?>
  <li class="nav-item <?= nav_active('trainer_attendance', $dir) ?>"><a class="nav-link" href="<?= base_url('trainer_attendance/index.php') ?>"><i class="fas fa-fw fa-clipboard-check"></i><span>Absensi Trainer</span></a></li>
  <?php endif; ?>

  <hr class="sidebar-divider">
  <?php if (in_array($current_user['role'], ['admin', 'trainer'])): ?>
  <li class="nav-item <?= nav_active('schedule', $dir) ?>"><a class="nav-link" href="<?= base_url('schedule/index.php') ?>"><i class="fas fa-fw fa-calendar-alt"></i><span>Jadwal Latihan</span></a></li>
  <?php endif; ?>
  <?php if (in_array($current_user['role'], ['admin', 'owner'])): ?>
  <li class="nav-item <?= nav_active('reports', $dir) ?>"><a class="nav-link" href="<?= base_url('reports/index.php') ?>"><i class="fas fa-fw fa-file-alt"></i><span>Laporan</span></a></li>
  <?php endif; ?>
  <?php if (in_array($current_user['role'], ['admin', 'owner'])): ?>
  <li class="nav-item <?= nav_active('user', $dir) ?>"><a class="nav-link" href="<?= base_url('user/index.php') ?>"><i class="fas fa-fw fa-user-cog"></i><span>User Management</span></a></li>
  <li class="nav-item <?= nav_active('settings', $dir) ?>"><a class="nav-link" href="<?= base_url('settings/index.php') ?>"><i class="fas fa-fw fa-cogs"></i><span>Settings</span></a></li>
  <?php endif; ?>

  <hr class="sidebar-divider d-none d-md-block">
  <div class="text-center d-none d-md-inline"><button class="rounded-circle border-0" id="sidebarToggle"></button></div>
</ul>
<div id="content-wrapper" class="d-flex flex-column">
<div id="content">
