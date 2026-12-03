<?php

namespace App\Services;

use App\Models\Congreso;
use App\Models\Usuario;
use RuntimeException;

class ConstanciaCongresoPdf
{
    public function generate(Usuario $usuario, Congreso $congreso): string
    {
        $content = "0.1 0.25 0.4 rg\n";
        $content .= $this->drawText('CONSTANCIA DE PARTICIPACIÓN', 145, 720, 20, 45);
        $content .= "0 0 0 rg\n";
        $content .= $this->drawText('Se otorga la presente constancia a:', 72, 650, 14, 75);
        $content .= $this->drawText($usuario->nombre_completo, 72, 600, 24, 55);
        $content .= $this->drawText('Por cumplir con sus asistencias y completar la evaluación de satisfacción del congreso:', 72, 535, 12, 88);
        $content .= $this->drawText($congreso->nombre, 72, 485, 16, 68);
        $content .= $this->drawText('Edición '.$congreso->edicion, 72, 425, 12, 75);
        $content .= $this->drawText(
            'Celebrado del '.$congreso->fecha_inicio->format('d/m/Y').' al '.$congreso->fecha_fin->format('d/m/Y').'.',
            72,
            395,
            12,
            75
        );
        $content .= $this->drawText('Emitida el '.now()->format('d/m/Y'), 72, 330, 11, 75);
        $content .= "0.1 0.25 0.4 RG\n2 w\n72 285 m 540 285 l S\n";
        $content .= $this->drawText('SIGCCU · Constancia de participación', 72, 265, 9, 90);

        $stream = $content;
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream',
        ];

        $pdf = "%PDF-1.4\n".pack('C*', 37, 226, 227, 207, 211, 10);
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf
            ."trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\n"
            ."startxref\n".$xrefOffset."\n%%EOF";
    }

    private function drawText(string $text, int $x, int $y, int $size, int $wrapAt): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($encoded === false) {
            throw new RuntimeException('No fue posible codificar el texto de la constancia.');
        }

        $lines = explode("\n", wordwrap($encoded, $wrapAt, "\n", true));
        $drawing = "BT\n/F1 {$size} Tf\n";
        foreach ($lines as $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $drawing .= "1 0 0 1 {$x} {$y} Tm\n({$escaped}) Tj\n";
            $y -= $size + 8;
        }

        return $drawing."ET\n";
    }
}
