<?php
// Query untuk notifikasi (member yang akan habis masa aktifnya dalam 7 hari ke depan)
$notif_query = $conn->query("SELECT kode_member, nama_lengkap, tanggal_berakhir FROM member WHERE status = 'aktif' AND tanggal_berakhir BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY tanggal_berakhir ASC");
$notif_count = $notif_query->num_rows;
?>
<nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
  <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3"><i class="fa fa-bars"></i></button>
  <ul class="navbar-nav ml-auto">
    
    <!-- Dark Mode Toggle -->
    <li class="nav-item mx-1 d-flex align-items-center">
      <button id="darkModeToggle" class="dark-mode-toggle" title="Toggle Dark Mode">
        <i class="fas fa-moon"></i>
      </button>
    </li>
    
    <!-- Notification Bell -->
    <li class="nav-item dropdown no-arrow mx-1">
      <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
        <i class="fas fa-bell fa-fw"></i>
        <?php if ($notif_count > 0): ?>
            <span class="badge badge-danger badge-counter"><?= $notif_count ?></span>
        <?php endif; ?>
      </a>
      <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="alertsDropdown">
        <h6 class="dropdown-header">Notifikasi Masa Aktif Member</h6>
        <?php if ($notif_count > 0): ?>
            <?php while($n = $notif_query->fetch_assoc()): 
                $days = (strtotime($n['tanggal_berakhir']) - time()) / (60 * 60 * 24);
                $days_str = ($days <= 0) ? 'Hari ini' : ceil($days) . ' hari lagi';
            ?>
                <a class="dropdown-item d-flex align-items-center" href="<?= base_url('member/index.php') ?>">
                    <div class="mr-3">
                        <div class="icon-circle bg-warning">
                            <i class="fas fa-exclamation-triangle text-white"></i>
                        </div>
                    </div>
                    <div>
                        <div class="small text-gray-500">Berakhir: <?= date('d M Y', strtotime($n['tanggal_berakhir'])) ?> (<?= $days_str ?>)</div>
                        <span class="font-weight-bold"><?= htmlspecialchars($n['nama_lengkap']) ?> (<?= htmlspecialchars($n['kode_member']) ?>)</span>
                    </div>
                </a>
            <?php endwhile; ?>
        <?php else: ?>
            <a class="dropdown-item text-center small text-gray-500" href="#">Belum ada notifikasi baru.</a>
        <?php endif; ?>
      </div>
    </li>

    <div class="topbar-divider d-none d-sm-block"></div>

    <!-- User Information -->
    <li class="nav-item dropdown no-arrow">
      <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
        <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= htmlspecialchars($_SESSION['user']['nama']) ?> (<?= $_SESSION['user']['role'] ?>)</span>
        <?php if (!empty($_SESSION['user']['foto'])): ?>
            <img class="img-profile rounded-circle" src="<?= base_url($_SESSION['user']['foto']) ?>" style="object-fit: cover;">
        <?php else: ?>
            <img class="img-profile rounded-circle" src="<?= asset('img/undraw_profile.svg') ?>">
        <?php endif; ?>
      </a>
      <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
        <a class="dropdown-item" href="<?= base_url('profile/index.php') ?>">
          <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i> Profil Saya
        </a>
        <a class="dropdown-item" href="<?= base_url('profile/password.php') ?>">
          <i class="fas fa-key fa-sm fa-fw mr-2 text-gray-400"></i> Ubah Password
        </a>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="<?= base_url('auth/logout.php') ?>">
          <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i> Logout
        </a>
      </div>
    </li>
  </ul>
</nav>
<div class="container-fluid">
