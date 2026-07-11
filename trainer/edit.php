<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin']);
$page_title='Edit Trainer'; $id=(int)($_GET['id']??0);
$stmt=$conn->prepare("SELECT * FROM trainer WHERE id_trainer=?"); $stmt->bind_param('i',$id); $stmt->execute();
$data=$stmt->get_result()->fetch_assoc(); if(!$data) redirect('trainer/index.php');
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $nama=trim($_POST['nama_trainer']); $sp=trim($_POST['spesialisasi']);
    $hp=trim($_POST['nomor_hp']); $email=trim($_POST['email']); $al=trim($_POST['alamat']); $st=$_POST['status'];
    if($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Email tidak valid.';
    $foto=$data['foto'];
    if(!empty($_FILES['foto']['name'])){
        if(!in_array($_FILES['foto']['type'],['image/jpeg','image/png','image/webp'])) $errors[]='Foto jpg/png/webp.';
        elseif($_FILES['foto']['size']>2*1024*1024) $errors[]='Max 2MB.';
        else { $ext=pathinfo($_FILES['foto']['name'],PATHINFO_EXTENSION); $foto='trn_'.time().'.'.$ext; move_uploaded_file($_FILES['foto']['tmp_name'],__DIR__.'/../assets/uploads/'.$foto); }
    }
    if(!$errors){
        $stmt=$conn->prepare("UPDATE trainer SET nama_trainer=?,spesialisasi=?,nomor_hp=?,email=?,alamat=?,foto=?,status=? WHERE id_trainer=?");
        $stmt->bind_param('sssssssi',$nama,$sp,$hp,$email,$al,$foto,$st,$id);
        if($stmt->execute()) { $_SESSION['swal_success'] = 'Data trainer berhasil diupdate.'; redirect('trainer/index.php'); } else $errors[]=$conn->error;
    }
}
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Edit Trainer</h1>
<div class="card shadow mb-4"><div class="card-body">
<?php if($errors):?><div class="alert alert-danger"><?= implode('<br>',array_map('htmlspecialchars',$errors)) ?></div><?php endif;?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<div class="form-row"><div class="form-group col-md-6"><label>Nama</label><input name="nama_trainer" class="form-control" value="<?= htmlspecialchars($data['nama_trainer']) ?>" required></div>
<div class="form-group col-md-6"><label>Spesialisasi</label><input name="spesialisasi" class="form-control" value="<?= htmlspecialchars($data['spesialisasi']) ?>"></div></div>
<div class="form-row"><div class="form-group col-md-4"><label>No HP</label><input name="nomor_hp" class="form-control" value="<?= htmlspecialchars($data['nomor_hp']) ?>"></div>
<div class="form-group col-md-4"><label>Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email']) ?>"></div>
<div class="form-group col-md-4"><label>Status</label><select name="status" class="form-control"><option value="aktif" <?= $data['status']==='aktif'?'selected':'' ?>>Aktif</option><option value="nonaktif" <?= $data['status']==='nonaktif'?'selected':'' ?>>Non-aktif</option></select></div></div>
<div class="form-group"><label>Alamat</label><textarea name="alamat" class="form-control"><?= htmlspecialchars($data['alamat']) ?></textarea></div>
<?php if($data['foto']):?><img src="<?= asset('uploads/'.$data['foto']) ?>" height="80" class="mb-2"><?php endif;?>
<div class="form-group"><label>Ganti Foto</label><input type="file" name="foto" class="form-control-file"></div>
<button class="btn btn-primary">Update</button> <a href="index.php" class="btn btn-secondary">Batal</a>
</form></div></div>
<?php include __DIR__.'/../layouts/footer.php';?>
