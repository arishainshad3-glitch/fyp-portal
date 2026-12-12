<?php
declare(strict_types=1);

// FPDF's built-in fonts use Windows-1252, so convert text before drawing it.
function pdf_text(string $text): string
{
    return mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
}

// Draw a simple table with a header row.
function pdf_table(FPDF $pdf, array $headers, array $widths, array $rows): void
{
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetFillColor(190, 227, 244);
    foreach ($headers as $i => $header) {
        $pdf->Cell($widths[$i], 8, pdf_text((string) $header), 1, 0, 'L', true);
    }
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 9);
    foreach ($rows as $row) {
        foreach ($row as $i => $cell) {
            $limit = (int) floor($widths[$i] / 1.9);
            $pdf->Cell($widths[$i], 7, pdf_text(mb_strimwidth((string) $cell, 0, $limit, '...')), 1);
        }
        $pdf->Ln();
    }
}