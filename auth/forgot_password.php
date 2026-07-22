<?php
session_start();
require_once __DIR__ . '/../config/database.php';
if (isset($_SESSION['user'])) redirect('dashboard/index.php');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan alamat email yang valid.';
    } else {
        // Cek apakah email ada di database
        $stmt = $conn->prepare("SELECT id_user, nama FROM users WHERE email = ? AND status = 'aktif' LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user) {
            // Hapus token lama untuk email ini
            $del = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
            $del->bind_param('s', $email);
            $del->execute();

            // Buat token baru (aman secara kriptografi)
            $token = bin2hex(random_bytes(32));
            $ins = $conn->prepare("INSERT INTO password_resets (email, token) VALUES (?, ?)");
            $ins->bind_param('ss', $email, $token);
            $ins->execute();

            // Kirim email berisi link reset
            require_once __DIR__ . '/../helpers/mail_helper.php';
            $reset_link = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/AmbaGym-main/auth/reset_password.php?token=' . $token;
            $subject = "Reset Password Akun AmbaGym Anda";
            $body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                    <div style='background: linear-gradient(135deg, #4e73df, #1cc88a); padding: 30px; text-align: center; border-radius: 8px 8px 0 0;'>
                        <h1 style='color: white; margin: 0; font-size: 24px;'>🏋️ AmbaGym</h1>
                        <p style='color: rgba(255,255,255,0.9); margin: 8px 0 0 0;'>Sistem Manajemen Gym</p>
                    </div>
                    <div style='background: #ffffff; padding: 40px; border: 1px solid #e3e6f0; border-radius: 0 0 8px 8px;'>
                        <h2 style='color: #2d3748; margin-top: 0;'>Permintaan Reset Password</h2>
                        <p style='color: #4a5568;'>Halo <strong>" . htmlspecialchars($user['nama']) . "</strong>,</p>
                        <p style='color: #4a5568;'>Kami menerima permintaan untuk mereset password akun AmbaGym Anda. Klik tombol di bawah ini untuk membuat password baru:</p>
                        <div style='text-align: center; margin: 30px 0;'>
                            <a href='" . $reset_link . "' style='background: linear-gradient(135deg, #4e73df, #1cc88a); color: white; text-decoration: none; padding: 14px 32px; border-radius: 50px; font-size: 16px; font-weight: bold; display: inline-block;'>
                                🔑 Reset Password Sekarang
                            </a>
                        </div>
                        <p style='color: #718096; font-size: 14px; border-top: 1px solid #e3e6f0; padding-top: 20px;'>
                            ⚠️ <strong>Penting:</strong> Link ini hanya berlaku selama <strong>1 jam</strong>. Jika Anda tidak meminta reset password, abaikan email ini — akun Anda tetap aman.
                        </p>
                        <p style='color: #718096; font-size: 12px; margin-bottom: 0;'>Jika tombol tidak bekerja, copy dan paste link berikut ke browser Anda:<br>
                            <a href='" . $reset_link . "' style='color: #4e73df; word-break: break-all;'>" . $reset_link . "</a>
                        </p>
                    </div>
                    <p style='text-align: center; color: #a0aec0; font-size: 12px; margin-top: 20px;'>Salam Bugar, Tim AmbaGym 🏋️</p>
                </div>
            ";
            send_email($email, $subject, $body);
        }
        // Selalu tampilkan pesan sukses (tidak memberitahu apakah email ada atau tidak, demi keamanan)
        $success = 'Jika email Anda terdaftar dan aktif di sistem kami, link reset password sudah kami kirimkan. Silakan cek kotak masuk atau folder Spam Anda.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Lupa Password - AmbaGym Gym Management System">
<title>Lupa Password | Gym Management</title>
<link href="<?= asset('vendor/fontawesome-free/css/all.min.css') ?>" rel="stylesheet">
<link href="https://fonts.googleapis.com/css?family=Nunito:200,300,400,600,700,800,900" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= asset('css/forgot_password.css') ?>" rel="stylesheet">
</head>
<body class="bg-gradient-page">
<div class="container">
  <div class="row justify-content-center">
    <div class="col-xl-5 col-lg-6 col-md-8">
      <div class="card card-forgot my-5">

        <!-- Header Card -->
        <div class="card-header-custom">
          <div class="icon-wrap">
            <i class="fas fa-key fa-2x text-white"></i>
          </div>
          <h1 class="h4 text-white mb-1 fw-bold">Lupa Password?</h1>
          <p class="text-white-50 small mb-0">Tenang, kami akan bantu memulihkannya!</p>
        </div>

        <div class="p-4 p-md-5">

          <?php if ($error): ?>
            <div class="alert alert-danger d-flex align-items-center" role="alert">
              <i class="fas fa-exclamation-circle me-2"></i>
              <?= htmlspecialchars($error) ?>
            </div>
          <?php endif; ?>

          <?php if ($success): ?>
            <div class="alert alert-success success-animation" role="alert">
              <div class="text-center mb-3">
                <i class="fas fa-envelope-open-text fa-3x text-success"></i>
              </div>
              <p class="mb-0 text-center fw-semibold"><?= htmlspecialchars($success) ?></p>
            </div>
            <div class="text-center mt-3">
              <a href="<?= base_url('auth/login.php') ?>" class="btn-submit btn">
                <i class="fas fa-sign-in-alt me-2"></i>Kembali ke Login
              </a>
            </div>
          <?php else: ?>
            <p class="text-muted small text-center mb-4">
              Masukkan alamat email yang terdaftar di akun Anda. Kami akan mengirimkan link untuk membuat password baru.
            </p>

            <form method="post" id="forgotForm">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

              <div class="form-group mb-4">
                <label class="form-label fw-semibold text-dark mb-2">
                  <i class="fas fa-envelope me-1 text-primary"></i> Alamat Email
                </label>
                <div class="input-group">
                  <span class="input-group-text-custom">
                    <i class="fas fa-envelope text-primary"></i>
                  </span>
                  <input type="email" name="email" id="email"
                         class="form-control form-control-custom"
                         placeholder="email@contoh.com"
                         value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                         required autofocus>
                </div>
              </div>

              <button type="submit" class="btn-submit btn" id="btnSubmit">
                <i class="fas fa-paper-plane me-2"></i> Kirim Link Reset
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
document.getElementById('forgotForm')?.addEventListener('submit', function() {
  const btn = document.getElementById('btnSubmit');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Mengirim...';
});
</script>
</body>
</html>
