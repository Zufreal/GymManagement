<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin', 'owner']);
$page_title='Laporan';
$jenis=$_GET['jenis']??'pembayaran';
$dari=$_GET['dari']??date('Y-m-01');
$sampai=$_GET['sampai']??date('Y-m-d');
$export=$_GET['export']??'';

$title=''; $rows=null; $headers=[]; $allData=[];
if($jenis==='pembayaran'){
    $title='Laporan Pembayaran';
    $s=$conn->prepare("SELECT p.tanggal_bayar, m.kode_member, m.nama_lengkap, ms.nama_paket, p.jumlah_bayar, p.metode_pembayaran FROM pembayaran p LEFT JOIN member m ON p.member_id=m.id_member LEFT JOIN membership ms ON p.membership_id=ms.id_membership WHERE p.tanggal_bayar BETWEEN ? AND ? ORDER BY p.tanggal_bayar DESC");
    $s->bind_param('ss',$dari,$sampai); $s->execute(); $rows=$s->get_result();
    $headers=['Tanggal','Kode','Nama','Paket','Jumlah','Metode'];
} elseif($jenis==='member_aktif'){
    $title='Laporan Member Aktif';
    $rows=$conn->query("SELECT kode_member,nama_lengkap,jenis_kelamin,nomor_hp,tanggal_daftar,tanggal_berakhir FROM member WHERE status='aktif' ORDER BY nama_lengkap");
    $headers=['Kode','Nama','JK','HP','Daftar','Berakhir'];
} elseif($jenis==='member_baru'){
    $title='Laporan Member Baru';
    $s=$conn->prepare("SELECT kode_member,nama_lengkap,jenis_kelamin,nomor_hp,tanggal_daftar FROM member WHERE tanggal_daftar BETWEEN ? AND ? ORDER BY tanggal_daftar DESC");
    $s->bind_param('ss',$dari,$sampai); $s->execute(); $rows=$s->get_result();
    $headers=['Kode','Nama','JK','HP','Daftar'];
} elseif($jenis==='absensi'){
    $title='Laporan Absensi Member';
    $s=$conn->prepare("SELECT a.tanggal,m.kode_member,m.nama_lengkap,a.jam_masuk,a.jam_keluar FROM absensi a JOIN member m ON a.member_id=m.id_member WHERE a.tanggal BETWEEN ? AND ? ORDER BY a.tanggal DESC");
    $s->bind_param('ss',$dari,$sampai); $s->execute(); $rows=$s->get_result();
    $headers=['Tanggal','Kode','Nama','Masuk','Keluar'];
} elseif($jenis==='absensi_trainer'){
    $title='Laporan Absensi Trainer';
    $s=$conn->prepare("SELECT a.tanggal,t.nama_trainer,a.jam_masuk,a.jam_keluar FROM absensi_trainer a JOIN trainer t ON a.trainer_id=t.id_trainer WHERE a.tanggal BETWEEN ? AND ? ORDER BY a.tanggal DESC");
    $s->bind_param('ss',$dari,$sampai); $s->execute(); $rows=$s->get_result();
    $headers=['Tanggal','Trainer','Masuk','Keluar'];
}

// Buffer all rows for reuse (chart + table + summary)
if ($rows) {
    while ($r = $rows->fetch_assoc()) $allData[] = $r;
}

// Compute summaries & chart data
$summary_total = 0; $summary_count = count($allData);
$chartLabels = []; $chartValues = [];

if ($jenis === 'pembayaran') {
    $daily = [];
    foreach ($allData as $r) {
        $summary_total += (float)$r['jumlah_bayar'];
        $d = $r['tanggal_bayar'];
        if (!isset($daily[$d])) $daily[$d] = 0;
        $daily[$d] += (float)$r['jumlah_bayar'];
    }
    ksort($daily);
    $chartLabels = array_keys($daily);
    $chartValues = array_values($daily);
} elseif ($jenis === 'member_aktif' || $jenis === 'member_baru') {
    $genderCount = ['L' => 0, 'P' => 0];
    foreach ($allData as $r) {
        $g = $r['jenis_kelamin'] ?? '-';
        if (isset($genderCount[$g])) $genderCount[$g]++;
    }
    $chartLabels = ['Laki-laki', 'Perempuan'];
    $chartValues = [$genderCount['L'], $genderCount['P']];
} elseif ($jenis === 'absensi') {
    $daily = [];
    foreach ($allData as $r) {
        $d = $r['tanggal'];
        if (!isset($daily[$d])) $daily[$d] = 0;
        $daily[$d]++;
    }
    ksort($daily);
    $chartLabels = array_keys($daily);
    $chartValues = array_values($daily);
} elseif ($jenis === 'absensi_trainer') {
    $daily = [];
    foreach ($allData as $r) {
        $d = $r['tanggal'];
        if (!isset($daily[$d])) $daily[$d] = 0;
        $daily[$d]++;
    }
    ksort($daily);
    $chartLabels = array_keys($daily);
    $chartValues = array_values($daily);
}

// --- EXPORT: Excel ---
if($export==='excel'){
    require_once __DIR__.'/../vendor/autoload.php';
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle(substr($title, 0, 31));
    $col = 'A';
    foreach($headers as $h){ $sheet->setCellValue($col . '1', $h); $col++; }
    $rowNum = 2;
    foreach ($allData as $r) {
        $col = 'A';
        foreach($r as $v){ $sheet->setCellValue($col . $rowNum, $v); $col++; }
        $rowNum++;
    }
    $lastCol = $sheet->getHighestDataColumn(); $lastCol++;
    for ($c = 'A'; $c !== $lastCol; $c++) { $sheet->getColumnDimension($c)->setAutoSize(true); }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="'.$jenis.'_'.date('Ymd').'.xlsx"');
    header('Cache-Control: max-age=0');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// --- EXPORT: PDF (DomPDF) ---
if($export==='pdf'){
    require_once __DIR__.'/../vendor/dompdf/autoload.inc.php';
    $options = new \Dompdf\Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $dompdf = new \Dompdf\Dompdf($options);

    $html = '
    <!DOCTYPE html>
    <html lang="id">
    <head>
    <meta charset="UTF-8">
    <title>'.htmlspecialchars($title).'</title>
    <style>
        body { font-family: "Helvetica", Arial, sans-serif; color: #333; font-size: 11px; }
        .print-header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 15px; }
        .print-header h1 { margin: 0; font-size: 20px; }
        .print-header p { margin: 4px 0 0; font-size: 11px; color: #666; }
        .meta-info { width: 100%; margin-bottom: 10px; color: #555; }
        .meta-info td { padding: 0; }
        table.data-table { border-collapse: collapse; width: 100%; font-size: 10px; margin-bottom: 15px; }
        table.data-table th, table.data-table td { border: 1px solid #ddd; padding: 6px; }
        table.data-table th { background: #4e73df; color: #fff; text-align: left; }
        .summary-box { background: #f0f0f0; padding: 10px; border-left: 4px solid #4e73df; font-size: 11px; }
        .summary-box strong { color: #4e73df; }
    </style>
    </head>
    <body>
    <div class="print-header">
        <h1>AMBAGYM</h1>
        <p>Gym Management System</p>
    </div>
    <table class="meta-info">
        <tr>
            <td><strong>'.htmlspecialchars($title).'</strong></td>
            <td style="text-align: right;">Periode: '.htmlspecialchars($dari).' s/d '.htmlspecialchars($sampai).'</td>
        </tr>
    </table>
    <table class="data-table">
    <thead><tr>';
    foreach($headers as $h) $html .= "<th>".htmlspecialchars($h)."</th>";
    $html .= '</tr></thead><tbody>';
    foreach ($allData as $r) {
        $html .= "<tr>";
        foreach($r as $v) $html .= "<td>".htmlspecialchars((string)$v)."</td>";
        $html .= "</tr>";
    }
    $html .= '</tbody></table>
    <div class="summary-box">
        Total Data: <strong>'.$summary_count.'</strong> baris';
    if ($jenis === 'pembayaran') {
        $html .= ' &nbsp;|&nbsp; Total Pemasukan: <strong>'.rupiah($summary_total).'</strong>';
    }
    $html .= '</div>
    </body></html>';

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream($jenis."_".date('Ymd').".pdf", ["Attachment" => true]);
    exit;
}

// --- EXPORT: Print (Professional Layout) ---
if($export==='print'){
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($title) ?></title>
<style>
    @page { margin: 15mm 20mm; }
    body { font-family: 'Segoe UI', Arial, sans-serif; color: #333; padding: 0; margin: 0; }
    .print-header { text-align: center; border-bottom: 3px double #333; padding-bottom: 12px; margin-bottom: 15px; }
    .print-header h1 { margin: 0; font-size: 22px; letter-spacing: 1px; }
    .print-header p { margin: 4px 0 0; font-size: 12px; color: #666; }
    .meta-info { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 10px; color: #555; }
    table { border-collapse: collapse; width: 100%; font-size: 12px; }
    thead th { background: #4e73df; color: #fff; padding: 8px 10px; text-align: left; font-weight: 600; }
    tbody td { border-bottom: 1px solid #ddd; padding: 7px 10px; }
    tbody tr:nth-child(even) { background: #f8f9fc; }
    .summary-box { margin-top: 15px; padding: 10px 15px; background: #f0f0f0; border-left: 4px solid #4e73df; font-size: 13px; }
    .summary-box strong { color: #4e73df; }
    .print-footer { margin-top: 30px; text-align: center; font-size: 10px; color: #999; border-top: 1px solid #ddd; padding-top: 8px; }
    @media print { body { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; } }
</style>
</head>
<body>
<div class="print-header">
    <h1>🏋️ AMBAGYM</h1>
    <p>Gym Management System</p>
</div>
<div class="meta-info">
    <span><strong><?= htmlspecialchars($title) ?></strong></span>
    <span>Periode: <?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?></span>
</div>
<table>
<thead><tr><?php foreach($headers as $h) echo "<th>".htmlspecialchars($h)."</th>"; ?></tr></thead>
<tbody>
<?php foreach ($allData as $r) { echo "<tr>"; foreach($r as $v) echo "<td>".htmlspecialchars((string)$v)."</td>"; echo "</tr>"; } ?>
</tbody>
</table>
<div class="summary-box">
    Total Data: <strong><?= $summary_count ?></strong> baris
    <?php if ($jenis === 'pembayaran'): ?>
        &nbsp;|&nbsp; Total Pemasukan: <strong><?= rupiah($summary_total) ?></strong>
    <?php endif; ?>
</div>
<div class="print-footer">
    Dicetak pada: <?= date('d M Y H:i') ?> — AmbaGym Management System
</div>
<script>window.onload=function(){window.print();}</script>
</body>
</html>
<?php exit;
}

// --- WEB VIEW ---
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Laporan</h1>
</div>

<!-- Filter Form -->
<div class="card shadow mb-4">
<div class="card-body">
<form method="get" class="form-inline mb-0">
<select name="jenis" class="form-control mr-2 mb-2">
<option value="pembayaran" <?= $jenis==='pembayaran'?'selected':'' ?>>Pembayaran</option>
<option value="member_aktif" <?= $jenis==='member_aktif'?'selected':'' ?>>Member Aktif</option>
<option value="member_baru" <?= $jenis==='member_baru'?'selected':'' ?>>Member Baru</option>
<option value="absensi" <?= $jenis==='absensi'?'selected':'' ?>>Absensi Member</option>
<option value="absensi_trainer" <?= $jenis==='absensi_trainer'?'selected':'' ?>>Absensi Trainer</option>
</select>
<input type="date" name="dari" value="<?= htmlspecialchars($dari) ?>" class="form-control mr-2 mb-2">
<input type="date" name="sampai" value="<?= htmlspecialchars($sampai) ?>" class="form-control mr-2 mb-2">
<button class="btn btn-primary mr-2 mb-2"><i class="fas fa-filter mr-1"></i> Filter</button>
<a class="btn btn-success mr-1 mb-2" href="?jenis=<?= $jenis ?>&dari=<?= htmlspecialchars($dari) ?>&sampai=<?= htmlspecialchars($sampai) ?>&export=excel"><i class="fas fa-file-excel mr-1"></i> Excel</a>
<a class="btn btn-danger mr-1 mb-2" href="?jenis=<?= $jenis ?>&dari=<?= htmlspecialchars($dari) ?>&sampai=<?= htmlspecialchars($sampai) ?>&export=pdf"><i class="fas fa-file-pdf mr-1"></i> PDF</a>
<a class="btn btn-secondary mb-2" target="_blank" href="?jenis=<?= $jenis ?>&dari=<?= htmlspecialchars($dari) ?>&sampai=<?= htmlspecialchars($sampai) ?>&export=print"><i class="fas fa-print mr-1"></i> Print</a>
</form>
</div>
</div>

<!-- Summary Cards -->
<div class="row mb-4">
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Data</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $summary_count ?> <small class="text-muted">baris</small></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-list-ol fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <?php if ($jenis === 'pembayaran'): ?>
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Total Pemasukan Periode Ini</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= rupiah($summary_total) ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-money-bill-wave fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($jenis === 'member_aktif' || $jenis === 'member_baru'): ?>
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Komposisi Gender</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">L: <?= $chartValues[0] ?? 0 ?> | P: <?= $chartValues[1] ?? 0 ?></div>
                    </div>
                    <div class="col-auto"><i class="fas fa-venus-mars fa-2x text-gray-300"></i></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Chart & Table -->
<div class="row">
    <!-- Chart -->
    <div class="col-xl-5 col-lg-5 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    <?php
                    if ($jenis === 'pembayaran') echo 'Grafik Pendapatan Harian';
                    elseif ($jenis === 'member_aktif' || $jenis === 'member_baru') echo 'Komposisi Gender';
                    elseif ($jenis === 'absensi') echo 'Tren Check-in Harian';
                    elseif ($jenis === 'absensi_trainer') echo 'Tren Kehadiran Trainer';
                    ?>
                </h6>
            </div>
            <div class="card-body">
                <?php if (empty($chartValues) || array_sum($chartValues) == 0): ?>
                    <p class="text-muted text-center small mt-4">Tidak ada data untuk divisualisasikan pada periode ini.</p>
                <?php else: ?>
                    <canvas id="reportChart" style="max-height: 350px;"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="col-xl-7 col-lg-7 mb-4">
        <div class="card shadow h-100">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary"><?= htmlspecialchars($title) ?> <span class="text-muted small">(<?= htmlspecialchars($dari) ?> s/d <?= htmlspecialchars($sampai) ?>)</span></h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm" id="reportTable">
                        <thead class="thead-light">
                            <tr><?php foreach($headers as $h) echo "<th>".htmlspecialchars($h)."</th>"; ?></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($allData)): ?>
                                <tr><td colspan="<?= count($headers) ?>" class="text-center text-muted">Tidak ada data pada periode ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($allData as $r): ?>
                                    <tr>
                                        <?php foreach ($r as $k => $v): ?>
                                            <?php if ($k === 'jumlah_bayar'): ?>
                                                <td class="text-right"><?= rupiah($v) ?></td>
                                            <?php else: ?>
                                                <td><?= htmlspecialchars((string)$v) ?></td>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <?php if ($jenis === 'pembayaran' && $summary_total > 0): ?>
                        <tfoot>
                            <tr class="font-weight-bold bg-light">
                                <td colspan="4" class="text-right">TOTAL:</td>
                                <td class="text-right text-success"><?= rupiah($summary_total) ?></td>
                                <td></td>
                            </tr>
                        </tfoot>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$chartType = 'bar';
$chartColor = "'rgba(78, 115, 223, 0.8)'";
$chartBorderColor = "'rgba(78, 115, 223, 1)'";
if ($jenis === 'member_aktif' || $jenis === 'member_baru') {
    $chartType = 'doughnut';
    $chartColor = "['rgba(78, 115, 223, 0.8)', 'rgba(231, 74, 59, 0.8)']";
    $chartBorderColor = "['rgba(78, 115, 223, 1)', 'rgba(231, 74, 59, 1)']";
} elseif ($jenis === 'absensi' || $jenis === 'absensi_trainer') {
    $chartType = 'line';
    $chartColor = "'rgba(28, 200, 138, 0.2)'";
    $chartBorderColor = "'rgba(28, 200, 138, 1)'";
}

$chartLabel = $title;

$extra_js = "
<script src='".asset('vendor/chart.js/Chart.min.js')."'></script>
<script>
var ctx = document.getElementById('reportChart');
if (ctx) {
    new Chart(ctx, {
        type: '".$chartType."',
        data: {
            labels: ".json_encode($chartLabels).",
            datasets: [{
                label: '".addslashes($chartLabel)."',
                data: ".json_encode($chartValues).",
                backgroundColor: ".$chartColor.",
                borderColor: ".$chartBorderColor.",
                borderWidth: 1,
                fill: ".($chartType === 'line' ? 'true' : 'false').",
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            ".($chartType === 'doughnut' ? "
            plugins: {
                legend: { position: 'bottom' }
            }
            " : "
            scales: {
                yAxes: [{ ticks: { beginAtZero: true } }]
            }
            ")."
        }
    });
}
</script>";

include __DIR__.'/../layouts/footer.php';
?>
