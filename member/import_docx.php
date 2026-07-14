<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin', 'kasir']);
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
                        if (count($cells) >= 5) {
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
                            
                            $kode = $data[0] ?? '';
                            $nama = $data[1] ?? '';
                            $jk = strtoupper($data[2] ?? '');
                            $hp = $data[3] ?? '';
                            $alamat = $data[4] ?? '';
                            
                            if ($jk !== 'L' && $jk !== 'P') {
                                if (strpos($jk, 'LAKI') !== false) $jk = 'L';
                                elseif (strpos($jk, 'PEREMPUAN') !== false || strpos($jk, 'WANITA') !== false) $jk = 'P';
                                else $jk = 'L';
                            }
                            
                            if ($kode && $nama) {
                                $s = $conn->prepare("INSERT INTO member (kode_member, nama_lengkap, jenis_kelamin, nomor_hp, alamat, status, tanggal_daftar) VALUES (?, ?, ?, ?, ?, 'aktif', CURDATE())");
                                if ($s) {
                                    $s->bind_param('sssss', $kode, $nama, $jk, $hp, $alamat);
                                    if ($s->execute()) {
                                        $inserted++;
                                    } else {
                                        $failed++;
                                        $errors[] = "Kode $kode: " . $s->error;
                                    }
                                } else {
                                    $failed++;
                                    $errors[] = "Query Error: " . $conn->error;
                                }
                            } else {
                                $failed++;
                                $errors[] = "Kode atau nama kosong.";
                            }
                        }
                    }
                }
            }
        }
        
        if ($inserted > 0) {
            $_SESSION['swal_success'] = "Berhasil mengimpor $inserted data member.";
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
