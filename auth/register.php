<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/google.php';

if (isset($_SESSION['user'])) redirect('dashboard/index.php');

$client = getGoogleClient();
$google_login_url = $client->createAuthUrl();

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $nama     = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? 'kasir';
    $email    = trim($_POST['email'] ?? '');

    if (!in_array($role, ['kasir', 'trainer'])) {
        $error = 'Role tidak valid.';
    } elseif ($nama === '' || $username === '' || $password === '' || $confirm === '' || $email === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($username) < 4) {
        $error = 'Username minimal 4 karakter.';
    } elseif (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password minimal 8 karakter, mengandung huruf dan angka.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek apakah username sudah ada
        $stmt = $conn->prepare("SELECT id_user FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $error = 'Username sudah digunakan, silakan pilih yang lain.';
        } else {
            // Hash password dan insert
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $google_id = $_SESSION['google_register']['google_id'] ?? null;
            $foto = $_SESSION['google_register']['picture'] ?? null;
            
            $stmt2 = $conn->prepare("INSERT INTO users (nama, username, email, password, role, status, google_id, foto) VALUES (?, ?, ?, ?, ?, 'pending', ?, ?)");
            $stmt2->bind_param('sssssss', $nama, $username, $email, $hashed, $role, $google_id, $foto);
            if ($stmt2->execute()) {
                unset($_SESSION['google_register']);
                $success = 'Registrasi berhasil! Menunggu persetujuan Admin.';
            } else {
                $error = 'Gagal mendaftarkan akun. Silakan coba lagi.';
            }
        }
    }
}

$nama_val = $_POST['nama'] ?? $_SESSION['google_register']['name'] ?? '';
$email_val = $_POST['email'] ?? $_SESSION['google_register']['email'] ?? '';
$username_val = $_POST['username'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Register akun baru untuk Gym Management System">
<title>Register | Gym Management</title>
<link href="<?= asset('vendor/fontawesome-free/css/all.min.css') ?>" rel="stylesheet">
<link href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  .bg-register-gradient {
    background: linear-gradient(135deg, #4e73df 0%, #224abe 50%, #1cc88a 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
  }
  .card-register {
    border: none;
    border-radius: 1rem;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(10px);
    box-shadow: 0 0.5rem 2rem rgba(0,0,0,.25);
    animation: fadeInUp .6s ease-out;
  }
  @keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to   { opacity: 1; transform: translateY(0); }
  }
  .register-icon {
    background: linear-gradient(135deg, #4e73df, #1cc88a);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }
  .form-control-user {
    border-radius: 2rem !important;
    padding: .75rem 1.25rem;
    transition: border-color .3s, box-shadow .3s;
  }
  .form-control-user:focus {
    border-color: #4e73df;
    box-shadow: 0 0 0 .2rem rgba(78,115,223,.25);
  }
  .btn-register {
    background: linear-gradient(135deg, #4e73df, #1cc88a);
    border: none;
    border-radius: 2rem;
    padding: .75rem;
    font-weight: 700;
    font-size: 1rem;
    letter-spacing: .5px;
    color: #fff;
    transition: transform .2s, box-shadow .3s;
  }
  .btn-register:hover {
    transform: translateY(-2px);
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.2);
    color: #fff;
  }
  .btn-register:active {
    transform: translateY(0);
  }
  .divider-line {
    border-top: 1px solid #e3e6f0;
    margin: 1.5rem 0;
  }
  .link-login {
    color: #4e73df;
    font-weight: 600;
    transition: color .2s;
  }
  .link-login:hover {
    color: #224abe;
    text-decoration: none;
  }
  .password-wrapper {
    position: relative;
  }
  .toggle-password {
    position: absolute;
    right: 1.25rem;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #b7b9cc;
    transition: color .2s;
    z-index: 10;
  }
  .toggle-password:hover {
    color: #4e73df;
  }
  .form-row .form-group { margin-bottom: 1rem; }
  select.form-control-user {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%236e707e' d='M6 8.5L1 3.5h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 1.25rem center;
    padding-right: 2.5rem;
  }
</style>
</head>
<body class="bg-register-gradient">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-xl-7 col-lg-8 col-md-10">
      <div class="card card-register my-5">
        <div class="card-body p-0">
          <div class="p-5">

            <!-- Header -->
            <div class="text-center mb-4">
              <i class="fas fa-user-plus fa-3x register-icon mb-3"></i>
              <h1 class="h4 text-gray-900 mb-1">Buat Akun Baru</h1>
              <p class="text-muted small">Isi formulir di bawah untuk mendaftar</p>
            </div>

            <!-- Alert Messages -->
            <?php if (isset($_SESSION['google_register']) && !$error && !$success): ?>
              <div class="alert alert-info d-flex align-items-center" role="alert">
                <i class="fab fa-google mr-2"></i>
                Melanjutkan pendaftaran dengan Google. Silakan lengkapi username, password dan role Anda.
              </div>
            <?php endif; ?>
            <?php if ($error): ?>
              <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?= htmlspecialchars($error) ?>
              </div>
            <?php endif; ?>
            <?php if ($success): ?>
              <div class="alert alert-success d-flex align-items-center" role="alert">
                <i class="fas fa-check-circle mr-2"></i>
                <?= htmlspecialchars($success) ?>
              </div>
            <?php endif; ?>

            <!-- Register Form -->
            <form method="post" id="registerForm" class="user" autocomplete="off">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

              <!-- Nama Lengkap -->
              <div class="form-group">
                <div class="input-group">
                  <div class="input-group-prepend">
                    <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                      <i class="fas fa-user text-primary"></i>
                    </span>
                  </div>
                  <input type="text" name="nama" id="nama" class="form-control form-control-user"
                         style="border-radius:0 2rem 2rem 0;"
                         placeholder="Nama Lengkap"
                         value="<?= htmlspecialchars($nama_val) ?>" required>
                </div>
              </div>

              <!-- Email -->
              <div class="form-group">
                <div class="input-group">
                  <div class="input-group-prepend">
                    <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                      <i class="fas fa-envelope text-primary"></i>
                    </span>
                  </div>
                  <input type="email" name="email" id="email" class="form-control form-control-user"
                         style="border-radius:0 2rem 2rem 0;"
                         placeholder="Alamat Email"
                         value="<?= htmlspecialchars($email_val) ?>" required <?php if(isset($_SESSION['google_register'])) echo 'readonly'; ?>>
                </div>
              </div>

              <!-- Username -->
              <div class="form-group">
                <div class="input-group">
                  <div class="input-group-prepend">
                    <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                      <i class="fas fa-at text-primary"></i>
                    </span>
                  </div>
                  <input type="text" name="username" id="username" class="form-control form-control-user"
                         style="border-radius:0 2rem 2rem 0;"
                         placeholder="Username (min. 4 karakter)"
                         value="<?= htmlspecialchars($username_val) ?>" required minlength="4">
                </div>
              </div>

              <!-- Password -->
              <div class="form-group">
                <div class="input-group password-wrapper">
                  <div class="input-group-prepend">
                    <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                      <i class="fas fa-lock text-primary"></i>
                    </span>
                  </div>
                  <input type="password" name="password" id="password" class="form-control form-control-user"
                         style="border-radius:0 2rem 2rem 0;"
                         placeholder="Password (min. 8 karakter, kombinasi huruf dan angka)" required minlength="8">
                  <span class="toggle-password" onclick="togglePwd('password', this)">
                    <i class="fas fa-eye"></i>
                  </span>
                </div>
              </div>

              <!-- Konfirmasi Password -->
              <div class="form-group">
                <div class="input-group password-wrapper">
                  <div class="input-group-prepend">
                    <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                      <i class="fas fa-lock text-primary"></i>
                    </span>
                  </div>
                  <input type="password" name="confirm_password" id="confirm_password" class="form-control form-control-user"
                         style="border-radius:0 2rem 2rem 0;"
                         placeholder="Konfirmasi Password" required minlength="6">
                  <span class="toggle-password" onclick="togglePwd('confirm_password', this)">
                    <i class="fas fa-eye"></i>
                  </span>
                </div>
              </div>

              <!-- Role Selection -->
              <div class="form-group">
                <div class="input-group">
                  <div class="input-group-prepend">
                    <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                      <i class="fas fa-user-tag text-primary"></i>
                    </span>
                  </div>
                  <select name="role" class="form-control form-control-user" style="border-radius:0 2rem 2rem 0; padding-top:0.6rem; padding-bottom:0.6rem; font-size:1rem;" required>
                    <option value="" disabled selected>-- Pilih Role Pendaftaran --</option>
                    <option value="kasir">Kasir</option>
                    <option value="trainer">Trainer</option>
                  </select>
                </div>
              </div>

              <!-- Submit -->
              <button type="submit" class="btn btn-register btn-block mb-3" id="btnRegister">
                <i class="fas fa-user-plus mr-1"></i> Daftar
              </button>
              
              <?php if (!isset($_SESSION['google_register'])): ?>
              <a href="<?= htmlspecialchars($google_login_url) ?>" class="btn btn-outline-danger btn-block w-100" style="border-radius: 2rem; padding: .75rem; font-weight: 600;">
                <i class="fab fa-google me-1"></i> Daftar dengan Google
              </a>
              <?php endif; ?>
            </form>

            <div class="divider-line"></div>

            <!-- Link ke Login -->
            <div class="text-center">
              <a class="link-login" href="<?= base_url('auth/login.php') ?>">
                <i class="fas fa-sign-in-alt mr-1"></i> Sudah punya akun? Login
              </a>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function togglePwd(fieldId, el) {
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

// Client-side password match validation
document.getElementById('registerForm').addEventListener('submit', function(e) {
  const pw = document.getElementById('password').value;
  const cp = document.getElementById('confirm_password').value;
  if (pw !== cp) {
    e.preventDefault();
    alert('Konfirmasi password tidak cocok!');
  }
});
</script>
</body>
</html>
