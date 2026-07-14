<?php
require_once __DIR__ . '/vendor/autoload.php';

// Create a docx file
$phpWord = new \PhpOffice\PhpWord\PhpWord();
$section = $phpWord->addSection();
$table = $section->addTable();
$table->addRow();
$table->addCell()->addText('Kode Member');
$table->addCell()->addText('Nama Lengkap');
$table->addCell()->addText('Jenis Kelamin');
$table->addCell()->addText('Nomor HP');
$table->addCell()->addText('Alamat');

$table->addRow();
$table->addCell()->addText('M001');
$table->addCell()->addText('Budi');
$table->addCell()->addText('L');
$table->addCell()->addText('08123456789');
$table->addCell()->addText('Jl. Jendral Sudirman');

$objWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'Word2007');
$objWriter->save('test.docx');

// Parse it
$phpWord2 = \PhpOffice\PhpWord\IOFactory::load('test.docx');
foreach ($phpWord2->getSections() as $section) {
    foreach ($section->getElements() as $element) {
        if ($element instanceof \PhpOffice\PhpWord\Element\Table) {
            foreach ($element->getRows() as $row) {
                $cells = $row->getCells();
                echo "Row cells: " . count($cells) . "\n";
                foreach ($cells as $cell) {
                    $text = '';
                    foreach ($cell->getElements() as $cellElement) {
                        echo "  Cell element: " . get_class($cellElement) . "\n";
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
                    echo "  Text: " . trim($text) . "\n";
                }
            }
        }
    }
}
