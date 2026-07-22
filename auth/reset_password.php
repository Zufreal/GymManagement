<?php
session_start();
require_once __DIR__ . '/../config/database.php';
if (isset($_SESSION['user'])) redirect('dashboard/index.php');

$error   = '';
$success = '';
$token   = trim($_GET['token'] ?? '');
$valid   = false;
$user    = null;

// Validasi token (cek ada & tidak lebih dari 1 jam)
if ($token !== '') {
    $stmt = $conn->prepare("SELECT pr.email, u.nama, u.id_user FROM password_resets pr JOIN users u ON pr.email = u.email WHERE pr.token = ? AND pr.created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR) LIMIT 1");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        $valid = true;
        $user  = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $new_pass     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if ($new_pass === '') {
        $error = 'Password baru wajib diisi.';
    } elseif (strlen($new_pass) < 8 || !preg_match('/[A-Za-z]/', $new_pass) || !preg_match('/[0-9]/', $new_pass)) {
        $error = 'Password minimal 8 karakter, mengandung huruf dan angka.';
    } elseif ($new_pass !== $confirm_pass) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
        $upd->bind_param('si', $hashed, $user['id_user']);
        if ($upd->execute()) {
            // Hapus token agar tidak bisa dipakai lagi
            $del = $conn->prepare("DELETE FROM password_resets WHERE token = ?");
            $del->bind_param('s', $token);
            $del->execute();
            $success = 'Password berhasil diubah! Silakan login dengan password baru Anda.';
            $valid   = false; // Sembunyikan form
        } else {
            $error = 'Gagal mengubah password. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Reset Password - AmbaGym Gym Management System">
<title>Reset Password | Gym Management</title>
<link href="<?= asset('vendor/fontawesome-free/css/all.min.css') ?>" rel="stylesheet">
<link href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= asset('css/reset_password.css') ?>" rel="stylesheet">
</head>
<body class="bg-gradient-page">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-xl-5 col-lg-6 col-md-8">
      <div class="card card-reset my-5">

        <div class="card-header-custom">
          <div class="icon-wrap">
            <i class="fas fa-shield-alt fa-2x text-white"></i>
          </div>
          <h1 class="h4 text-white mb-1 fw-bold">Buat Password Baru</h1>
          <p class="text-white-50 small mb-0">
            <?php if ($user): ?>
              Halo, <strong class="text-white"><?= htmlspecialchars($user['nama']) ?></strong>! Buat password yang kuat ya.
            <?php else: ?>
              Reset Password Akun AmbaGym
            <?php endif; ?>
          </p>
        </div>

        <div class="p-4 p-md-5">

          <?php if ($success): ?>
            <div class="text-center">
              <div style="font-size:4rem; margin-bottom: 1rem;">🎉</div>
              <h4 class="text-success fw-bold">Password Berhasil Diubah!</h4>
              <p class="text-muted"><?= htmlspecialchars($success) ?></p>
              <a href="<?= base_url('auth/login.php') ?>" class="btn-submit btn mt-2">
                <i class="fas fa-sign-in-alt me-2"></i> Login Sekarang
              </a>
            </div>

          <?php elseif (!$valid): ?>
            <div class="text-center">
              <div style="font-size:4rem; margin-bottom: 1rem;">⛔</div>
              <h4 class="text-danger fw-bold">Link Tidak Valid atau Kadaluarsa</h4>
              <p class="text-muted">Link reset password yang Anda gunakan sudah tidak aktif (expired setelah 1 jam). Silakan minta ulang link reset password.</p>
              <a href="<?= base_url('auth/forgot_password.php') ?>" class="btn-submit btn mt-2">
                <i class="fas fa-redo me-2"></i> Minta Link Baru
              </a>
            </div>

          <?php else: ?>

            <?php if ($error): ?>
              <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error) ?>
              </div>
            <?php endif; ?>

            <p class="text-muted small text-center mb-4">Masukkan password baru yang aman. Minimal 8 karakter dengan kombinasi huruf dan angka.</p>

            <form method="post" id="resetForm">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

              <!-- Password Baru -->
              <div class="form-group mb-3">
                <label class="form-label fw-semibold text-dark mb-2">
                  <i class="fas fa-lock me-1 text-primary"></i> Password Baru
                </label>
                <div class="input-icon-wrap">
                  <i class="fas fa-lock input-left-icon"></i>
                  <input type="password" name="password" id="new_password"
                         class="form-control form-control-custom input-has-icon"
                         placeholder="Masukkan password baru" required minlength="8">
                  <span class="toggle-pass" onclick="togglePass('new_password', this)">
                    <i class="fas fa-eye"></i>
                  </span>
                </div>
                <div class="password-strength bg-secondary" id="strengthBar"></div>
                <div class="strength-label text-muted" id="strengthLabel"></div>
              </div>

              <!-- Konfirmasi Password -->
              <div class="form-group mb-4">
                <label class="form-label fw-semibold text-dark mb-2">
                  <i class="fas fa-lock me-1 text-primary"></i> Konfirmasi Password
                </label>
                <div class="input-icon-wrap">
                  <i class="fas fa-lock input-left-icon"></i>
                  <input type="password" name="confirm_password" id="confirm_pass"
                         class="form-control form-control-custom input-has-icon"
                         placeholder="Ulangi password baru" required minlength="8">
                  <span class="toggle-pass" onclick="togglePass('confirm_pass', this)">
                    <i class="fas fa-eye"></i>
                  </span>
                </div>
                <div class="strength-label" id="matchLabel"></div>
              </div>

              <button type="submit" class="btn-submit btn" id="btnSubmit">
                <i class="fas fa-save me-2"></i> Simpan Password Baru
              </button>
            </form>

            <div class="divider-line"></div>
            <div class="text-center">
              <a href="<?= base_url('auth/login.php') ?>" class="link-back">
                <i class="fas fa-arrow-left me-1"></i> Kembali ke Login
              </a>
            </div>

          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function togglePass(fieldId, el) {
  const input = document.getElementById(fieldId);
  const icon = el.querySelector('i');
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
}

// Password strength indicator
const pwInput = document.getElementById('new_password');
const confirmInput = document.getElementById('confirm_pass');

if (pwInput) {
  pwInput.addEventListener('input', function() {
    const bar = document.getElementById('strengthBar');
    const lbl = document.getElementById('strengthLabel');
    const v = this.value;
    let score = 0;
    if (v.length >= 8) score++;
    if (v.length >= 12) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;

    const levels = [
      { color: '#e74c3c', label: 'Sangat Lemah', width: '20%' },
      { color: '#e67e22', label: 'Lemah', width: '40%' },
      { color: '#f1c40f', label: 'Cukup', width: '60%' },
      { color: '#2ecc71', label: 'Kuat', width: '80%' },
      { color: '#27ae60', label: 'Sangat Kuat 💪', width: '100%' },
    ];
    const l = levels[Math.max(0, score - 1)] || levels[0];
    bar.style.backgroundColor = l.color;
    bar.style.width = v.length === 0 ? '0' : l.width;
    lbl.textContent = v.length === 0 ? '' : l.label;
    lbl.style.color = l.color;
    checkMatch();
  });

  confirmInput.addEventListener('input', checkMatch);
}

function checkMatch() {
  const lbl = document.getElementById('matchLabel');
  if (!confirmInput.value) { lbl.textContent = ''; return; }
  if (pwInput.value === confirmInput.value) {
    lbl.textContent = '✅ Password cocok';
    lbl.style.color = '#27ae60';
  } else {
    lbl.textContent = '❌ Password belum cocok';
    lbl.style.color = '#e74c3c';
  }
}

document.getElementById('resetForm')?.addEventListener('submit', function(e) {
  const pw = document.getElementById('new_password').value;
  const cp = document.getElementById('confirm_pass').value;
  if (pw !== cp) {
    e.preventDefault();
    alert('Konfirmasi password tidak cocok!');
    return;
  }
  const btn = document.getElementById('btnSubmit');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Menyimpan...';
});
</script>
</body>
</html>
