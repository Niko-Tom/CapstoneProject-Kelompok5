<?php

namespace App\Support;

use Illuminate\Http\Response;

/**
 * Generator berkas Microsoft Excel (.xlsx / OOXML) murni PHP berbasis zlib bawaan.
 * Tidak bergantung pada ekstensi php_zip maupun library eksternal sehingga stabil
 * di lingkungan Laragon lokal, PHPUnit, maupun shared hosting.
 */
class SimpleXlsxExporter
{
    private string $sheetTitle = 'Laporan';
    private string $reportTitle = '';
    private string $reportSubtitle = '';

    /** @var array<int, array{label: string, type?: string, width?: int}> */
    private array $columns = [];

    /** @var array<int, array<int, mixed>> */
    private array $rows = [];

    /** @var array<int, mixed>|null */
    private ?array $totalRow = null;

    public function setSheetTitle(string $title): self
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $title) ?? 'Laporan';
        $clean = trim($clean);
        $this->sheetTitle = mb_substr($clean !== '' ? $clean : 'Laporan', 0, 31);

        return $this;
    }

    public function setHeading(string $title, string $subtitle = ''): self
    {
        $this->reportTitle = $title;
        $this->reportSubtitle = $subtitle;

        return $this;
    }

    /**
     * @param  array<int, array{label: string, type?: string, width?: int}>  $columns
     */
    public function setColumns(array $columns): self
    {
        $this->columns = array_values($columns);

        return $this;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function setRows(array $rows): self
    {
        $this->rows = array_values($rows);

        return $this;
    }

    /**
     * @param  array<int, mixed>|null  $totalRow
     */
    public function setTotalRow(?array $totalRow): self
    {
        $this->totalRow = $totalRow;

        return $this;
    }

    public function toBinary(): string
    {
        $entries = [
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/worksheets/sheet1.xml' => $this->buildWorksheetXml(),
        ];

        return $this->buildZipArchive($entries);
    }

    public function download(string $filename): Response
    {
        if (! str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        $binary = $this->toBinary();

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
        ]);
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        $sheetName = $this->escapeXml($this->sheetTitle);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="' . $sheetName . '" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /**
     * Style indices (cellXfs):
     * 0: Default text
     * 1: Title (13pt bold Navy)
     * 2: Subtitle (9.5pt slate)
     * 3: Table header (10pt bold white on Deep Midnight Navy #0F172A)
     * 4: Data text (bordered)
     * 5: Data integer (#,##0, right-aligned, bordered)
     * 6: Data currency ("Rp "#,##0, right-aligned, bordered)
     * 7: Data percent (0.0"%", right-aligned, bordered)
     * 8: Total row text (bold on #EEF2FF, bordered)
     * 9: Total row integer (bold #,##0 on #EEF2FF, bordered)
     * 10: Total row currency (bold "Rp "#,##0 on #EEF2FF, bordered)
     * 11: Total row percent (bold 0.0"%" on #EEF2FF, bordered)
     */
    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="3">'
            . '<numFmt numFmtId="164" formatCode="#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="&quot;Rp &quot;#,##0"/>'
            . '<numFmt numFmtId="166" formatCode="0.0&quot;%&quot;"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><sz val="9.5"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEEF2FF"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFE2E8F0"/></left>'
            . '<right style="thin"><color rgb="FFE2E8F0"/></right>'
            . '<top style="thin"><color rgb="FFE2E8F0"/></top>'
            . '<bottom style="thin"><color rgb="FFE2E8F0"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="4" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildWorksheetXml(): string
    {
        $colCount = max(1, count($this->columns));
        $lastColLetter = $this->colLetter($colCount);

        $colsXml = '<cols>';
        foreach ($this->columns as $idx => $col) {
            $colNum = $idx + 1;
            $width = $col['width'] ?? 18;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';
        $merges = [];
        $rowNum = 1;

        if ($this->reportTitle !== '') {
            $sheetData .= '<row r="' . $rowNum . '" ht="24" customHeight="1">'
                . $this->inlineStringCell('A' . $rowNum, $this->reportTitle, 1)
                . '</row>';
            if ($colCount > 1) {
                $merges[] = 'A' . $rowNum . ':' . $lastColLetter . $rowNum;
            }
            $rowNum++;
        }

        if ($this->reportSubtitle !== '') {
            $sheetData .= '<row r="' . $rowNum . '" ht="18" customHeight="1">'
                . $this->inlineStringCell('A' . $rowNum, $this->reportSubtitle, 2)
                . '</row>';
            if ($colCount > 1) {
                $merges[] = 'A' . $rowNum . ':' . $lastColLetter . $rowNum;
            }
            $rowNum++;
        }

        if ($rowNum > 1) {
            // Baris pemisah kosong
            $rowNum++;
        }

        $headerRowNum = $rowNum;
        $sheetData .= '<row r="' . $rowNum . '" ht="26" customHeight="1">';
        foreach ($this->columns as $idx => $col) {
            $ref = $this->colLetter($idx + 1) . $rowNum;
            $sheetData .= $this->inlineStringCell($ref, (string) ($col['label'] ?? ''), 3);
        }
        $sheetData .= '</row>';
        $rowNum++;

        foreach ($this->rows as $row) {
            $sheetData .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
            foreach ($this->columns as $idx => $col) {
                $ref = $this->colLetter($idx + 1) . $rowNum;
                $val = $row[$idx] ?? '';
                $type = $col['type'] ?? 'string';
                $sheetData .= $this->dataCell($ref, $val, $type, false);
            }
            $sheetData .= '</row>';
            $rowNum++;
        }

        if ($this->totalRow !== null) {
            $sheetData .= '<row r="' . $rowNum . '" ht="22" customHeight="1">';
            foreach ($this->columns as $idx => $col) {
                $ref = $this->colLetter($idx + 1) . $rowNum;
                $val = $this->totalRow[$idx] ?? '';
                $type = $col['type'] ?? 'string';
                $sheetData .= $this->dataCell($ref, $val, $type, true);
            }
            $sheetData .= '</row>';
        }

        $sheetData .= '</sheetData>';

        $mergeXml = '';
        if (! empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $ref) {
                $mergeXml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        $freezeRow = $headerRowNum + 1;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="' . $headerRowNum . '" topLeftCell="A' . $freezeRow . '" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . $sheetData
            . $mergeXml
            . '</worksheet>';
    }

    private function dataCell(string $ref, mixed $val, string $type, bool $isTotal): string
    {
        if (in_array($type, ['int', 'currency', 'percent'], true) && is_numeric($val)) {
            $style = match ($type) {
                'int' => $isTotal ? 9 : 5,
                'currency' => $isTotal ? 10 : 6,
                'percent' => $isTotal ? 11 : 7,
            };

            return '<c r="' . $ref . '" s="' . $style . '"><v>' . (float) $val . '</v></c>';
        }

        $style = $isTotal ? 8 : 4;

        return $this->inlineStringCell($ref, (string) $val, $style);
    }

    private function inlineStringCell(string $ref, string $text, int $style): string
    {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t>'
            . $this->escapeXml($text)
            . '</t></is></c>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function escapeXml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Kemas array nama-file => isi-XML menjadi berkas ZIP valid (tanpa php_zip).
     *
     * @param  array<string, string>  $files
     */
    private function buildZipArchive(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $uncompressedLen = strlen($content);
            $crc = crc32($content);
            $compressed = gzdeflate($content, 6);
            if ($compressed === false) {
                $compressed = $content;
                $method = 0;
            } else {
                $method = 8;
            }
            $compressedLen = strlen($compressed);
            $nameLen = strlen($name);

            // Local file header (PK\x03\x04)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0
            );

            $localData .= $localHeader . $name . $compressed;

            // Central directory header (PK\x01\x02)
            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                $method,
                0,
                0,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            );

            $centralDir .= $centralHeader . $name;
            $offset += strlen($localHeader) + $nameLen + $compressedLen;
            $count++;
        }

        // End of central directory (PK\x05\x06)
        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData . $centralDir . $eocd;
    }
}
