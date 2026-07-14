<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin']);
require_once __DIR__ . '/../vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $file = $_FILES['file']['tmp_name'];
    
    if (empty($file)) {
        $_SESSION['swal_error'] = 'File kosong atau tidak dipilih.';
        header("Location: index.php");
        exit;
    }

    try {
        $phpWord = \PhpOffice\PhpWord\IOFactory::load($file);
        $inserted = 0;
        $failed = 0;
        $errors = [];
        
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
                    $isHeader = true;
                    foreach ($element->getRows() as $row) {
                        if ($isHeader) {
                            $isHeader = false;
                            continue; // Skip header row
                        }
                        
                        $cells = $row->getCells();
                        if (count($cells) >= 4) {
                            $data = [];
                            foreach ($cells as $cell) {
                                $text = '';
                                foreach ($cell->getElements() as $cellElement) {
                                    if ($cellElement instanceof \PhpOffice\PhpWord\Element\TextRun) {
                                        foreach ($cellElement->getElements() as $textElement) {
                                            if ($textElement instanceof \PhpOffice\PhpWord\Element\Text) {
                                                $text .= $textElement->getText();
                                            }
                                        }
                                    } elseif ($cellElement instanceof \PhpOffice\PhpWord\Element\Text) {
                                        $text .= $cellElement->getText();
                                    }
                                }
                                $data[] = trim($text);
                            }
                            
                            $nama = $data[0] ?? '';
                            $spesialisasi = $data[1] ?? '';
                            $hp = $data[2] ?? '';
                            $email = $data[3] ?? '';
                            
                            if ($nama) {
                                $s = $conn->prepare("INSERT INTO trainer (nama_trainer, spesialisasi, nomor_hp, email, status) VALUES (?, ?, ?, ?, 'aktif')");
                                if ($s) {
                                    $s->bind_param('ssss', $nama, $spesialisasi, $hp, $email);
                                    if ($s->execute()) {
                                        $inserted++;
                                    } else {
                                        $failed++;
                                        $errors[] = "Trainer $nama: " . $s->error;
                                    }
                                } else {
                                    $failed++;
                                    $errors[] = "Query Error: " . $conn->error;
                                }
                            } else {
                                $failed++;
                                $errors[] = "Nama trainer kosong.";
                            }
                        }
                    }
                }
            }
        }
        
        if ($inserted > 0) {
            $_SESSION['swal_success'] = "Berhasil mengimpor $inserted data trainer.";
            if ($failed > 0) {
                $_SESSION['swal_info'] = "$failed data gagal diimpor. (" . implode(', ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? '...' : '') . ")";
            }
        } else {
            $_SESSION['swal_error'] = "Tidak ada data yang berhasil diimpor. " . ($failed > 0 ? "Gagal: $failed baris. (" . implode(', ', array_slice($errors, 0, 3)) . ")" : "Pastikan format tabel sesuai.");
        }
        header("Location: index.php");
        exit;
    } catch (\Throwable $e) {
        $_SESSION['swal_error'] = "Terjadi kesalahan saat memproses file: " . $e->getMessage();
        header("Location: index.php");
        exit;
    }
}
header("Location: index.php");
exit;
