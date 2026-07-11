<?php
require_once __DIR__ . '/../config/auth.php';
$page_title = 'My Profile';

$id_user = $_SESSION['user']['id_user'];
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $nama = trim($_POST['nama']);
    
    if (empty($nama)) {
        $errors[] = 'Nama lengkap wajib diisi.';
    }

    $foto_path = $_SESSION['user']['foto'] ?? null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['foto']['tmp_name'];
        $name = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png'])) {
            $dest = __DIR__ . '/../assets/img/avatars/' . uniqid() . '.' . $ext;
            if (!is_dir(__DIR__ . '/../assets/img/avatars')) mkdir(__DIR__ . '/../assets/img/avatars', 0777, true);
            if (move_uploaded_file($tmp, $dest)) {
                if ($foto_path && file_exists(__DIR__ . '/../' . ltrim($foto_path, '/'))) {
                    unlink(__DIR__ . '/../' . ltrim($foto_path, '/'));
                }
                $foto_path = '/assets/img/avatars/' . basename($dest);
            } else {
                $errors[] = 'Gagal mengupload foto profil.';
            }
        } else {
            $errors[] = 'Format foto harus JPG/PNG.';
        }
    }

    if (!$errors) {
        $stmt = $conn->prepare("UPDATE users SET nama = ?, foto = ? WHERE id_user = ?");
        $stmt->bind_param('ssi', $nama, $foto_path, $id_user);
        if ($stmt->execute()) {
            $_SESSION['swal_success'] = 'Profil berhasil diupdate.';
            $_SESSION['user']['nama'] = $nama;
            $_SESSION['user']['foto'] = $foto_path;
            redirect('profile/index.php');
        } else {
            $errors[] = 'Gagal menyimpan data: ' . $conn->error;
        }
    }
}

include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidebar.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">My Profile</h1>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-body text-center">
                <?php
                $avatarUrl = asset('img/undraw_profile.svg');
                if (!empty($_SESSION['user']['foto'])) {
                    $avatarUrl = base_url($_SESSION['user']['foto']);
                }
                ?>
                <img class="img-profile rounded-circle mb-3 border" src="<?= $avatarUrl ?>" style="width: 150px; height: 150px; object-fit: cover;">
                <h5 class="font-weight-bold mb-0"><?= htmlspecialchars($_SESSION['user']['nama']) ?></h5>
                <p class="text-muted mb-2">@<?= htmlspecialchars($_SESSION['user']['username']) ?></p>
                <span class="badge badge-primary px-3 py-2 text-uppercase"><?= htmlspecialchars($_SESSION['user']['role']) ?></span>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Edit Profile</h6>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($_SESSION['user']['nama']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($_SESSION['user']['username']) ?>" disabled>
                        <small class="text-muted">Username tidak dapat diubah.</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Foto Profil Baru (Opsional)</label>
                        <div class="custom-file">
                            <input type="file" name="foto" class="custom-file-input" id="customFile" accept=".jpg,.jpeg,.png">
                            <label class="custom-file-label" for="customFile">Pilih file foto...</label>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary mt-3">
                        <i class="fas fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    // Update filename di custom file input
    document.querySelector('.custom-file-input').addEventListener('change', function(e) {
        var fileName = document.getElementById("customFile").files[0].name;
        var nextSibling = e.target.nextElementSibling;
        nextSibling.innerText = fileName;
    });
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
