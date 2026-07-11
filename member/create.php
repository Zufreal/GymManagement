<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'kasir']);
$page_title = 'Tambah Member';
$errors = [];
$memberships = $conn->query("SELECT id_membership, nama_paket, durasi FROM membership WHERE status='aktif'");
$ms_list = []; while ($m = $memberships->fetch_assoc()) $ms_list[] = $m;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $kode = trim($_POST['kode_member']);
    $nama = trim($_POST['nama_lengkap']);
    $jk = $_POST['jenis_kelamin'];
    $tgl_lahir = $_POST['tanggal_lahir'] ?: null;
    $alamat = trim($_POST['alamat']);
    $hp = trim($_POST['nomor_hp']);
    $email = trim($_POST['email']);
    $tgl_daftar = $_POST['tanggal_daftar'] ?: date('Y-m-d');
    $membership_id = (int)$_POST['membership_id'] ?: null;
    $status = $_POST['status'];

    if ($kode === '' || $nama === '' || !in_array($jk,['L','P']) || $hp === '') $errors[] = 'Field wajib belum lengkap.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email tidak valid.';
    if ($hp !== '' && !preg_match('/^[0-9+\-\s]{8,20}$/', $hp)) $errors[] = 'Nomor HP tidak valid.';

    $foto = null;
    if (!empty($_FILES['foto']['name'])) {
        $allowed = ['image/jpeg','image/png','image/webp'];
        if (!in_array($_FILES['foto']['type'], $allowed)) $errors[] = 'Foto harus jpg/png/webp.';
        elseif ($_FILES['foto']['size'] > 2*1024*1024) $errors[] = 'Foto maksimal 2MB.';
        else {
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $foto = 'mbr_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/../assets/uploads/' . $foto);
        }
    }

    $tgl_berakhir = null;
    if ($membership_id) {
        foreach ($ms_list as $m) if ($m['id_membership']==$membership_id) $tgl_berakhir = date('Y-m-d', strtotime($tgl_daftar . ' +'.$m['durasi'].' days'));
    }

    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO member (kode_member, nama_lengkap, jenis_kelamin, tanggal_lahir, alamat, nomor_hp, email, foto, tanggal_daftar, tanggal_berakhir, membership_id, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssssssssssis', $kode, $nama, $jk, $tgl_lahir, $alamat, $hp, $email, $foto, $tgl_daftar, $tgl_berakhir, $membership_id, $status);
        if ($stmt->execute()) { $_SESSION['swal_success'] = 'Data member berhasil ditambahkan.'; redirect('member/index.php'); }
        else $errors[] = 'Gagal simpan: ' . $conn->error;
    }
}
include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidebar.php';
include __DIR__ . '/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">Tambah Member</h1>
<div class="card shadow mb-4"><div class="card-body">
<?php if ($errors): ?><div class="alert alert-danger"><?= implode('<br>', array_map('htmlspecialchars',$errors)) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
  <div class="form-row">
    <div class="form-group col-md-4"><label>Kode Member *</label><input name="kode_member" class="form-control" required value="MBR<?= str_pad(rand(100,999),3,'0',STR_PAD_LEFT) ?>"></div>
    <div class="form-group col-md-8"><label>Nama Lengkap *</label><input name="nama_lengkap" class="form-control" required></div>
  </div>
  <div class="form-row">
    <div class="form-group col-md-3"><label>Jenis Kelamin *</label><select name="jenis_kelamin" class="form-control" required><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
    <div class="form-group col-md-3"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control"></div>
    <div class="form-group col-md-3"><label>No HP *</label><input name="nomor_hp" class="form-control" required></div>
    <div class="form-group col-md-3"><label>Email</label><input type="email" name="email" class="form-control"></div>
  </div>
  <div class="form-group"><label>Alamat</label><textarea name="alamat" class="form-control" rows="2"></textarea></div>
  <div class="form-row">
    <div class="form-group col-md-4"><label>Tanggal Daftar</label><input type="date" name="tanggal_daftar" class="form-control" value="<?= date('Y-m-d') ?>"></div>
    <div class="form-group col-md-4"><label>Membership</label><select name="membership_id" class="form-control"><option value="">-- Pilih --</option><?php foreach ($ms_list as $m): ?><option value="<?= $m['id_membership'] ?>"><?= htmlspecialchars($m['nama_paket']) ?> (<?= $m['durasi'] ?> hari)</option><?php endforeach; ?></select></div>
    <div class="form-group col-md-4"><label>Status</label><select name="status" class="form-control"><option value="aktif">Aktif</option><option value="nonaktif">Non-aktif</option></select></div>
  </div>
  <div class="form-group"><label>Foto (jpg/png, max 2MB)</label><input type="file" name="foto" accept="image/*" class="form-control-file"></div>
  <button class="btn btn-primary">Simpan</button>
  <a href="index.php" class="btn btn-secondary">Batal</a>
</form>
</div></div>
<?php include __DIR__ . '/../layouts/footer.php'; ?>
