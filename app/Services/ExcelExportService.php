<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    /**
     * Stream file .xlsx langsung ke browser (hemat memori untuk ribuan baris).
     */
    public function streamXlsx(string $fileName, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($fileName, $headers, $rows) {
            $options = new Options();
            $writer = new Writer($options);
            $writer->openToFile('php://output');

            $headerStyle = new Style(
                fontBold: true,
                fontColor: Color::WHITE,
                backgroundColor: '1E293B',
            );

            $writer->addRow(Row::fromValuesWithStyle($headers, $headerStyle));

            foreach ($rows as $rowValues) {
                $cleanValues = array_map(fn ($v) => $v === null ? '' : (is_scalar($v) ? $v : (string) $v), $rowValues);
                $writer->addRow(Row::fromValues($cleanValues));
            }

            $writer->close();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
