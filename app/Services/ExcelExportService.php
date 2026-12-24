<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    /**
     * Stream file .xlsx langsung ke browser (hemat memori untuk ribuan baris).
     *
     * @param array<int, float> $columnWidths Map 1-indexed column => width
     */
    public function streamXlsx(string $fileName, array $headers, iterable $rows, array $columnWidths = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $columnWidths) {
            $options = new Options(
                FALLBACK_STYLE: new Style(
                    fontSize: 11,
                    fontName: 'Calibri',
                    cellVerticalAlignment: CellVerticalAlignment::CENTER,
                ),
                DEFAULT_COLUMN_WIDTH: 24.0,
                DEFAULT_ROW_HEIGHT: 22.0,
            );

            foreach ($headers as $idx => $headerText) {
                $colIndex = $idx + 1;
                $width = $columnWidths[$colIndex] ?? max(18.0, min(36.0, mb_strlen((string) $headerText) + 10.0));
                $options->setColumnWidth((float) $width, $colIndex);
            }

            $writer = new Writer($options);
            $writer->openToFile('php://output');

            $border = new Border(
                new BorderPart(BorderName::BOTTOM, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::RIGHT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::LEFT, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::TOP, 'CBD5E1', BorderWidth::THIN, BorderStyle::SOLID),
            );

            $headerStyle = new Style(
                fontBold: true,
                fontSize: 11,
                fontColor: Color::WHITE,
                backgroundColor: '0F172A',
                cellAlignment: CellAlignment::LEFT,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $border,
            );

            $rowStyle = new Style(
                fontSize: 11,
                fontColor: '0F172A',
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $border,
            );

            $writer->addRow(Row::fromValuesWithStyle($headers, $headerStyle));

            foreach ($rows as $rowValues) {
                $cleanValues = array_map(fn ($v) => $v === null ? '' : (is_scalar($v) ? $v : (string) $v), $rowValues);
                $writer->addRow(Row::fromValuesWithStyle($cleanValues, $rowStyle));
            }

            $writer->close();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
