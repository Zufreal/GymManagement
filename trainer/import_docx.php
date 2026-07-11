<?php
require_once __DIR__ . '/../config/auth.php';
check_access(['admin']);
require_once __DIR__ . '/../vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $file = $_FILES['file']['tmp_name'];
    
    if (empty($file)) {
        header("Location: index.php?msg=file_empty");
        exit;
    }

    try {
        $phpWord = \PhpOffice\PhpWord\IOFactory::load($file);
        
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
                                $s->bind_param('ssss', $nama, $spesialisasi, $hp, $email);
                                $s->execute();
                            }
                        }
                    }
                }
            }
        }
        
        header("Location: index.php?msg=import_success");
        exit;
    } catch (Exception $e) {
        header("Location: index.php?msg=import_error");
        exit;
    }
}
header("Location: index.php");
exit;
