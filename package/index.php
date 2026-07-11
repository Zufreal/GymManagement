<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin', 'owner']);
$page_title='Paket Gym';
$action=$_GET['action']??''; $id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf_token($_POST['csrf_token'] ?? '');
    check_access(['admin']);
    $nama=trim($_POST['nama_paket']); $harga=(float)$_POST['harga']; $fas=trim($_POST['fasilitas']); $desk=trim($_POST['deskripsi']); $st=$_POST['status'];
    if($id){$s=$conn->prepare("UPDATE paket SET nama_paket=?,harga=?,fasilitas=?,deskripsi=?,status=? WHERE id_paket=?"); $s->bind_param('sdsssi',$nama,$harga,$fas,$desk,$st,$id);}
    else {$s=$conn->prepare("INSERT INTO paket(nama_paket,harga,fasilitas,deskripsi,status) VALUES(?,?,?,?,?)"); $s->bind_param('sdsss',$nama,$harga,$fas,$desk,$st);}
    if($s->execute()) { $_SESSION['swal_success'] = $id ? 'Data paket berhasil diupdate.' : 'Data paket berhasil ditambahkan.'; }
    else { $_SESSION['swal_error'] = 'Gagal menyimpan data paket.'; }
    redirect('package/index.php');
}
if($action==='delete' && $id){ check_access(['admin']); $s=$conn->prepare("DELETE FROM paket WHERE id_paket=?"); $s->bind_param('i',$id); if($s->execute()) { $_SESSION['swal_success'] = 'Data paket berhasil dihapus.'; } else { $_SESSION['swal_error'] = 'Gagal menghapus data paket.'; } redirect('package/index.php');}
$edit=null; if($action==='edit' && $id){ $s=$conn->prepare("SELECT * FROM paket WHERE id_paket=?"); $s->bind_param('i',$id); $s->execute(); $edit=$s->get_result()->fetch_assoc(); }
$rows=$conn->query("SELECT * FROM paket ORDER BY id_paket DESC");
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Paket Gym</h1>
<div class="row">
<?php if ($current_user['role'] === 'admin'): ?>
<div class="col-md-5"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary"><?= $edit?'Edit':'Tambah' ?> Paket</h6></div><div class="card-body">
<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<div class="form-group"><label>Nama Paket *</label><input name="nama_paket" class="form-control" required value="<?= htmlspecialchars($edit['nama_paket']??'') ?>"></div>
<div class="form-group"><label>Harga *</label><input type="number" name="harga" step="0.01" class="form-control" required value="<?= $edit['harga']??'' ?>"></div>
<div class="form-group"><label>Fasilitas</label><textarea name="fasilitas" class="form-control"><?= htmlspecialchars($edit['fasilitas']??'') ?></textarea></div>
<div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" class="form-control"><?= htmlspecialchars($edit['deskripsi']??'') ?></textarea></div>
<div class="form-group"><label>Status</label><select name="status" class="form-control"><option value="aktif" <?= ($edit['status']??'')==='aktif'?'selected':'' ?>>Aktif</option><option value="nonaktif" <?= ($edit['status']??'')==='nonaktif'?'selected':'' ?>>Non-aktif</option></select></div>
<button class="btn btn-primary"><?= $edit?'Update':'Simpan' ?></button>
</form></div></div></div>
<?php endif; ?>
<div class="<?= $current_user['role'] === 'admin' ? 'col-md-7' : 'col-md-12' ?>"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary">Daftar Paket</h6></div><div class="card-body"><div class="table-responsive"><table class="table table-bordered">
<thead><tr><th>Nama Paket</th><th>Harga</th><th>Fasilitas</th><th>Status</th>
<?php if ($current_user['role'] === 'admin'): ?><th>Aksi</th><?php endif; ?>
</tr></thead>
<tbody><?php while($r=$rows->fetch_assoc()):?>
<tr><td><?= htmlspecialchars($r['nama_paket']) ?></td><td><?= rupiah($r['harga']) ?></td><td><?= htmlspecialchars($r['fasilitas']) ?></td><td><span class="badge badge-<?= $r['status']==='aktif'?'success':'secondary' ?>"><?= $r['status'] ?></span></td>
<?php if ($current_user['role'] === 'admin'): ?>
<td><a class="btn btn-sm btn-info" href="?action=edit&id=<?= $r['id_paket'] ?>"><i class="fas fa-edit"></i></a> <a class="btn btn-sm btn-danger btn-delete" href="?action=delete&id=<?= $r['id_paket'] ?>"><i class="fas fa-trash"></i></a></td>
<?php endif; ?>
</tr>
<?php endwhile;?></tbody></table></div></div></div></div>
</div>
<?php include __DIR__.'/../layouts/footer.php';?>
