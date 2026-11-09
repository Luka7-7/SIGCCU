<?php

namespace App\Services;

class BitacoraCongresoExcel
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|null>>  $rows
     */
    public function generate(array $headers, iterable $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<?mso-application progid="Excel.Sheet"?>'
            .'<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
            .'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            .'<Worksheet ss:Name="Bitacora"><Table>';

        foreach ([$headers] as $row) {
            $xml .= '<Row>';
            foreach ($row as $value) {
                $xml .= '<Cell><Data ss:Type="String">'.$this->escape((string) $value).'</Data></Cell>';
            }
            $xml .= '</Row>';
        }

        foreach ($rows as $row) {
            $xml .= '<Row>';
            foreach ($row as $value) {
                $xml .= '<Cell><Data ss:Type="String">'.$this->escape((string) $value).'</Data></Cell>';
            }
            $xml .= '</Row>';
        }

        return $xml.'</Table></Worksheet></Workbook>';
    }

    private function escape(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
