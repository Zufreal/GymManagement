<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin', 'trainer']);
$page_title='Jadwal Latihan';
$action=$_GET['action']??''; $id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $tid=(int)$_POST['trainer_id']; $nama=trim($_POST['nama_kelas']); $hari=$_POST['hari']; $jm=$_POST['jam_mulai']; $js=$_POST['jam_selesai']; $kap=(int)$_POST['kapasitas'];
    if($id){$s=$conn->prepare("UPDATE jadwal SET trainer_id=?,nama_kelas=?,hari=?,jam_mulai=?,jam_selesai=?,kapasitas=? WHERE id_jadwal=?"); $s->bind_param('issssii',$tid,$nama,$hari,$jm,$js,$kap,$id);}
    else {$s=$conn->prepare("INSERT INTO jadwal(trainer_id,nama_kelas,hari,jam_mulai,jam_selesai,kapasitas) VALUES(?,?,?,?,?,?)"); $s->bind_param('issssi',$tid,$nama,$hari,$jm,$js,$kap);}
    if($s->execute()) { $_SESSION['swal_success'] = $id ? 'Data jadwal berhasil diupdate.' : 'Data jadwal berhasil ditambahkan.'; }
    else { $_SESSION['swal_error'] = 'Gagal menyimpan data jadwal.'; }
    redirect('schedule/index.php');
}
if($action==='delete' && $id){ $s=$conn->prepare("DELETE FROM jadwal WHERE id_jadwal=?"); $s->bind_param('i',$id); if($s->execute()) { $_SESSION['swal_success'] = 'Data jadwal berhasil dihapus.'; } else { $_SESSION['swal_error'] = 'Gagal menghapus data jadwal.'; } redirect('schedule/index.php');}
$edit=null; if($action==='edit' && $id){ $s=$conn->prepare("SELECT * FROM jadwal WHERE id_jadwal=?"); $s->bind_param('i',$id); $s->execute(); $edit=$s->get_result()->fetch_assoc(); }
$trainers=$conn->query("SELECT id_trainer,nama_trainer FROM trainer WHERE status='aktif'");
$rows=$conn->query("SELECT j.*, t.nama_trainer FROM jadwal j JOIN trainer t ON j.trainer_id=t.id_trainer ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), j.jam_mulai");
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Jadwal Latihan</h1>
<div class="row">
<div class="col-md-5"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary"><?= $edit?'Edit':'Tambah' ?> Jadwal</h6></div><div class="card-body">
<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<div class="form-group"><label>Trainer *</label><select name="trainer_id" class="form-control" required><?php while($t=$trainers->fetch_assoc()):?><option value="<?= $t['id_trainer'] ?>" <?= ($edit['trainer_id']??0)==$t['id_trainer']?'selected':'' ?>><?= htmlspecialchars($t['nama_trainer']) ?></option><?php endwhile;?></select></div>
<div class="form-group"><label>Nama Kelas *</label><input name="nama_kelas" class="form-control" required value="<?= htmlspecialchars($edit['nama_kelas']??'') ?>"></div>
<div class="form-row"><div class="form-group col-md-6"><label>Hari</label><select name="hari" class="form-control"><?php foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h):?><option <?= ($edit['hari']??'')===$h?'selected':'' ?>><?= $h ?></option><?php endforeach;?></select></div>
<div class="form-group col-md-6"><label>Kapasitas</label><input type="number" name="kapasitas" class="form-control" value="<?= $edit['kapasitas']??20 ?>"></div></div>
<div class="form-row"><div class="form-group col-md-6"><label>Jam Mulai</label><input type="time" name="jam_mulai" class="form-control" required value="<?= $edit['jam_mulai']??'' ?>"></div>
<div class="form-group col-md-6"><label>Jam Selesai</label><input type="time" name="jam_selesai" class="form-control" required value="<?= $edit['jam_selesai']??'' ?>"></div></div>
<button class="btn btn-primary"><?= $edit?'Update':'Simpan' ?></button>
</form></div></div></div>
<div class="col-md-7"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary">Daftar Jadwal</h6></div><div class="card-body"><div class="table-responsive"><table class="table table-bordered datatable">
<thead><tr><th>Hari</th><th>Kelas</th><th>Trainer</th><th>Jam</th><th>Kapasitas</th><th>Aksi</th></tr></thead>
<tbody><?php while($r=$rows->fetch_assoc()):?>
<tr><td><?= $r['hari'] ?></td><td><?= htmlspecialchars($r['nama_kelas']) ?></td><td><?= htmlspecialchars($r['nama_trainer']) ?></td><td><?= substr($r['jam_mulai'],0,5) ?>-<?= substr($r['jam_selesai'],0,5) ?></td><td><?= $r['kapasitas'] ?></td>
<td><a class="btn btn-sm btn-info" href="?action=edit&id=<?= $r['id_jadwal'] ?>"><i class="fas fa-edit"></i></a> <a class="btn btn-sm btn-danger btn-delete" href="?action=delete&id=<?= $r['id_jadwal'] ?>"><i class="fas fa-trash"></i></a></td></tr>
<?php endwhile;?></tbody></table></div></div></div></div>
</div>
<?php include __DIR__.'/../layouts/footer.php';?>
