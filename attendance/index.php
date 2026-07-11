<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin', 'kasir', 'trainer']);
$page_title='Absensi Member';
$extra_css = '<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css" rel="stylesheet">
<style>
  .select2-container .select2-selection--single { height: calc(2.25rem + 2px) !important; }
  .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered { line-height: calc(2.25rem + 2px) !important; }
  .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow { height: calc(2.25rem + 2px) !important; }
  body.dark-mode .select2-container--bootstrap4 .select2-selection { background:#2a2d3a; border-color:#444; color:#c9cdd6; }
  body.dark-mode .select2-container--bootstrap4 .select2-selection__rendered { color:#c9cdd6; }
  body.dark-mode .select2-dropdown { background:#2a2d3a; border-color:#444; color:#c9cdd6; }
  body.dark-mode .select2-container--bootstrap4 .select2-results__option { color:#c9cdd6; }
  body.dark-mode .select2-container--bootstrap4 .select2-results__option--highlighted { background:#4e73df; }
  body.dark-mode .select2-search__field { background:#1e2130; border-color:#444; color:#c9cdd6; }
</style>';
$action=$_GET['action']??'';
if($action==='checkin' && $_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $mid=(int)$_POST['member_id']; $tgl=date('Y-m-d'); $jam=date('H:i:s');
    $s=$conn->prepare("INSERT INTO absensi(member_id,tanggal,jam_masuk,status) VALUES(?,?,?,'hadir')");
    $s->bind_param('iss',$mid,$tgl,$jam); $s->execute(); $_SESSION['swal_success'] = 'Check-in berhasil!'; redirect('attendance/index.php');
}
if($action==='checkout'){ $id=(int)$_GET['id']; $jam=date('H:i:s'); $s=$conn->prepare("UPDATE absensi SET jam_keluar=?, status='selesai' WHERE id_absensi=?"); $s->bind_param('si',$jam,$id); $s->execute(); $_SESSION['swal_success'] = 'Check-out berhasil!'; redirect('attendance/index.php'); }
$members=$conn->query("SELECT id_member,kode_member,nama_lengkap FROM member WHERE status='aktif' ORDER BY nama_lengkap");
$rows=$conn->query("SELECT a.*, m.kode_member, m.nama_lengkap FROM absensi a JOIN member m ON a.member_id=m.id_member ORDER BY a.id_absensi DESC LIMIT 100");
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Absensi Member</h1>
<div class="row">
<div class="col-md-4"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary">Check In</h6></div><div class="card-body">
<form method="post" action="?action=checkin">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<div class="form-group"><label>Member</label><select name="member_id" id="select2-member" class="form-control" required><option value="">--Pilih--</option><?php while($m=$members->fetch_assoc()):?><option value="<?= $m['id_member'] ?>"><?= htmlspecialchars($m['kode_member'].' - '.$m['nama_lengkap']) ?></option><?php endwhile;?></select></div>
<button class="btn btn-success btn-block"><i class="fas fa-sign-in-alt"></i> Check In</button>
</form></div></div></div>
<div class="col-md-8"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary">Riwayat Absensi</h6></div><div class="card-body"><div class="table-responsive"><table class="table table-bordered datatable">
<thead><tr><th>Tgl</th><th>Member</th><th>Masuk</th><th>Keluar</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody><?php while($r=$rows->fetch_assoc()):?>
<tr><td><?= $r['tanggal'] ?></td><td><?= htmlspecialchars($r['kode_member'].' '.$r['nama_lengkap']) ?></td><td><?= $r['jam_masuk'] ?></td><td><?= $r['jam_keluar']??'-' ?></td>
<td><span class="badge badge-<?= $r['status']==='hadir'?'warning':'success' ?>"><?= $r['status'] ?></span></td>
<td><?php if($r['status']==='hadir'):?><a class="btn btn-sm btn-primary" href="?action=checkout&id=<?= $r['id_absensi'] ?>">Check Out</a><?php endif;?></td></tr>
<?php endwhile;?></tbody></table></div></div></div></div>
</div>
<?php include __DIR__.'/../layouts/footer.php';?>
<?php
$extra_js = '
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function(){
  $("#select2-member").select2({
    theme: "bootstrap4",
    placeholder: "-- Cari atau Pilih Member --",
    allowClear: true,
    width: "100%"
  });
});
</script>
';
echo $extra_js;
?>
