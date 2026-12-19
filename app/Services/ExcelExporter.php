<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menghasilkan berkas Excel (.xlsx) OOXML asli lengkap dengan styling eksekutif,
 * blok metadata sejajar, zebra striping, auto-filter, freeze panes, rumus dinamis,
 * validasi dropdown, dan sheet panduan opsional.
 */
class ExcelExporter
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function downloadReport(string $filename, array $config): StreamedResponse
    {
        $binary = $this->buildReportBinary($config);
        $safeFilename = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', basename($filename));
        $safeFilename = trim($safeFilename, '.-');
        if ($safeFilename === '') {
            $safeFilename = 'laporan.xlsx';
        } elseif (! str_ends_with(strtolower($safeFilename), '.xlsx')) {
            $safeFilename .= '.xlsx';
        }

        return new StreamedResponse(static function () use ($binary): void {
            echo $binary;
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function buildReportBinary(array $config): string
    {
        $sheets = [
            [
                'name' => $this->sanitizeSheetName((string) ($config['sheetName'] ?? 'Laporan')),
                'xml' => $this->buildMainSheetXml($config),
            ],
        ];

        if (! empty($config['guideSheet']) && is_array($config['guideSheet'])) {
            $sheets[] = [
                'name' => $this->sanitizeSheetName((string) ($config['guideSheet']['sheetName'] ?? 'Panduan')),
                'xml' => $this->buildGuideSheetXml($config['guideSheet']),
            ];
        }

        $zip = new SimpleZipWriter;
        $zip->addFile('[Content_Types].xml', $this->buildContentTypesXml(count($sheets)));
        $zip->addFile('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFile('xl/workbook.xml', $this->buildWorkbookXml($sheets));
        $zip->addFile('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml(count($sheets)));
        $zip->addFile('xl/styles.xml', $this->buildStylesXml());

        foreach ($sheets as $index => $sheet) {
            $sheetNumber = $index + 1;
            $zip->addFile("xl/worksheets/sheet{$sheetNumber}.xml", $sheet['xml']);
        }

        return $zip->toBinary();
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function buildMainSheetXml(array $config): string
    {
        /** @var list<array{header: string, width: float, align?: 'left'|'center'}> $columns */
        $columns = $config['columns'];
        $totalCols = count($columns);
        $lastCol = $this->colLetter($totalCols);

        $title = (string) ($config['title'] ?? 'LAPORAN');
        $subtitle = (string) ($config['subtitle'] ?? '');
        $sectionTitle = (string) ($config['sectionTitle'] ?? 'DAFTAR DATA');
        $metaLeft = $config['metaLeft'] ?? [];
        $metaRight = $config['metaRight'] ?? [];
        $rows = $config['rows'] ?? [];
        $minEmptyRows = (int) ($config['minEmptyRows'] ?? 0);
        $autoNumberFirstCol = (bool) ($config['autoNumberFirstCol'] ?? true);
        $autoNumberCheckCol = (string) ($config['autoNumberCheckCol'] ?? 'B');
        $totalRow = $config['totalRow'] ?? null;
        $validations = $config['validations'] ?? [];

        $leftValEnd = max(4, $totalCols - 3);
        $rightLabelCol = $leftValEnd + 1;
        $rightValStart = $rightLabelCol + 1;

        $merges = [];
        $rowsXml = [];

        // Row 1: Title Banner
        $merges[] = "A1:{$lastCol}1";
        $rowsXml[] = $this->renderMergedRow(1, 32.0, 1, $totalCols, $title, 1);

        // Row 2: Subtitle Banner
        $merges[] = "A2:{$lastCol}2";
        $rowsXml[] = $this->renderMergedRow(2, 20.0, 1, $totalCols, $subtitle, 2);

        // Row 3: Spacer
        $rowsXml[] = '<row r="3" ht="10" customHeight="1"/>';

        // Rows 4-6: Metadata Cards (Left + Right side-by-side)
        for ($i = 0; $i < 3; $i++) {
            $rowNum = 4 + $i;
            $cells = [];

            $left = $metaLeft[$i] ?? null;
            if ($left !== null) {
                $merges[] = "A{$rowNum}:B{$rowNum}";
                $merges[] = "C{$rowNum}:".$this->colLetter($leftValEnd).$rowNum;
                $cells[] = $this->cellXml(1, $rowNum, (string) $left['label'], 3);
                $cells[] = $this->cellXml(2, $rowNum, null, 3);
                $cells[] = $this->cellXml(3, $rowNum, $left['value'], 4);
                for ($c = 4; $c <= $leftValEnd; $c++) {
                    $cells[] = $this->cellXml($c, $rowNum, null, 4);
                }
            }

            $right = $metaRight[$i] ?? null;
            if ($right !== null && $rightLabelCol <= $totalCols) {
                $valStyle = ! empty($right['highlight']) ? 5 : 4;
                $cells[] = $this->cellXml($rightLabelCol, $rowNum, (string) $right['label'], 3);

                if ($rightValStart <= $totalCols) {
                    if ($rightValStart < $totalCols) {
                        $merges[] = $this->colLetter($rightValStart)."{$rowNum}:{$lastCol}{$rowNum}";
                    }
                    $cells[] = $this->cellXml($rightValStart, $rowNum, $right['value'], $valStyle);
                    for ($c = $rightValStart + 1; $c <= $totalCols; $c++) {
                        $cells[] = $this->cellXml($c, $rowNum, null, $valStyle);
                    }
                }
            }

            $rowsXml[] = '<row r="'.$rowNum.'" ht="20" customHeight="1">'.implode('', $cells).'</row>';
        }

        // Row 7: Spacer
        $rowsXml[] = '<row r="7" ht="10" customHeight="1"/>';

        // Row 8: Section Heading
        $merges[] = "A8:{$lastCol}8";
        $rowsXml[] = $this->renderMergedRow(8, 24.0, 1, $totalCols, $sectionTitle, 6);

        // Row 9: Table Header
        $headerCells = [];
        foreach ($columns as $idx => $col) {
            $headerCells[] = $this->cellXml($idx + 1, 9, $col['header'], 7);
        }
        $rowsXml[] = '<row r="9" ht="26" customHeight="1">'.implode('', $headerCells).'</row>';

        // Rows 10+: Data Rows (or template blank rows if empty)
        $actualRowCount = count($rows);
        $renderRowCount = $actualRowCount > 0 ? $actualRowCount : max(1, $minEmptyRows);
        $lastDataRow = 9 + $renderRowCount;

        for ($rIdx = 0; $rIdx < $renderRowCount; $rIdx++) {
            $rowNum = 10 + $rIdx;
            $isOdd = ($rIdx % 2) === 1;
            $rowData = $rows[$rIdx] ?? null;
            $cells = [];

            for ($cIdx = 0; $cIdx < $totalCols; $cIdx++) {
                $colNum = $cIdx + 1;
                $align = $columns[$cIdx]['align'] ?? ($cIdx === 0 ? 'center' : 'left');
                $style = $align === 'center' ? ($isOdd ? 11 : 10) : ($isOdd ? 9 : 8);

                if ($cIdx === 0 && $autoNumberFirstCol) {
                    $value = [
                        'formula' => "IF({$autoNumberCheckCol}{$rowNum}=\"\",\"\",ROW()-9)",
                        'value' => $rowData !== null ? ($rIdx + 1) : '',
                    ];
                } else {
                    $value = $rowData[$cIdx] ?? '';
                }

                $cells[] = $this->cellXml($colNum, $rowNum, $value, $style);
            }

            $rowsXml[] = '<row r="'.$rowNum.'" ht="21" customHeight="1">'.implode('', $cells).'</row>';
        }

        // Optional Total Row
        if ($totalRow !== null && is_array($totalRow)) {
            $totalRowNum = $lastDataRow + 1;
            $mergeEnd = max(1, min($totalCols, (int) ($totalRow['labelMergeEndCol'] ?? $totalCols)));
            $summaryValues = $totalRow['values'] ?? [];
            $cells = [];

            if ($mergeEnd > 1) {
                $merges[] = "A{$totalRowNum}:".$this->colLetter($mergeEnd).$totalRowNum;
            }

            for ($colNum = 1; $colNum <= $totalCols; $colNum++) {
                if ($colNum === 1) {
                    $cells[] = $this->cellXml(1, $totalRowNum, (string) $totalRow['label'], 12);
                } elseif ($colNum <= $mergeEnd) {
                    $cells[] = $this->cellXml($colNum, $totalRowNum, null, 12);
                } else {
                    $val = $summaryValues[$colNum] ?? '';
                    $cells[] = $this->cellXml($colNum, $totalRowNum, $val, 13);
                }
            }

            $rowsXml[] = '<row r="'.$totalRowNum.'" ht="24" customHeight="1">'.implode('', $cells).'</row>';
        }

        // Columns width definitions
        $colsXml = '<cols>';
        foreach ($columns as $idx => $col) {
            $colNum = $idx + 1;
            $width = number_format((float) $col['width'], 2, '.', '');
            $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $autoFilterXml = '<autoFilter ref="A9:'.$lastCol.$lastDataRow.'"/>';

        $mergeXml = '';
        if ($merges !== []) {
            $mergeItems = array_map(static fn (string $ref): string => '<mergeCell ref="'.$ref.'"/>', $merges);
            $mergeXml = '<mergeCells count="'.count($merges).'">'.implode('', $mergeItems).'</mergeCells>';
        }

        $validationsXml = $this->buildDataValidationsXml($validations, 10, $lastDataRow);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="9" topLeftCell="A10" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .$colsXml
            .'<sheetData>'.implode('', $rowsXml).'</sheetData>'
            .$autoFilterXml
            .$mergeXml
            .$validationsXml
            .'<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.25" footer="0.25"/>'
            .'<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }

    /**
     * @param  array{sheetName?: string, title?: string, headers?: list<string>, widths?: list<float>, rows?: list<list<string>>}  $guide
     */
    private function buildGuideSheetXml(array $guide): string
    {
        $title = (string) ($guide['title'] ?? 'PANDUAN PENGGUNAAN');
        $headers = $guide['headers'] ?? ['Kolom / Bagian', 'Keterangan', 'Contoh Pengisian'];
        $widths = $guide['widths'] ?? [28.0, 56.0, 44.0];
        $rows = $guide['rows'] ?? [];
        $totalCols = count($headers);
        $lastCol = $this->colLetter($totalCols);

        $merges = ["A1:{$lastCol}1"];
        $rowsXml = [
            $this->renderMergedRow(1, 28.0, 1, $totalCols, $title, 1),
            '<row r="2" ht="10" customHeight="1"/>',
        ];

        $headerCells = [];
        foreach ($headers as $idx => $header) {
            $headerCells[] = $this->cellXml($idx + 1, 3, $header, 7);
        }
        $rowsXml[] = '<row r="3" ht="24" customHeight="1">'.implode('', $headerCells).'</row>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = 4 + $rIdx;
            $style = ($rIdx % 2) === 1 ? 9 : 8;
            $cells = [];
            for ($cIdx = 0; $cIdx < $totalCols; $cIdx++) {
                $cells[] = $this->cellXml($cIdx + 1, $rowNum, (string) ($row[$cIdx] ?? ''), $style);
            }
            $rowsXml[] = '<row r="'.$rowNum.'" ht="28" customHeight="1">'.implode('', $cells).'</row>';
        }

        $colsXml = '<cols>';
        for ($i = 0; $i < $totalCols; $i++) {
            $colNum = $i + 1;
            $width = number_format((float) ($widths[$i] ?? 30.0), 2, '.', '');
            $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $mergeXml = '<mergeCells count="'.count($merges).'">'
            .implode('', array_map(static fn (string $ref): string => '<mergeCell ref="'.$ref.'"/>', $merges))
            .'</mergeCells>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="20"/>'
            .$colsXml
            .'<sheetData>'.implode('', $rowsXml).'</sheetData>'
            .$mergeXml
            .'<pageMargins left="0.5" right="0.5" top="0.5" bottom="0.5" header="0.25" footer="0.25"/>'
            .'<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';
    }

    /**
     * @param  list<array{col: string, options: list<string>}>  $validations
     */
    private function buildDataValidationsXml(array $validations, int $startRow, int $endRow): string
    {
        if ($validations === [] || $endRow < $startRow) {
            return '';
        }

        $items = [];
        foreach ($validations as $rule) {
            $col = strtoupper((string) ($rule['col'] ?? ''));
            $options = array_values(array_filter(array_map(
                fn (mixed $opt): string => str_replace([',', '"'], ['', ''], $this->cleanText((string) $opt)),
                $rule['options'] ?? [],
            ), static fn (string $opt): bool => $opt !== ''));

            if ($col === '' || $options === []) {
                continue;
            }

            // Excel inline list formula1 maksimal 255 karakter
            $joined = '';
            foreach ($options as $option) {
                $candidate = $joined === '' ? $option : $joined.','.$option;
                if (strlen($candidate) > 245) {
                    break;
                }
                $joined = $candidate;
            }

            if ($joined === '') {
                continue;
            }

            $sqref = "{$col}{$startRow}:{$col}{$endRow}";
            $formula = '"'.$this->xmlEscape($joined).'"';
            $items[] = '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" sqref="'.$sqref.'">'
                .'<formula1>'.$formula.'</formula1>'
                .'</dataValidation>';
        }

        if ($items === []) {
            return '';
        }

        return '<dataValidations count="'.count($items).'">'.implode('', $items).'</dataValidations>';
    }

    private function renderMergedRow(int $rowNum, float $height, int $startCol, int $endCol, string $text, int $styleIndex): string
    {
        $cells = [];
        for ($c = $startCol; $c <= $endCol; $c++) {
            $cells[] = $this->cellXml($c, $rowNum, $c === $startCol ? $text : null, $styleIndex);
        }

        return '<row r="'.$rowNum.'" ht="'.number_format($height, 1, '.', '').'" customHeight="1">'.implode('', $cells).'</row>';
    }

    /**
     * @param  string|int|float|null|array{formula: string, value: string|int|float|null}  $value
     */
    private function cellXml(int $colNum, int $rowNum, mixed $value, int $styleIndex): string
    {
        $ref = $this->colLetter($colNum).$rowNum;

        if ($value === null || $value === '') {
            return '<c r="'.$ref.'" s="'.$styleIndex.'"/>';
        }

        if (is_array($value) && isset($value['formula'])) {
            $formula = $this->xmlEscape($this->cleanText((string) $value['formula']));
            $cached = $value['value'] ?? '';

            if (is_int($cached) || is_float($cached)) {
                return '<c r="'.$ref.'" s="'.$styleIndex.'"><f>'.$formula.'</f><v>'.$cached.'</v></c>';
            }

            $cachedText = $this->xmlEscape($this->cleanText((string) $cached));

            return '<c r="'.$ref.'" s="'.$styleIndex.'" t="str"><f>'.$formula.'</f><v>'.$cachedText.'</v></c>';
        }

        if (is_int($value) || is_float($value)) {
            return '<c r="'.$ref.'" s="'.$styleIndex.'" t="n"><v>'.$value.'</v></c>';
        }

        $text = $this->xmlEscape($this->cleanText((string) $value));

        return '<c r="'.$ref.'" s="'.$styleIndex.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function sanitizeSheetName(string $name): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $this->cleanText($name));
        $clean = trim($clean) !== '' ? trim($clean) : 'Laporan';

        return mb_substr($clean, 0, 31);
    }

    private function cleanText(string $text): string
    {
        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
    }

    private function xmlEscape(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = [
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
        ];

        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides[] = '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .implode('', $overrides)
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  list<array{name: string, xml: string}>  $sheets
     */
    private function buildWorkbookXml(array $sheets): string
    {
        $sheetTags = [];
        foreach ($sheets as $idx => $sheet) {
            $sheetId = $idx + 1;
            $sheetTags[] = '<sheet name="'.$this->xmlEscape($sheet['name']).'" sheetId="'.$sheetId.'" r:id="rId'.$sheetId.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.implode('', $sheetTags).'</sheets>'
            .'</workbook>';
    }

    private function buildWorkbookRelsXml(int $sheetCount): string
    {
        $rels = [];
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels[] = '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $styleRelId = $sheetCount + 1;
        $rels[] = '<Relationship Id="rId'.$styleRelId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .implode('', $rels)
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="8">'
                .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="15"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                .'<font><i/><sz val="10"/><color rgb="FFBAE6FD"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="10"/><color rgb="FF334155"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="11"/><color rgb="FF0060BF"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="10"/><color rgb="FF0060BF"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="10"/><color rgb="FF0B1F3A"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="12">'
                .'<fill><patternFill patternType="none"/></fill>'
                .'<fill><patternFill patternType="gray125"/></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FF0B1F3A"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FF132E52"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFE0F0FF"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FF0082FF"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="5">'
                .'<border><left/><right/><top/><bottom/><diagonal/></border>'
                .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
                .'<border><left/><right/><top/><bottom style="medium"><color rgb="FF0082FF"/></bottom><diagonal/></border>'
                .'<border><left style="thin"><color rgb="FF006AD1"/></left><right style="thin"><color rgb="FF006AD1"/></right><top style="thin"><color rgb="FF006AD1"/></top><bottom style="thin"><color rgb="FF006AD1"/></bottom><diagonal/></border>'
                .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="medium"><color rgb="FF0B1F3A"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="14">'
                // 0: Default
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                // 1: Title Banner
                .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
                // 2: Subtitle Banner
                .'<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
                // 3: Metadata Label
                .'<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
                // 4: Metadata Value
                .'<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
                // 5: Metadata Value Highlight
                .'<xf numFmtId="0" fontId="5" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
                // 6: Section Heading
                .'<xf numFmtId="0" fontId="4" fillId="7" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
                // 7: Table Header
                .'<xf numFmtId="0" fontId="6" fillId="8" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
                // 8: Data Text (Even - White)
                .'<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
                // 9: Data Text (Odd - Zebra)
                .'<xf numFmtId="0" fontId="0" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
                // 10: Data Center/Number (Even - White)
                .'<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
                // 11: Data Center/Number (Odd - Zebra)
                .'<xf numFmtId="0" fontId="0" fillId="9" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
                // 12: Total Row Label
                .'<xf numFmtId="0" fontId="7" fillId="10" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
                // 13: Total Row Value
                .'<xf numFmtId="0" fontId="5" fillId="11" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
