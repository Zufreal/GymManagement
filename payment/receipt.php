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
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Inter', 'Segoe UI', sans-serif; background: #f0f2f5; color: #333; }
    
    .receipt-wrapper {
        max-width: 420px;
        margin: 30px auto;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 24px rgba(0,0,0,0.12);
        overflow: hidden;
    }

    /* Header */
    .receipt-header {
        background: linear-gradient(135deg, #4e73df 0%, #224abe 50%, #1cc88a 100%);
        color: #fff;
        text-align: center;
        padding: 28px 20px 22px;
    }
    .receipt-header h1 { font-size: 22px; font-weight: 700; letter-spacing: 2px; margin-bottom: 4px; }
    .receipt-header p { font-size: 12px; opacity: 0.85; }

    /* Invoice Number */
    .inv-badge {
        text-align: center;
        padding: 14px;
        border-bottom: 1px dashed #ddd;
    }
    .inv-badge span {
        display: inline-block;
        background: #eef2ff;
        color: #4e73df;
        font-weight: 700;
        font-size: 14px;
        padding: 6px 18px;
        border-radius: 20px;
        letter-spacing: 1px;
    }

    /* Body */
    .receipt-body { padding: 20px 24px; }

    .info-section { margin-bottom: 18px; }
    .info-section h3 {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        color: #999;
        margin-bottom: 8px;
        font-weight: 600;
    }
    .info-row {
        display: flex;
        justify-content: space-between;
        padding: 5px 0;
        font-size: 13px;
    }
    .info-row .label { color: #777; }
    .info-row .value { font-weight: 600; text-align: right; max-width: 60%; }

    /* Divider */
    .divider { border-top: 1px dashed #ddd; margin: 16px 0; }

    /* Total */
    .total-section {
        background: #f8f9fc;
        border-radius: 8px;
        padding: 16px;
        margin: 16px 0;
    }
    .total-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .total-row .label { font-size: 14px; font-weight: 600; color: #555; }
    .total-row .value { font-size: 22px; font-weight: 700; color: #1cc88a; }

    /* Method badge */
    .method-badge {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
    }
    .method-cash { background: #d4edda; color: #155724; }
    .method-transfer { background: #cce5ff; color: #004085; }
    .method-qris { background: #fff3cd; color: #856404; }

    /* Footer */
    .receipt-footer {
        text-align: center;
        padding: 18px 20px 24px;
        border-top: 1px dashed #ddd;
    }
    .receipt-footer .thanks { font-size: 14px; font-weight: 600; color: #333; margin-bottom: 4px; }
    .receipt-footer .sub { font-size: 11px; color: #999; }

    /* Actions (hidden on print) */
    .actions {
        text-align: center;
        padding: 20px;
    }
    .actions .btn {
        display: inline-block;
        padding: 10px 24px;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        margin: 0 6px;
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .actions .btn:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
    .btn-print { background: #4e73df; color: #fff; }
    .btn-back { background: #e3e6f0; color: #5a5c69; }

    /* Print styles */
    @media print {
        body { background: #fff; }
        .receipt-wrapper { box-shadow: none; margin: 0 auto; border-radius: 0; }
        .actions { display: none !important; }
        .receipt-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .total-section { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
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
