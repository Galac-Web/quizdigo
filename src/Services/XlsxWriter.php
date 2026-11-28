<?php
declare(strict_types=1);

namespace Evasystem\Services;

use RuntimeException;
use ZipArchive;

/**
 * Generator minim de fișiere Excel (.xlsx) – fără biblioteci externe (doar ZipArchive).
 *
 *  - mai multe foi (sheet), antet îngroșat, coloane cu lățime automată
 *  - numere ca numere (se pot sorta / aduna în Excel), text ca text
 *  - opțional o diagramă cu bare (ex. „câți au jucat” pe zile) pe o foaie
 *
 * Exemplu:
 *   $x = new XlsxWriter();
 *   $x->addSheet('Clasament', ['Loc', 'Nickname', 'Scor'], $rows);
 *   $x->addBarChart('Clasament', 'Scor pe jucător', 1, 2, count($rows)); // coloana B = etichete, C = valori
 *   $x->download('raport.xlsx');
 */
final class XlsxWriter
{
    /** @var array<int, array{name:string, header:array, rows:array, chart:?array}> */
    private array $sheets = [];

    public function addSheet(string $name, array $header, array $rows): void
    {
        $name = mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/u', ' ', $name) ?? 'Foaie', 0, 31);
        $this->sheets[] = ['name' => $name, 'header' => array_values($header), 'rows' => array_values($rows), 'chart' => null];
    }

    /**
     * Diagramă cu bare pe foaia dată.
     * $labelCol / $valueCol sunt indici de coloană 0-based; datele încep pe rândul 2.
     */
    public function addBarChart(string $sheetName, string $title, int $labelCol, int $valueCol, int $rowCount): void
    {
        foreach ($this->sheets as &$sheet) {
            if ($sheet['name'] === $sheetName && $rowCount > 0) {
                $sheet['chart'] = ['title' => $title, 'labelCol' => $labelCol, 'valueCol' => $valueCol, 'rows' => $rowCount];
            }
        }
        unset($sheet);
    }

    public function download(string $fileName): void
    {
        $path = $this->save();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $fileName) . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
        @unlink($path);
    }

    public function save(?string $path = null): string
    {
        if (!$this->sheets) {
            $this->addSheet('Raport', ['Informație'], [['Nu există date.']]);
        }
        $path = $path ?? tempnam(sys_get_temp_dir(), 'qdxlsx');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Nu s-a putut crea fișierul Excel.');
        }

        $sheetCount = count($this->sheets);
        $charts = [];
        foreach ($this->sheets as $index => $sheet) {
            if ($sheet['chart']) {
                $charts[$index] = count($charts) + 1;
            }
        }

        // [Content_Types].xml
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        foreach ($charts as $chartNo) {
            $overrides .= '<Override PartName="/xl/drawings/drawing' . $chartNo . '.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
            $overrides .= '<Override PartName="/xl/charts/chart' . $chartNo . '.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>';
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $sheetsXml = '';
        $workbookRels = '';
        foreach ($this->sheets as $index => $sheet) {
            $n = $index + 1;
            $sheetsXml .= '<sheet name="' . $this->esc($sheet['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $workbookRels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
        }
        $workbookRels .= '<Relationship Id="rId' . ($sheetCount + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $workbookRels . '</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF2E85C7"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '</styleSheet>');

        foreach ($this->sheets as $index => $sheet) {
            $n = $index + 1;
            $zip->addFromString('xl/worksheets/sheet' . $n . '.xml', $this->sheetXml($sheet, isset($charts[$index])));
            if (isset($charts[$index])) {
                $chartNo = $charts[$index];
                $zip->addFromString('xl/worksheets/_rels/sheet' . $n . '.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing' . $chartNo . '.xml"/>'
                    . '</Relationships>');
                $zip->addFromString('xl/drawings/drawing' . $chartNo . '.xml', $this->drawingXml(count($sheet['header'])));
                $zip->addFromString('xl/drawings/_rels/drawing' . $chartNo . '.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="../charts/chart' . $chartNo . '.xml"/>'
                    . '</Relationships>');
                $zip->addFromString('xl/charts/chart' . $chartNo . '.xml', $this->chartXml($sheet));
            }
        }

        $zip->close();
        return $path;
    }

    private function sheetXml(array $sheet, bool $hasChart): string
    {
        $allRows = array_merge([$sheet['header']], $sheet['rows']);
        $widths = [];
        $rowsXml = '';
        foreach ($allRows as $r => $row) {
            $rowNo = $r + 1;
            $cells = '';
            foreach (array_values((array)$row) as $c => $value) {
                $ref = $this->col($c) . $rowNo;
                $len = mb_strlen((string)$value);
                $widths[$c] = max($widths[$c] ?? 8, min(60, $len + 2));
                $style = $r === 0 ? ' s="1"' : '';
                if ($r > 0 && (is_int($value) || is_float($value) || (is_string($value) && preg_match('/^-?\d+(\.\d+)?$/', $value) && strlen($value) < 15 && $value[0] !== '0' || $value === '0'))) {
                    $cells .= '<c r="' . $ref . '"' . $style . '><v>' . $value . '</v></c>';
                } else {
                    $cells .= '<c r="' . $ref . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' . $this->esc((string)$value) . '</t></is></c>';
                }
            }
            $rowsXml .= '<row r="' . $rowNo . '">' . $cells . '</row>';
        }
        $cols = '';
        foreach ($widths as $c => $w) {
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . ($cols ? '<cols>' . $cols . '</cols>' : '')
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . ($hasChart ? '<drawing r:id="rId1"/>' : '')
            . '</worksheet>';
    }

    private function drawingXml(int $columnCount): string
    {
        $fromCol = $columnCount + 1;
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
            . '<xdr:twoCellAnchor><xdr:from><xdr:col>' . $fromCol . '</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>1</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from>'
            . '<xdr:to><xdr:col>' . ($fromCol + 9) . '</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>22</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to>'
            . '<xdr:graphicFrame macro=""><xdr:nvGraphicFramePr><xdr:cNvPr id="2" name="Diagrama"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr>'
            . '<xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm>'
            . '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart">'
            . '<c:chart xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:id="rId1"/>'
            . '</a:graphicData></a:graphic></xdr:graphicFrame><xdr:clientData/></xdr:twoCellAnchor></xdr:wsDr>';
    }

    private function chartXml(array $sheet): string
    {
        $chart = $sheet['chart'];
        $sheetRef = "'" . str_replace("'", "''", $sheet['name']) . "'";
        $last = $chart['rows'] + 1;
        $labelCol = $this->col($chart['labelCol']);
        $valueCol = $this->col($chart['valueCol']);
        $catRef = $sheetRef . '!$' . $labelCol . '$2:$' . $labelCol . '$' . $last;
        $valRef = $sheetRef . '!$' . $valueCol . '$2:$' . $valueCol . '$' . $last;
        $seriesName = $this->esc((string)($sheet['header'][$chart['valueCol']] ?? 'Valoare'));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<c:chartSpace xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<c:chart><c:title><c:tx><c:rich><a:bodyPr/><a:p><a:r><a:t>' . $this->esc($chart['title']) . '</a:t></a:r></a:p></c:rich></c:tx><c:overlay val="0"/></c:title>'
            . '<c:autoTitleDeleted val="0"/><c:plotArea><c:barChart><c:barDir val="col"/><c:grouping val="clustered"/><c:varyColors val="0"/>'
            . '<c:ser><c:idx val="0"/><c:order val="0"/><c:tx><c:v>' . $seriesName . '</c:v></c:tx>'
            . '<c:spPr><a:solidFill><a:srgbClr val="2E85C7"/></a:solidFill></c:spPr>'
            . '<c:cat><c:strRef><c:f>' . $this->esc($catRef) . '</c:f></c:strRef></c:cat>'
            . '<c:val><c:numRef><c:f>' . $this->esc($valRef) . '</c:f></c:numRef></c:val></c:ser>'
            . '<c:gapWidth val="80"/><c:axId val="1001"/><c:axId val="1002"/></c:barChart>'
            . '<c:catAx><c:axId val="1001"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="b"/><c:crossAx val="1002"/></c:catAx>'
            . '<c:valAx><c:axId val="1002"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="l"/><c:majorGridlines/><c:crossAx val="1001"/></c:valAx>'
            . '</c:plotArea><c:plotVisOnly val="1"/></c:chart></c:chartSpace>';
    }

    private function col(int $index): string
    {
        $name = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $name = chr(65 + $mod) . $name;
            $index = intdiv($index - $mod - 1, 26);
        }
        return $name;
    }

    private function esc(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
