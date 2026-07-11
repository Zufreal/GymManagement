<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin', 'kasir', 'owner']);
$page_title='Membership';
// CRUD-in-one untuk membership (simple form di halaman index)
$action=$_GET['action']??''; $id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf_token($_POST['csrf_token'] ?? '');
    check_access(['admin', 'kasir']);
    $nama=trim($_POST['nama_paket']); $dur=(int)$_POST['durasi']; $harga=(float)$_POST['harga']; $desk=trim($_POST['deskripsi']); $st=$_POST['status'];
    if($id){ $s=$conn->prepare("UPDATE membership SET nama_paket=?,durasi=?,harga=?,deskripsi=?,status=? WHERE id_membership=?"); $s->bind_param('sidssi',$nama,$dur,$harga,$desk,$st,$id);}
    else { $s=$conn->prepare("INSERT INTO membership(nama_paket,durasi,harga,deskripsi,status) VALUES(?,?,?,?,?)"); $s->bind_param('sidss',$nama,$dur,$harga,$desk,$st);}
    if($s->execute()) { $_SESSION['swal_success'] = $id ? 'Data membership berhasil diupdate.' : 'Data membership berhasil ditambahkan.'; }
    else { $_SESSION['swal_error'] = 'Gagal menyimpan data membership.'; }
    redirect('membership/index.php');
}
if($action==='delete' && $id){ check_access(['admin', 'kasir']); $s=$conn->prepare("DELETE FROM membership WHERE id_membership=?"); $s->bind_param('i',$id); if($s->execute()) { $_SESSION['swal_success'] = 'Data membership berhasil dihapus.'; } else { $_SESSION['swal_error'] = 'Gagal menghapus data membership.'; } redirect('membership/index.php'); }
$edit=null; if($action==='edit' && $id){ $s=$conn->prepare("SELECT * FROM membership WHERE id_membership=?"); $s->bind_param('i',$id); $s->execute(); $edit=$s->get_result()->fetch_assoc(); }
$rows=$conn->query("SELECT * FROM membership ORDER BY id_membership DESC");
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Membership</h1>
<div class="row">
<?php if (in_array($current_user['role'], ['admin', 'kasir'])): ?>
<div class="col-md-5"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary"><?= $edit?'Edit':'Tambah' ?> Membership</h6></div><div class="card-body">
<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<div class="form-group"><label>Nama Paket *</label><input name="nama_paket" class="form-control" required value="<?= htmlspecialchars($edit['nama_paket']??'') ?>"></div>
<div class="form-row"><div class="form-group col-md-6"><label>Durasi (hari) *</label><input type="number" name="durasi" class="form-control" required value="<?= $edit['durasi']??'' ?>"></div>
<div class="form-group col-md-6"><label>Harga *</label><input type="number" name="harga" step="0.01" class="form-control" required value="<?= $edit['harga']??'' ?>"></div></div>
<div class="form-group"><label>Deskripsi</label><textarea name="deskripsi" class="form-control"><?= htmlspecialchars($edit['deskripsi']??'') ?></textarea></div>
<div class="form-group"><label>Status</label><select name="status" class="form-control"><option value="aktif" <?= ($edit['status']??'')==='aktif'?'selected':'' ?>>Aktif</option><option value="nonaktif" <?= ($edit['status']??'')==='nonaktif'?'selected':'' ?>>Non-aktif</option></select></div>
<button class="btn btn-primary"><?= $edit?'Update':'Simpan' ?></button>
<?php if($edit):?> <a href="index.php" class="btn btn-secondary">Batal</a><?php endif;?>
</form></div></div></div>
<?php endif; ?>
<div class="<?= in_array($current_user['role'], ['admin', 'kasir']) ? 'col-md-7' : 'col-md-12' ?>"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary">Daftar</h6></div><div class="card-body"><div class="table-responsive"><table class="table table-bordered">
<thead><tr><th>Nama</th><th>Durasi</th><th>Harga</th><th>Status</th>
<?php if (in_array($current_user['role'], ['admin', 'kasir'])): ?><th>Aksi</th><?php endif; ?>
</tr></thead>
<tbody><?php while($r=$rows->fetch_assoc()):?>
<tr><td><?= htmlspecialchars($r['nama_paket']) ?></td><td><?= $r['durasi'] ?> hari</td><td><?= rupiah($r['harga']) ?></td>
<td><span class="badge badge-<?= $r['status']==='aktif'?'success':'secondary' ?>"><?= $r['status'] ?></span></td>
<?php if (in_array($current_user['role'], ['admin', 'kasir'])): ?>
<td><a class="btn btn-sm btn-info" href="?action=edit&id=<?= $r['id_membership'] ?>"><i class="fas fa-edit"></i></a> <a class="btn btn-sm btn-danger btn-delete" href="?action=delete&id=<?= $r['id_membership'] ?>"><i class="fas fa-trash"></i></a></td>
<?php endif; ?>
</tr>
<?php endwhile;?></tbody></table></div></div></div></div>
</div>
<?php include __DIR__.'/../layouts/footer.php';?>
