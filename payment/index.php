<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin', 'kasir']);
$page_title='Pembayaran';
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
$action=$_GET['action']??''; $id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $mid=(int)$_POST['member_id']; $msid=(int)$_POST['membership_id']?:null; $pid=(int)$_POST['paket_id']?:null;
    $tgl=$_POST['tanggal_bayar']; $jml=(float)$_POST['jumlah_bayar']; $met=$_POST['metode_pembayaran']; $ket=trim($_POST['keterangan']);
    if($id){$s=$conn->prepare("UPDATE pembayaran SET member_id=?,membership_id=?,paket_id=?,tanggal_bayar=?,jumlah_bayar=?,metode_pembayaran=?,keterangan=? WHERE id_pembayaran=?"); $s->bind_param('iiisdssi',$mid,$msid,$pid,$tgl,$jml,$met,$ket,$id);}
    else {$s=$conn->prepare("INSERT INTO pembayaran(member_id,membership_id,paket_id,tanggal_bayar,jumlah_bayar,metode_pembayaran,keterangan) VALUES(?,?,?,?,?,?,?)"); $s->bind_param('iiisdss',$mid,$msid,$pid,$tgl,$jml,$met,$ket);}
    $s->execute();
    $new_id = $id ?: $conn->insert_id;
    // jika ada membership, perpanjang masa berlaku member
    if($msid && !$id){
        $stmt_d = $conn->prepare("SELECT durasi FROM membership WHERE id_membership=?");
        $stmt_d->bind_param('i', $msid);
        $stmt_d->execute();
        $d = $stmt_d->get_result()->fetch_assoc();
        if($d){
            $newEnd=date('Y-m-d',strtotime($tgl.' +'.$d['durasi'].' days'));
            $u=$conn->prepare("UPDATE member SET tanggal_berakhir=?, membership_id=?, status='aktif' WHERE id_member=?");
            $u->bind_param('sii',$newEnd,$msid,$mid); $u->execute();
        }
    }
    if ($id) {
        $_SESSION['swal_success'] = 'Data pembayaran berhasil diupdate.';
        redirect('payment/index.php');
    } else {
        $_SESSION['swal_success'] = 'Data pembayaran berhasil ditambahkan.';
        redirect('payment/receipt.php?id=' . $new_id);
    }
}
if($action==='delete' && $id){ $s=$conn->prepare("DELETE FROM pembayaran WHERE id_pembayaran=?"); $s->bind_param('i',$id); if($s->execute()) { $_SESSION['swal_success'] = 'Data pembayaran berhasil dihapus.'; } else { $_SESSION['swal_error'] = 'Gagal menghapus data pembayaran.'; } redirect('payment/index.php');}
$edit=null; if($action==='edit' && $id){ $s=$conn->prepare("SELECT * FROM pembayaran WHERE id_pembayaran=?"); $s->bind_param('i',$id); $s->execute(); $edit=$s->get_result()->fetch_assoc(); }
$members=$conn->query("SELECT id_member,kode_member,nama_lengkap FROM member ORDER BY nama_lengkap");
$ms=$conn->query("SELECT id_membership,nama_paket,harga FROM membership WHERE status='aktif'");
$pk=$conn->query("SELECT id_paket,nama_paket,harga FROM paket WHERE status='aktif'");
$rows=$conn->query("SELECT p.*, m.kode_member, m.nama_lengkap, ms.nama_paket AS ms_nama FROM pembayaran p LEFT JOIN member m ON p.member_id=m.id_member LEFT JOIN membership ms ON p.membership_id=ms.id_membership ORDER BY p.id_pembayaran DESC");
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Pembayaran</h1>
<div class="row">
<div class="col-md-5"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary"><?= $edit?'Edit':'Tambah' ?> Pembayaran</h6></div><div class="card-body">
<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<div class="form-group"><label>Member *</label><select name="member_id" id="select2-member" class="form-control" required><option value="">--Pilih--</option><?php while($m=$members->fetch_assoc()):?><option value="<?= $m['id_member'] ?>" <?= ($edit['member_id']??0)==$m['id_member']?'selected':'' ?>><?= htmlspecialchars($m['kode_member'].' - '.$m['nama_lengkap']) ?></option><?php endwhile;?></select></div>
<div class="form-group"><label>Membership</label><select name="membership_id" class="form-control"><option value="">-</option><?php while($x=$ms->fetch_assoc()):?><option value="<?= $x['id_membership'] ?>" data-harga="<?= $x['harga'] ?>" <?= ($edit['membership_id']??0)==$x['id_membership']?'selected':'' ?>><?= htmlspecialchars($x['nama_paket']) ?> - <?= rupiah($x['harga']) ?></option><?php endwhile;?></select></div>
<div class="form-group"><label>Paket Gym</label><select name="paket_id" class="form-control"><option value="">-</option><?php while($x=$pk->fetch_assoc()):?><option value="<?= $x['id_paket'] ?>" <?= ($edit['paket_id']??0)==$x['id_paket']?'selected':'' ?>><?= htmlspecialchars($x['nama_paket']) ?> - <?= rupiah($x['harga']) ?></option><?php endwhile;?></select></div>
<div class="form-row"><div class="form-group col-md-6"><label>Tanggal *</label><input type="date" name="tanggal_bayar" class="form-control" required value="<?= $edit['tanggal_bayar']??date('Y-m-d') ?>"></div>
<div class="form-group col-md-6"><label>Jumlah *</label><input type="number" name="jumlah_bayar" step="0.01" class="form-control" required value="<?= $edit['jumlah_bayar']??'' ?>"></div></div>
<div class="form-group"><label>Metode *</label><select name="metode_pembayaran" class="form-control" required><?php foreach(['cash','transfer','qris'] as $m):?><option value="<?= $m ?>" <?= ($edit['metode_pembayaran']??'')==$m?'selected':'' ?>><?= ucfirst($m) ?></option><?php endforeach;?></select></div>
<div class="form-group"><label>Keterangan</label><textarea name="keterangan" class="form-control"><?= htmlspecialchars($edit['keterangan']??'') ?></textarea></div>
<button class="btn btn-primary"><?= $edit?'Update':'Simpan' ?></button>
</form></div></div></div>
<div class="col-md-7"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary">Riwayat Pembayaran</h6></div><div class="card-body"><div class="table-responsive"><table class="table table-bordered datatable">
<thead><tr><th>Tgl</th><th>Member</th><th>Paket</th><th>Jumlah</th><th>Metode</th><th>Aksi</th></tr></thead>
<tbody><?php while($r=$rows->fetch_assoc()):?>
<tr><td><?= $r['tanggal_bayar'] ?></td><td><?= htmlspecialchars($r['kode_member'].' '.$r['nama_lengkap']) ?></td><td><?= htmlspecialchars($r['ms_nama']??'-') ?></td><td><?= rupiah($r['jumlah_bayar']) ?></td><td><?= $r['metode_pembayaran'] ?></td>
<td><a class="btn btn-sm btn-secondary" href="<?= base_url('payment/receipt.php?id='.$r['id_pembayaran']) ?>" target="_blank" title="Cetak Struk"><i class="fas fa-receipt"></i></a> <a class="btn btn-sm btn-info" href="?action=edit&id=<?= $r['id_pembayaran'] ?>"><i class="fas fa-edit"></i></a> <a class="btn btn-sm btn-danger btn-delete" href="?action=delete&id=<?= $r['id_pembayaran'] ?>"><i class="fas fa-trash"></i></a></td></tr>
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
