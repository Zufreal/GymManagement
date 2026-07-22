<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'kasir']);

$id = (int)($_GET['id'] ?? 0);
if (!$id) { redirect('payment/index.php'); }

$stmt = $conn->prepare("
    SELECT p.*, m.kode_member, m.nama_lengkap, m.nomor_hp, m.alamat,
           ms.nama_paket AS ms_nama, ms.durasi,
           pk.nama_paket AS pk_nama
    FROM pembayaran p
    LEFT JOIN member m ON p.member_id = m.id_member
    LEFT JOIN membership ms ON p.membership_id = ms.id_membership
    LEFT JOIN paket pk ON p.paket_id = pk.id_paket
    WHERE p.id_pembayaran = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    $_SESSION['swal_error'] = 'Data pembayaran tidak ditemukan.';
    redirect('payment/index.php');
}

$inv_no = 'INV-' . str_pad($data['id_pembayaran'], 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Struk <?= $inv_no ?> | <?= htmlspecialchars($gym_settings['gym_name'] ?? 'AmbaGym') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('css/receipt.css') ?>" rel="stylesheet">
</head>
<body>

<div class="receipt-wrapper">
    <div class="receipt-header">
        <h1>🏋️ <?= mb_strtoupper(htmlspecialchars($gym_settings['gym_name'] ?? 'AMBAGYM')) ?></h1>
        <p><?= htmlspecialchars($gym_settings['gym_address'] ?? 'Gym Management System') ?></p>
        <?php if (!empty($gym_settings['gym_phone'])): ?>
        <p style="font-size: 11px; margin-top: 4px;">📞 <?= htmlspecialchars($gym_settings['gym_phone']) ?></p>
        <?php endif; ?>
    </div>

    <div class="inv-badge">
        <span><?= $inv_no ?></span>
    </div>

    <div class="receipt-body">
        <!-- Info Member -->
        <div class="info-section">
            <h3>Informasi Member</h3>
            <div class="info-row">
                <span class="label">Nama</span>
                <span class="value"><?= htmlspecialchars($data['nama_lengkap'] ?? '-') ?></span>
            </div>
            <div class="info-row">
                <span class="label">Kode Member</span>
                <span class="value"><?= htmlspecialchars($data['kode_member'] ?? '-') ?></span>
            </div>
            <?php if (!empty($data['nomor_hp'])): ?>
            <div class="info-row">
                <span class="label">No. HP</span>
                <span class="value"><?= htmlspecialchars($data['nomor_hp']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <div class="divider"></div>

        <!-- Detail Transaksi -->
        <div class="info-section">
            <h3>Detail Transaksi</h3>
            <div class="info-row">
                <span class="label">Tanggal</span>
                <span class="value"><?= date('d M Y', strtotime($data['tanggal_bayar'])) ?></span>
            </div>
            <?php if (!empty($data['ms_nama'])): ?>
            <div class="info-row">
                <span class="label">Membership</span>
                <span class="value"><?= htmlspecialchars($data['ms_nama']) ?> (<?= $data['durasi'] ?> hari)</span>
            </div>
            <?php endif; ?>
            <?php if (!empty($data['pk_nama'])): ?>
            <div class="info-row">
                <span class="label">Paket Gym</span>
                <span class="value"><?= htmlspecialchars($data['pk_nama']) ?></span>
            </div>
            <?php endif; ?>
            <div class="info-row">
                <span class="label">Metode</span>
                <span class="value">
                    <?php
                    $met = $data['metode_pembayaran'];
                    $cls = 'method-' . $met;
                    ?>
                    <span class="method-badge <?= $cls ?>"><?= strtoupper($met) ?></span>
                </span>
            </div>
            <?php if (!empty($data['keterangan'])): ?>
            <div class="info-row">
                <span class="label">Keterangan</span>
                <span class="value"><?= htmlspecialchars($data['keterangan']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Total -->
        <div class="total-section">
            <div class="total-row">
                <span class="label">TOTAL BAYAR</span>
                <span class="value"><?= rupiah($data['jumlah_bayar']) ?></span>
            </div>
        </div>
    </div>

    <div class="receipt-footer">
        <div class="thanks">Terima kasih! 💪</div>
        <div class="sub">Simpan struk ini sebagai bukti pembayaran.</div>
        <div class="sub" style="margin-top:4px;">Dicetak: <?= date('d M Y, H:i') ?></div>
    </div>
</div>

<div class="actions">
    <button class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Cetak Struk</button>
    <a class="btn btn-back" href="<?= base_url('payment/index.php') ?>">← Kembali</a>
</div>

</body>
</html>
