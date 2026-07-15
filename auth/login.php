<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/google.php';

if (isset($_SESSION['user'])) redirect('dashboard/index.php');

$client = getGoogleClient();
$google_login_url = $client->createAuthUrl();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT id_user, nama, username, password, role, status, foto FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        if ($res && password_verify($password, $res['password'])) {
            if ($res['status'] === 'pending') {
                $error = 'Akun Anda sedang menunggu persetujuan Admin.';
            } elseif ($res['status'] === 'nonaktif') {
                $error = 'Akun Anda telah dinonaktifkan.';
            } elseif ($res['status'] === 'aktif') {
                unset($res['password']);
                $_SESSION['user'] = $res;
                redirect('dashboard/index.php');
            } else {
                $error = 'Status akun tidak valid.';
            }
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Gym Management</title>
<link href="<?= asset('vendor/fontawesome-free/css/all.min.css') ?>" rel="stylesheet">
<link href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  .bg-login-gradient {
    background: linear-gradient(135deg, #4e73df 0%, #224abe 50%, #1cc88a 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
  }
  .card-login {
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
  .login-icon {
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
  .btn-login {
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
  .btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.2);
    color: #fff;
  }
  .btn-login:active {
    transform: translateY(0);
  }
  .divider-line {
    border-top: 1px solid #e3e6f0;
    margin: 1.5rem 0;
  }
  .link-register {
    color: #4e73df;
    font-weight: 600;
    transition: color .2s;
  }
  .link-register:hover {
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
</style>
</head>
<body class="bg-login-gradient">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-xl-5 col-lg-6 col-md-8">
      <div class="card card-login my-5">
        <div class="card-body p-0">
          <div class="p-5">
            <div class="text-center mb-4">
              <i class="fas fa-dumbbell fa-3x login-icon mb-3"></i>
              <h1 class="h4 text-gray-900 mb-1"><?= htmlspecialchars($gym_settings['gym_name'] ?? 'AmbaGym') ?> Login</h1>
              <p class="text-muted small">Selamat datang kembali!</p>
            </div>
            
            <?php if ($error): ?>
              <div class="alert alert-danger d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($error) ?>
              </div>
            <?php endif; ?>

            <form method="post" class="user">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              
              <div class="form-group mb-3">
                <div class="input-group">
                  <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                    <i class="fas fa-user text-primary"></i>
                  </span>
                  <input type="text" name="username" class="form-control form-control-user" style="border-radius:0 2rem 2rem 0;" placeholder="Username" required>
                </div>
              </div>

              <div class="form-group mb-4 password-wrapper">
                <div class="input-group">
                  <span class="input-group-text" style="border-radius:2rem 0 0 2rem; border:1px solid #d1d3e2; background:#f8f9fc;">
                    <i class="fas fa-lock text-primary"></i>
                  </span>
                  <input type="password" name="password" id="password" class="form-control form-control-user" style="border-radius:0 2rem 2rem 0;" placeholder="Password" required>
                  <span class="toggle-password" onclick="togglePwd()">
                    <i class="fas fa-eye" id="toggleIcon"></i>
                  </span>
                </div>
              </div>

              <div class="form-group mb-3 d-flex justify-content-between align-items-center">
                <div class="form-check custom-checkbox small">
                  <input type="checkbox" class="form-check-input" id="customCheck">
                  <label class="form-check-label text-muted" for="customCheck">Ingat Saya</label>
                </div>
                <a href="<?= base_url('auth/forgot_password.php') ?>" class="small text-primary fw-semibold text-decoration-none">
                  <i class="fas fa-key me-1"></i>Lupa Password?
                </a>
              </div>

              <button type="submit" class="btn btn-login btn-block w-100 mb-3">
                <i class="fas fa-sign-in-alt me-1"></i> Login
              </button>
              
              <a href="<?= htmlspecialchars($google_login_url) ?>" class="btn btn-outline-danger btn-block w-100" style="border-radius: 2rem; padding: .75rem; font-weight: 600;">
                <i class="fab fa-google me-1"></i> Login dengan Google
              </a>
            </form>
            
            <div class="divider-line"></div>
            
            <div class="text-center">
              <a class="link-register" href="<?= base_url('auth/register.php') ?>">
                <i class="fas fa-user-plus me-1"></i> Belum punya akun? Daftar!
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
function togglePwd() {
  const input = document.getElementById('password');
  const icon = document.getElementById('toggleIcon');
  if (input.type === 'password') {
    input.type = 'text';
    icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    input.type = 'password';
    icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
}
</script>
</body>
</html>
