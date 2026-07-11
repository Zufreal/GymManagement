<?php
require_once __DIR__ . '/../config/auth.php';
$page_title = 'Ubah Password';

$id_user = $_SESSION['user']['id_user'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $old_password = $_POST['old_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Ambil password lama dari DB
    $stmt = $conn->prepare("SELECT password FROM users WHERE id_user = ?");
    $stmt->bind_param('i', $id_user);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    
    if (!$res || !password_verify($old_password, $res['password'])) {
        $errors[] = 'Password lama salah.';
    }

    if (empty($new_password)) {
        $errors[] = 'Password baru wajib diisi.';
    } elseif (strlen($new_password) < 8 || !preg_match('/[A-Za-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
        $errors[] = 'Password baru minimal 8 karakter, mengandung huruf dan angka.';
    }

    if ($new_password !== $confirm_password) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (!$errors) {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt_update = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        $stmt_update->bind_param('si', $hashed, $id_user);
        
        if ($stmt_update->execute()) {
            $_SESSION['swal_success'] = 'Password berhasil diubah.';
            redirect('profile/index.php');
        } else {
            $errors[] = 'Gagal menyimpan password baru: ' . $conn->error;
        }
    }
}

include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidebar.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Ubah Password</h1>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Form Ubah Password</h6>
            </div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
                    </div>
                <?php endif; ?>
                
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    
                    <div class="form-group">
                        <label>Password Lama</label>
                        <div class="input-group">
                            <input type="password" name="old_password" id="old_password" class="form-control" required>
                            <div class="input-group-append">
                                <span class="input-group-text" style="cursor:pointer;" onclick="togglePwd('old_password', this)">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Password Baru</label>
                        <div class="input-group">
                            <input type="password" name="new_password" id="new_password" class="form-control" required minlength="8">
                            <div class="input-group-append">
                                <span class="input-group-text" style="cursor:pointer;" onclick="togglePwd('new_password', this)">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        <small class="text-muted">Min. 8 karakter, kombinasi huruf dan angka.</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Konfirmasi Password Baru</label>
                        <div class="input-group">
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="8">
                            <div class="input-group-append">
                                <span class="input-group-text" style="cursor:pointer;" onclick="togglePwd('confirm_password', this)">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary mt-2">
                        <i class="fas fa-key mr-1"></i> Update Password
                    </button>
                    <a href="<?= base_url('profile/index.php') ?>" class="btn btn-secondary mt-2">Batal</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function togglePwd(fieldId, el) {
    var input = document.getElementById(fieldId);
    var icon = el.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
