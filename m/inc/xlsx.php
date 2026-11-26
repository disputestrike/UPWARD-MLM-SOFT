<?php
declare(strict_types=1);

/*
 * A plain Excel workbook (.xlsx) with one sheet, built with ZipArchive and no library. Text cells are stored as text,
 * so bank account numbers keep their leading zeros (a CSV opened in Excel drops them) and nothing in a cell can run as
 * a formula. Numbers given as int/float are stored as numbers, so Excel can add them up.
 */

function xlsx_col(int $index): string
{
    $name = '';
    for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) $name = chr(65 + ($n - 1) % 26).$name;
    return $name;
}

function xlsx_cell(int $col, int $row, mixed $value, bool $bold = false): string
{
    $ref = xlsx_col($col).$row;
    $style = $bold ? ' s="1"' : '';
    if (is_int($value) || is_float($value)) return '<c r="'.$ref.'" s="'.($bold ? 3 : 2).'"><v>'.(is_float($value) ? rtrim(rtrim(sprintf('%.6F', $value), '0'), '.') : $value).'</v></c>';
    $text = (string)$value;
    if ($text === '') return '';
    /* strip characters XML 1.0 does not allow */
    $text = (string)preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $text);
    return '<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
}

/* $header: string[]; $rows: list of lists (int/float = number, anything else = text); $bold: indexes of rows to bold. */
function xlsx_build(array $header, array $rows, string $sheet = 'Sheet1', array $boldRows = []): string
{
    if (!class_exists('ZipArchive')) throw new RuntimeException('xlsx_unavailable');
    $widths = array_map(static fn($h): int => max(10, min(48, mb_strlen((string)$h) + 2)), $header);
    $xmlRows = '';
    $all = array_merge([$header], array_values($rows));
    foreach ($all as $r => $values) {
        $cells = '';
        foreach (array_values($values) as $c => $value) {
            $cells .= xlsx_cell($c, $r + 1, $value, $r === 0 || in_array($r - 1, $boldRows, true));
            if (isset($widths[$c])) $widths[$c] = max($widths[$c], min(48, mb_strlen((string)$value) + 2));
        }
        $xmlRows .= '<row r="'.($r + 1).'">'.$cells.'</row>';
    }
    $cols = '';
    foreach ($widths as $c => $w) $cols .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.$w.'" customWidth="1"/>';
    $sheetName = htmlspecialchars(substr((string)preg_replace('/[\\\\\/?*\[\]:]/', ' ', $sheet), 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    if ($tmp === false || $zip->open($tmp, ZipArchive::OVERWRITE) !== true) throw new RuntimeException('xlsx_write_failed');
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.$sheetName.'" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="4" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
    $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>'.$cols.'</cols><sheetData>'.$xmlRows.'</sheetData></worksheet>');
    $zip->close();
    $bytes = (string)file_get_contents($tmp);
    @unlink($tmp);
    return $bytes;
}
