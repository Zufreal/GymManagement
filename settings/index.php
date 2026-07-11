<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'owner']);

$page_title = 'Pengaturan Gym';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    $settings_to_update = [
        'gym_name' => trim($_POST['gym_name'] ?? ''),
        'gym_address' => trim($_POST['gym_address'] ?? ''),
        'gym_phone' => trim($_POST['gym_phone'] ?? ''),
        'operational_hours' => trim($_POST['operational_hours'] ?? '')
    ];

    $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    
    $success = true;
    foreach ($settings_to_update as $key => $val) {
        $stmt->bind_param('ss', $key, $val);
        if (!$stmt->execute()) {
            $success = false;
        }
    }

    if ($success) {
        $_SESSION['swal_success'] = 'Pengaturan berhasil diperbarui!';
        // Update global variable for immediate effect on the same request
        foreach ($settings_to_update as $key => $val) {
            $gym_settings[$key] = $val;
        }
    } else {
        $_SESSION['swal_error'] = 'Gagal menyimpan pengaturan.';
    }
    
    redirect('settings/index.php');
}

include __DIR__ . '/../layouts/header.php';
include __DIR__ . '/../layouts/sidebar.php';
include __DIR__ . '/../layouts/navbar.php';
?>

<h1 class="h3 mb-4 text-gray-800">Pengaturan Gym</h1>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Informasi Umum Gym</h6>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    
                    <div class="form-group">
                        <label for="gym_name" class="font-weight-bold">Nama Gym <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="gym_name" name="gym_name" value="<?= htmlspecialchars($gym_settings['gym_name']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="gym_address" class="font-weight-bold">Alamat Lengkap</label>
                        <textarea class="form-control" id="gym_address" name="gym_address" rows="3"><?= htmlspecialchars($gym_settings['gym_address']) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="gym_phone" class="font-weight-bold">Nomor Telepon / WhatsApp</label>
                        <input type="text" class="form-control" id="gym_phone" name="gym_phone" value="<?= htmlspecialchars($gym_settings['gym_phone']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="operational_hours" class="font-weight-bold">Jam Operasional</label>
                        <input type="text" class="form-control" id="operational_hours" name="operational_hours" value="<?= htmlspecialchars($gym_settings['operational_hours']) ?>" placeholder="Cth: Senin - Sabtu (06:00 - 22:00)">
                    </div>

                    <hr>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Pengaturan</button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Info & Petunjuk</h6>
            </div>
            <div class="card-body">
                <p>Pengaturan ini digunakan untuk menampilkan identitas Gym di seluruh aplikasi, seperti:</p>
                <ul>
                    <li>Judul Aplikasi (Header & Sidebar)</li>
                    <li>Struk / Invoice Pembayaran</li>
                    <li>Laporan & Cetakan dokumen</li>
                </ul>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-1"></i> Perubahan yang Anda simpan akan langsung berlaku untuk semua pengguna yang sedang login.
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
