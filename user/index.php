<?php
require_once __DIR__.'/../config/auth.php';
check_access(['admin']);
$page_title='User Management';
$action=$_GET['action']??''; $id=(int)($_GET['id']??0);
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $nama=trim($_POST['nama']); $u=trim($_POST['username']); $email=trim($_POST['email'] ?? ''); $p=$_POST['password']; $role=$_POST['role']; $st=$_POST['status'];
    if($nama===''||$u===''||$email==='') $errors[]='Nama, username, & email wajib.';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[]='Format email tidak valid.';
    if(!$id && $p==='') $errors[]='Password wajib.';
    if($p!=='') {
        if(strlen($p) < 8 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/[0-9]/', $p)) {
            $errors[]='Password minimal 8 karakter, mengandung huruf dan angka.';
        }
    }
    if (in_array($role, ['admin', 'owner']) && $current_user['role'] !== 'owner') {
        $errors[]='Hanya Owner yang dapat membuat atau mengedit user dengan role Admin atau Owner.';
    }
    if(!$errors){
        $send_approval = false;
        if($id){
            // Check status change
            $stmt_cek = $conn->prepare("SELECT status FROM users WHERE id_user=?");
            $stmt_cek->bind_param('i', $id);
            $stmt_cek->execute();
            $old_data = $stmt_cek->get_result()->fetch_assoc();
            if ($old_data && $old_data['status'] === 'pending' && $st === 'aktif' && !empty($email)) {
                $send_approval = true;
            }

            if($p!==''){ $hash=password_hash($p,PASSWORD_DEFAULT); $s=$conn->prepare("UPDATE users SET nama=?,username=?,email=?,password=?,role=?,status=? WHERE id_user=?"); $s->bind_param('ssssssi',$nama,$u,$email,$hash,$role,$st,$id);}
            else { $s=$conn->prepare("UPDATE users SET nama=?,username=?,email=?,role=?,status=? WHERE id_user=?"); $s->bind_param('sssssi',$nama,$u,$email,$role,$st,$id);}
        } else {
            $hash=password_hash($p,PASSWORD_DEFAULT);
            $s=$conn->prepare("INSERT INTO users(nama,username,email,password,role,status) VALUES(?,?,?,?,?,?)");
            $s->bind_param('ssssss',$nama,$u,$email,$hash,$role,$st);
        }
        if($s->execute()) { 
            if ($send_approval) {
                require_once __DIR__ . '/../helpers/mail_helper.php';
                $subject = "Akun AmbaGym Anda Telah Disetujui!";
                $body = "<h3>Halo " . htmlspecialchars($nama) . ",</h3><p>Selamat! Akun Anda (Username: <b>" . htmlspecialchars($u) . "</b>) telah disetujui oleh Admin dan sekarang sudah <b>Aktif</b>.</p><p>Silakan login ke sistem untuk menggunakan fitur aplikasi.</p><br><p>Salam Bugar,<br>AmbaGym</p>";
                send_email($email, $subject, $body);
            }
            $_SESSION['swal_success'] = $id ? 'Data user berhasil diupdate.' : 'Data user berhasil ditambahkan.'; 
            redirect('user/index.php'); 
        } else {
            $errors[]=$conn->error;
        }
    }
}
if($action==='delete' && $id){ $s=$conn->prepare("DELETE FROM users WHERE id_user=?"); $s->bind_param('i',$id); if($s->execute()) { $_SESSION['swal_success'] = 'Data user berhasil dihapus.'; } else { $_SESSION['swal_error'] = 'Gagal menghapus data user.'; } redirect('user/index.php');}
$edit=null; if($action==='edit' && $id){ $s=$conn->prepare("SELECT * FROM users WHERE id_user=?"); $s->bind_param('i',$id); $s->execute(); $edit=$s->get_result()->fetch_assoc(); }
$rows=$conn->query("SELECT * FROM users ORDER BY id_user DESC");
include __DIR__.'/../layouts/header.php'; include __DIR__.'/../layouts/sidebar.php'; include __DIR__.'/../layouts/navbar.php';
?>
<h1 class="h3 mb-2 text-gray-800">User Management</h1>
<?php if($errors):?><div class="alert alert-danger"><?= implode('<br>',array_map('htmlspecialchars',$errors)) ?></div><?php endif;?>
<div class="row">
<div class="col-md-5"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary"><?= $edit?'Edit':'Tambah' ?> User</h6></div><div class="card-body">
<form method="post">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
<div class="form-group"><label>Nama *</label><input name="nama" class="form-control" required value="<?= htmlspecialchars($edit['nama']??'') ?>"></div>
<div class="form-group"><label>Username *</label><input name="username" class="form-control" required value="<?= htmlspecialchars($edit['username']??'') ?>"></div>
<div class="form-group"><label>Email *</label><input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($edit['email']??'') ?>"></div>
<div class="form-group"><label>Password <?= $edit?'(kosongkan jika tidak ganti)':'*' ?></label><input type="password" name="password" class="form-control" <?= $edit?'':'required' ?>>
<small class="text-muted">Min 8 karakter, huruf & angka.</small></div>
<div class="form-group"><label>Role</label><select name="role" class="form-control"><?php foreach(['admin','kasir','trainer','owner'] as $r):?><option value="<?= $r ?>" <?= ($edit['role']??'')===$r?'selected':'' ?>><?= ucfirst($r) ?></option><?php endforeach;?></select></div>
<div class="form-group"><label>Status</label><select name="status" class="form-control"><option value="aktif" <?= ($edit['status']??'')==='aktif'?'selected':'' ?>>Aktif</option><option value="pending" <?= ($edit['status']??'')==='pending'?'selected':'' ?>>Pending</option><option value="nonaktif" <?= ($edit['status']??'')==='nonaktif'?'selected':'' ?>>Non-aktif</option></select></div>
<button class="btn btn-primary"><?= $edit?'Update':'Simpan' ?></button>
</form></div></div></div>
<div class="col-md-7"><div class="card shadow mb-4"><div class="card-header"><h6 class="m-0 font-weight-bold text-primary">Daftar User</h6></div><div class="card-body"><div class="table-responsive"><table class="table table-bordered datatable">
<thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead>
<tbody><?php while($r=$rows->fetch_assoc()):?>
<tr><td><?= htmlspecialchars($r['nama']) ?></td><td><?= htmlspecialchars($r['username']) ?></td><td><?= htmlspecialchars($r['email']??'-') ?></td><td><?= $r['role'] ?></td>
<td><span class="badge badge-<?= $r['status']==='aktif'?'success':($r['status']==='pending'?'warning':'secondary') ?>"><?= $r['status'] ?></span></td>
<td><a class="btn btn-sm btn-info" href="?action=edit&id=<?= $r['id_user'] ?>"><i class="fas fa-edit"></i></a> <a class="btn btn-sm btn-danger btn-delete" href="?action=delete&id=<?= $r['id_user'] ?>"><i class="fas fa-trash"></i></a></td></tr>
<?php endwhile;?></tbody></table></div></div></div></div>
</div>
<?php include __DIR__.'/../layouts/footer.php';?>
