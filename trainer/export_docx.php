<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'owner']);
require_once __DIR__ . '/../vendor/autoload.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$id = (int)$_GET['id'];
$s = $conn->prepare("SELECT * FROM trainer WHERE id_trainer = ?");
$s->bind_param('i', $id);
$s->execute();
$r = $s->get_result()->fetch_assoc();

if (!$r) {
    header('Location: index.php');
    exit;
}

$phpWord = new \PhpOffice\PhpWord\PhpWord();
$section = $phpWord->addSection();
$section->addTitle('Profil Trainer', 1);

$section->addText('Nama Trainer: ' . $r['nama_trainer']);
$section->addText('Spesialisasi: ' . $r['spesialisasi']);
$section->addText('Nomor HP: ' . $r['nomor_hp']);
$section->addText('Email: ' . $r['email']);
$section->addText('Status: ' . $r['status']);

header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment;filename="Trainer_' . preg_replace('/[^A-Za-z0-9\-]/', '_', $r['nama_trainer']) . '.docx"');
header('Cache-Control: max-age=0');

$writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
$writer->save('php://output');
exit;
