<?php
declare(strict_types=1);
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../../app/pdf.php';

require_role('admin', 'committee');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT g.name, b.name AS batch, s.name AS supervisor, t.status AS topic_status,
            (SELECT COUNT(*) FROM progress_logs l WHERE l.group_id = g.id) AS logs,
            (SELECT COUNT(*) FROM progress_logs l WHERE l.group_id = g.id AND l.status = ?) AS approved_logs,
            (SELECT COUNT(*) FROM documents d WHERE d.group_id = g.id) AS docs
     FROM project_groups g
     JOIN batches b ON b.id = g.batch_id
     LEFT JOIN users s ON s.id = g.supervisor_id
     LEFT JOIN topics t ON t.group_id = g.id
     ORDER BY b.starts_on DESC, g.name'
);
$stmt->execute(['approved']);

$data = [];
foreach ($stmt->fetchAll() as $row) {
    $data[] = [
        $row['name'],
        $row['batch'],
        $row['supervisor'] ?? 'Not allocated',
        $row['topic_status'] !== null ? ucfirst(str_replace('_', ' ', $row['topic_status'])) : 'No topic',
        $row['logs'] . ' (' . $row['approved_logs'] . ' approved)',
        (string) $row['docs'],
    ];
}

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, pdf_text('Batch progress report'), 0, 1);
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 6, pdf_text('Generated ' . date('Y-m-d H:i')), 0, 1);
$pdf->Ln(4);
pdf_table($pdf, ['Group', 'Batch', 'Supervisor', 'Topic', 'Progress logs', 'Documents'], [45, 30, 55, 45, 45, 30], $data);
$pdf->Output('I', 'batch-progress.pdf');