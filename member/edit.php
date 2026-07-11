<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'kasir']);
$page_title = 'Edit Member';
$id = (int)($_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT * FROM member WHERE id_member=?");
$stmt->bind_param('i',$id); $stmt->execute();
$data = $stmt->get_result()->fetch_assoc();
if (!$data) { redirect('member/index.php'); }

$ms_list = []; $res = $conn->query("SELECT id_membership, nama_paket, durasi FROM membership WHERE status='aktif'");
while ($m = $res->fetch_assoc()) $ms_list[] = $m;
$errors = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $kode=trim($_POST['kode_member']); $nama=trim($_POST['nama_lengkap']);
    $jk=$_POST['jenis_kelamin']; $tgl_lahir=$_POST['tanggal_lahir']?:null;
    $alamat=trim($_POST['alamat']); $hp=trim($_POST['nomor_hp']);
    $email=trim($_POST['email']); $tgl_daftar=$_POST['tanggal_daftar'];
    $membership_id=(int)$_POST['membership_id']?:null; $status=$_POST['status'];
    if ($email !== '' && !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Email tidak valid.';
    if ($hp !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/',$hp)) $errors[]='No HP tidak valid.';
    $foto=$data['foto'];
    if (!empty($_FILES['foto']['name'])) {
        $allowed=['image/jpeg','image/png','image/webp'];
        if (!in_array($_FILES['foto']['type'],$allowed)) $errors[]='Foto harus jpg/png/webp.';
        elseif ($_FILES['foto']['size']>2*1024*1024) $errors[]='Max 2MB.';
        else { $ext=pathinfo($_FILES['foto']['name'],PATHINFO_EXTENSION); $foto='mbr_'.time().'.'.$ext; move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__.'/../assets/uploads/'.$foto); }
    }
    $tgl_berakhir=null;
    if ($membership_id) foreach ($ms_list as $m) if ($m['id_membership']==$membership_id) $tgl_berakhir=date('Y-m-d', strtotime($tgl_daftar.' +'.$m['durasi'].' days'));
    if (!$errors) {
        $stmt=$conn->prepare("UPDATE member SET kode_member=?,nama_lengkap=?,jenis_kelamin=?,tanggal_lahir=?,alamat=?,nomor_hp=?,email=?,foto=?,tanggal_daftar=?,tanggal_berakhir=?,membership_id=?,status=? WHERE id_member=?");
        $stmt->bind_param('ssssssssssisi',$kode,$nama,$jk,$tgl_lahir,$alamat,$hp,$email,$foto,$tgl_daftar,$tgl_berakhir,$membership_id,$status,$id);
        if ($stmt->execute()) { $_SESSION['swal_success'] = 'Data member berhasil diupdate.'; redirect('member/index.php'); }
        else $errors[]='Gagal: '.$conn->error;
    }
}
include __DIR__.'/../layouts/header.php';
include __DIR__.'/../layouts/sidebar.php';
include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Edit Member</h1>
<div class="card shadow mb-4"><div class="card-body">
<?php if($errors):?><div class="alert alert-danger"><?= implode('<br>',array_map('htmlspecialchars',$errors)) ?></div><?php endif;?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
  <div class="form-row">
    <div class="form-group col-md-4"><label>Kode *</label><input name="kode_member" class="form-control" value="<?= htmlspecialchars($data['kode_member']) ?>" required></div>
    <div class="form-group col-md-8"><label>Nama Lengkap *</label><input name="nama_lengkap" class="form-control" value="<?= htmlspecialchars($data['nama_lengkap']) ?>" required></div>
  </div>
  <div class="form-row">
    <div class="form-group col-md-3"><label>JK</label><select name="jenis_kelamin" class="form-control"><option value="L" <?= $data['jenis_kelamin']==='L'?'selected':'' ?>>Laki-laki</option><option value="P" <?= $data['jenis_kelamin']==='P'?'selected':'' ?>>Perempuan</option></select></div>
    <div class="form-group col-md-3"><label>Tgl Lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="<?= $data['tanggal_lahir'] ?>"></div>
    <div class="form-group col-md-3"><label>No HP</label><input name="nomor_hp" class="form-control" value="<?= htmlspecialchars($data['nomor_hp']) ?>"></div>
    <div class="form-group col-md-3"><label>Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($data['email']) ?>"></div>
  </div>
  <div class="form-group"><label>Alamat</label><textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($data['alamat']) ?></textarea></div>
  <div class="form-row">
    <div class="form-group col-md-4"><label>Tgl Daftar</label><input type="date" name="tanggal_daftar" class="form-control" value="<?= $data['tanggal_daftar'] ?>"></div>
    <div class="form-group col-md-4"><label>Membership</label><select name="membership_id" class="form-control"><option value="">-</option><?php foreach($ms_list as $m):?><option value="<?= $m['id_membership'] ?>" <?= $data['membership_id']==$m['id_membership']?'selected':'' ?>><?= htmlspecialchars($m['nama_paket']) ?></option><?php endforeach;?></select></div>
    <div class="form-group col-md-4"><label>Status</label><select name="status" class="form-control"><option value="aktif" <?= $data['status']==='aktif'?'selected':'' ?>>Aktif</option><option value="nonaktif" <?= $data['status']==='nonaktif'?'selected':'' ?>>Non-aktif</option></select></div>
  </div>
  <?php if ($data['foto']): ?><div class="mb-2"><img src="<?= asset('uploads/'.$data['foto']) ?>" height="80"></div><?php endif; ?>
  <div class="form-group"><label>Ganti Foto</label><input type="file" name="foto" class="form-control-file"></div>
  <button class="btn btn-primary">Update</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div></div>
<?php include __DIR__.'/../layouts/footer.php'; ?>
