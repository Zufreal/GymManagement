<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'kasir']);
require_once __DIR__ . '/../vendor/autoload.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = (int)$_GET['id'];
$s = $conn->prepare("SELECT m.*, ms.nama_paket FROM member m LEFT JOIN membership ms ON m.membership_id=ms.id_membership WHERE m.id_member = ?");
$s->bind_param('i', $id);
$s->execute();
$r = $s->get_result()->fetch_assoc();

if (!$r) {
    header('Location: index.php');
    exit;
}

$phpWord = new \PhpOffice\PhpWord\PhpWord();
$section = $phpWord->addSection();
$section->addTitle('Profil Member', 1);

$section->addText('Kode Member: ' . $r['kode_member']);
$section->addText('Nama Lengkap: ' . $r['nama_lengkap']);
$section->addText('Jenis Kelamin: ' . ($r['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan'));
$section->addText('Nomor HP: ' . $r['nomor_hp']);
$section->addText('Alamat: ' . $r['alamat']);
$section->addText('Paket Membership: ' . ($r['nama_paket'] ?? '-'));
$section->addText('Status: ' . $r['status']);
$section->addText('Tanggal Daftar: ' . $r['tanggal_daftar']);
$section->addText('Tanggal Berakhir: ' . ($r['tanggal_berakhir'] ?? '-'));

header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment;filename="Member_' . $r['kode_member'] . '.docx"');
header('Cache-Control: max-age=0');

$writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
$writer->save('php://output');
exit;
