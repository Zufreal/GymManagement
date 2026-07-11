<?php
require_once __DIR__ . '/../config/auth.php';
$page_title = 'Dashboard';

// Time-Based Greeting
$hour = date('H');
if ($hour < 11) $greeting = "Selamat Pagi";
elseif ($hour < 15) $greeting = "Selamat Siang";
elseif ($hour < 19) $greeting = "Selamat Sore";
else $greeting = "Selamat Malam";

// Metrik Global (Lama)
$total_member = $conn->query("SELECT COUNT(*) c FROM member")->fetch_assoc()['c'];
$total_trainer = $conn->query("SELECT COUNT(*) c FROM trainer")->fetch_assoc()['c'];
$pendapatan_bulan = $conn->query("SELECT COALESCE(SUM(jumlah_bayar),0) s FROM pembayaran WHERE MONTH(tanggal_bayar)=MONTH(CURDATE()) AND YEAR(tanggal_bayar)=YEAR(CURDATE())")->fetch_assoc()['s'];

// Metrik Growth (Bulan lalu vs Bulan ini)
$pendapatan_bulan_lalu = $conn->query("SELECT COALESCE(SUM(jumlah_bayar),0) s FROM pembayaran WHERE MONTH(tanggal_bayar)=MONTH(CURDATE() - INTERVAL 1 MONTH) AND YEAR(tanggal_bayar)=YEAR(CURDATE() - INTERVAL 1 MONTH)")->fetch_assoc()['s'];
$growth_rev = 0;
if ($pendapatan_bulan_lalu > 0) {
    $growth_rev = (($pendapatan_bulan - $pendapatan_bulan_lalu) / $pendapatan_bulan_lalu) * 100;
} elseif ($pendapatan_bulan > 0) {
    $growth_rev = 100; // Jika bulan lalu 0 tapi sekarang ada pendapatan
}

// Metrik Hari Ini
$checkin_hari_ini = $conn->query("SELECT COUNT(*) c FROM absensi WHERE tanggal=CURDATE()")->fetch_assoc()['c'];
$member_baru_hari_ini = $conn->query("SELECT COUNT(*) c FROM member WHERE tanggal_daftar=CURDATE()")->fetch_assoc()['c'];
$pendapatan_hari_ini = $conn->query("SELECT COALESCE(SUM(jumlah_bayar),0) s FROM pembayaran WHERE tanggal_bayar=CURDATE()")->fetch_assoc()['s'];

// Expiring Membership
$expiring = $conn->query("SELECT kode_member, nama_lengkap, tanggal_berakhir FROM member WHERE status='aktif' AND tanggal_berakhir BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY tanggal_berakhir ASC LIMIT 5");

// Jadwal Hari Ini
$days_id = ['Sunday'=>'Minggu', 'Monday'=>'Senin', 'Tuesday'=>'Selasa', 'Wednesday'=>'Rabu', 'Thursday'=>'Kamis', 'Friday'=>'Jumat', 'Saturday'=>'Sabtu'];
$hari_ini = $days_id[date('l')];
$jadwal_hari_ini = $conn->query("SELECT j.nama_kelas, j.jam_mulai, j.jam_selesai, t.nama_trainer FROM jadwal j JOIN trainer t ON j.trainer_id = t.id_trainer WHERE j.hari = '$hari_ini' ORDER BY j.jam_mulai ASC");

// Log Aktivitas Terbaru (Check-in & Pembayaran - 5 terbaru)
$query_log = "
  (SELECT 'checkin' as type, m.nama_lengkap, a.jam_masuk as waktu, a.tanggal as tgl, '' as info 
   FROM absensi a JOIN member m ON a.member_id = m.id_member)
  UNION ALL
  (SELECT 'payment' as type, m.nama_lengkap, p.created_at as waktu, p.tanggal_bayar as tgl, p.jumlah_bayar as info 
   FROM pembayaran p JOIN member m ON p.member_id = m.id_member)
  ORDER BY tgl DESC, waktu DESC LIMIT 6
";
$log_aktivitas = $conn->query($query_log);

// chart data: revenue last 6 months
$chartLabels = []; $chartData = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i month"));
    $chartLabels[] = date('M Y', strtotime("-$i month"));
    $stmt = $conn->prepare("SELECT COALESCE(SUM(jumlah_bayar),0) s FROM pembayaran WHERE DATE_FORMAT(tanggal_bayar,'%Y-%m')=?");
    $stmt->bind_param('s', $ym);
    $stmt->execute();
    $chartData[] = (float)$stmt->get_result()->fetch_assoc()['s'];
}
$newMemberLabels = []; $newMemberData = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i month"));
    $newMemberLabels[] = date('M Y', strtotime("-$i month"));
    $stmt = $conn->prepare("SELECT COUNT(*) c FROM member WHERE DATE_FORMAT(tanggal_daftar,'%Y-%m')=?");
    $stmt->bind_param('s', $ym);
    $stmt->execute();
    $newMemberData[] = (int)$stmt->get_result()->fetch_assoc()['c'];
}

include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidebar.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<!-- Header & Quick Actions -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800"><?= $greeting ?>, <?= htmlspecialchars($_SESSION['user']['nama']) ?>!</h1>
    <div>
        <a href="<?= base_url('member/create.php') ?>" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm"><i class="fas fa-user-plus fa-sm text-white-50 mr-1"></i> Tambah Member</a>
        <a href="<?= base_url('payment/index.php') ?>" class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm mx-1"><i class="fas fa-money-bill-wave fa-sm text-white-50 mr-1"></i> Catat Pembayaran</a>
        <a href="<?= base_url('attendance/index.php') ?>" class="d-none d-sm-inline-block btn btn-sm btn-info shadow-sm"><i class="fas fa-check-circle fa-sm text-white-50 mr-1"></i> Absensi Member</a>
    </div>
</div>

<!-- Metrik Hari Ini -->
<div class="row">
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Check-in Hari Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $checkin_hari_ini ?> <small class="text-muted">Orang</small></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-walking fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Pendapatan Hari Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= rupiah($pendapatan_hari_ini) ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-wallet fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Member Baru Hari Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $member_baru_hari_ini ?> <small class="text-muted">Orang</small></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-user-plus fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Metrik Bulanan -->
<div class="row">
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Pendapatan Bulan Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800 mb-1"><?= rupiah($pendapatan_bulan) ?></div>
                        <?php if ($growth_rev >= 0): ?>
                            <span class="text-success small"><i class="fas fa-arrow-up"></i> <?= number_format($growth_rev, 1) ?>% dari bulan lalu</span>
                        <?php else: ?>
                            <span class="text-danger small"><i class="fas fa-arrow-down"></i> <?= number_format(abs($growth_rev), 1) ?>% dari bulan lalu</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-auto"><i class="fas fa-money-bill-wave fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Member Keseluruhan</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_member ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-users fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-md-12 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Total Trainer Aktif</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_trainer ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-user-tie fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Log Aktivitas -->
    <div class="col-xl-4 col-lg-5 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Aktivitas Terbaru</h6>
            </div>
            <div class="card-body">
                <?php if ($log_aktivitas->num_rows === 0): ?>
                    <p class="text-muted small text-center">Belum ada aktivitas.</p>
                <?php else: ?>
                    <div class="timeline-small">
                        <?php while ($log = $log_aktivitas->fetch_assoc()): ?>
                            <div class="mb-3 d-flex align-items-start">
                                <?php if ($log['type'] === 'checkin'): ?>
                                    <div class="bg-info text-white rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; min-width:35px;"><i class="fas fa-walking"></i></div>
                                    <div>
                                        <div class="small font-weight-bold text-gray-800"><?= htmlspecialchars($log['nama_lengkap']) ?> <span class="font-weight-normal text-muted">check-in</span></div>
                                        <div class="text-xs text-muted"><?= date('d M, H:i', strtotime($log['waktu'])) ?></div>
                                    </div>
                                <?php else: ?>
                                    <div class="bg-success text-white rounded-circle mr-3 d-flex align-items-center justify-content-center" style="width: 35px; height: 35px; min-width:35px;"><i class="fas fa-money-bill-wave"></i></div>
                                    <div>
                                        <div class="small font-weight-bold text-gray-800"><?= htmlspecialchars($log['nama_lengkap']) ?> <span class="font-weight-normal text-muted">bayar <?= rupiah($log['info']) ?></span></div>
                                        <div class="text-xs text-muted"><?= date('d M, H:i', strtotime($log['waktu'])) ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Jadwal Hari Ini -->
    <div class="col-xl-4 col-lg-7 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Jadwal Kelas (<?= $hari_ini ?>)</h6>
            </div>
            <div class="card-body">
                <?php if ($jadwal_hari_ini->num_rows === 0): ?>
                    <p class="text-muted small text-center">Tidak ada jadwal kelas hari ini.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php while ($j = $jadwal_hari_ini->fetch_assoc()): ?>
                            <li class="list-group-item px-0">
                                <div class="font-weight-bold"><?= htmlspecialchars($j['nama_kelas']) ?></div>
                                <div class="small text-muted"><i class="far fa-clock mr-1"></i> <?= substr($j['jam_mulai'], 0, 5) ?> - <?= substr($j['jam_selesai'], 0, 5) ?></div>
                                <div class="small text-muted"><i class="fas fa-user-tie mr-1"></i> <?= htmlspecialchars($j['nama_trainer']) ?></div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Membership Akan Habis -->
    <div class="col-xl-4 col-lg-12 mb-4">
        <div class="card border-bottom-danger shadow h-100">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-danger">Membership Segera Habis</h6>
            </div>
            <div class="card-body">
                <?php if ($expiring->num_rows === 0): ?>
                    <p class="text-muted small text-center">Aman. Tidak ada yang segera habis.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php while ($r = $expiring->fetch_assoc()): 
                            $days = (strtotime($r['tanggal_berakhir']) - time()) / 86400;
                            $ds = ($days <= 0) ? 'Hari Ini' : ceil($days).' Hari Lagi';
                        ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="font-weight-bold small"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                                    <div class="text-xs text-muted"><?= htmlspecialchars($r['kode_member']) ?></div>
                                </div>
                                <span class="badge badge-danger badge-pill"><?= $ds ?></span>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
  <div class="col-xl-8 col-lg-7"><div class="card shadow mb-4"><div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Tren Pendapatan 6 Bulan</h6></div><div class="card-body"><canvas id="revenueChart"></canvas></div></div></div>
  <div class="col-xl-4 col-lg-5"><div class="card shadow mb-4"><div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Member Baru per Bulan</h6></div><div class="card-body"><canvas id="memberChart"></canvas></div></div></div>
</div>

<?php $extra_js = "
<script src='".asset('vendor/chart.js/Chart.min.js')."'></script>
<script>
new Chart(document.getElementById('revenueChart'),{type:'line',data:{labels:".json_encode($chartLabels).",datasets:[{label:'Pendapatan',data:".json_encode($chartData).",borderColor:'#4e73df',backgroundColor:'rgba(78,115,223,0.1)',fill:true,tension:0.3}]},options:{responsive:true,maintainAspectRatio:false}});
new Chart(document.getElementById('memberChart'),{type:'bar',data:{labels:".json_encode($newMemberLabels).",datasets:[{label:'Member Baru',data:".json_encode($newMemberData).",backgroundColor:'#1cc88a'}]},options:{responsive:true,maintainAspectRatio:false}});
</script>";
include __DIR__ . '/../layouts/footer.php';
