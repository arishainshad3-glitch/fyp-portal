<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/pdf.php';

require_role('admin', 'committee');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT g.name, b.name AS batch, r.total, r.grade, r.published_at
     FROM results r
     JOIN project_groups g ON g.id = r.group_id
     JOIN batches b ON b.id = g.batch_id
     ORDER BY b.starts_on DESC, g.name'
);
$stmt->execute();

$data = [];
foreach ($stmt->fetchAll() as $row) {
    $data[] = [
        $row['name'],
        $row['batch'],
        number_format((float) $row['total'], 2),
        $row['grade'],
        $row['published_at'] !== null ? 'Published' : 'Not published',
    ];
}

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, pdf_text('Result sheet'), 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, pdf_text('Generated ' . date('Y-m-d H:i')), 0, 1);
$pdf->Ln(4);
pdf_table($pdf, ['Group', 'Batch', 'Total', 'Grade', 'Status'], [55, 35, 25, 20, 45], $data);
$pdf->Output('I', 'result-sheet.pdf');