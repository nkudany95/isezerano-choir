<?php
declare(strict_types=1);

function export_filename(array $r, string $ext): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $r['title'] . ' ' . $r['subtitle']) ?: 'raporo';
    $s = trim(preg_replace('/[^A-Za-z0-9]+/', '_', $s), '_');
    return 'Isezerano_' . substr($s, 0, 80) . '.' . $ext;
}

/* ---------------- Excel (.xlsx) without external libraries ---------------- */

function xlsx_col(int $i): string
{
    $s = '';
    for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s;
    return $s;
}

function xlsx_cell(int $c, int $r, $v, int $style = 0): string
{
    $ref = xlsx_col($c) . $r;
    $s = $style ? ' s="' . $style . '"' : '';
    if (is_int($v) || is_float($v)) return "<c r=\"$ref\"$s><v>$v</v></c>";
    $v = htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    return "<c r=\"$ref\" t=\"inlineStr\"$s><is><t xml:space=\"preserve\">$v</t></is></c>";
}

function output_xlsx(array $r): void
{
    if (!class_exists('ZipArchive')) { output_csv($r); return; }
    $cols = count($r['headers']);
    $xml = [];
    $rowN = 1;
    $xml[] = '<row r="1">' . xlsx_cell(0, 1, 'Korali Isezerano, ADEPR Paroisse ya Nyarugenge', 1) . '</row>';
    $xml[] = '<row r="2">' . xlsx_cell(0, 2, $r['title'], 1) . '</row>';
    $xml[] = '<row r="3">' . xlsx_cell(0, 3, $r['subtitle']) . '</row>';
    $rowN = 5;
    $cells = '';
    foreach ($r['headers'] as $i => $h) $cells .= xlsx_cell($i, $rowN, $h, 2);
    $xml[] = "<row r=\"$rowN\">$cells</row>";
    foreach ($r['rows'] as $row) {
        $rowN++;
        $cells = '';
        foreach (array_values($row) as $i => $v) $cells .= xlsx_cell($i, $rowN, $v, in_array($i, $r['money'], true) ? 3 : 0);
        $xml[] = "<row r=\"$rowN\">$cells</row>";
    }
    if ($r['totals']) {
        $rowN++;
        $cells = '';
        foreach (array_values($r['totals']) as $i => $v) $cells .= xlsx_cell($i, $rowN, $v, in_array($i, $r['money'], true) ? 5 : 4);
        $xml[] = "<row r=\"$rowN\">$cells</row>";
    }
    $rowN += 2;
    $xml[] = "<row r=\"$rowN\">" . xlsx_cell(0, $rowN, 'Byakuwemo na ' . (current_user()['full_name'] ?? '') . ', ' . date('d/m/Y H:i')) . '</row>';

    // column widths from content
    $widths = [];
    foreach (array_merge([$r['headers']], $r['rows']) as $row) {
        foreach (array_values($row) as $i => $v) $widths[$i] = max($widths[$i] ?? 6, min(45, mb_strlen((string)$v) + 3));
    }
    $colsXml = '';
    foreach ($widths as $i => $w) $colsXml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="5" topLeftCell="A6" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
        . "<cols>$colsXml</cols><sheetData>" . implode('', $xml) . '</sheetData>'
        . '<autoFilter ref="A5:' . xlsx_col($cols - 1) . (5 + count($r['rows'])) . '"/></worksheet>';

    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
        . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="12"/><color rgb="FF16224F"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF2747C7"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE9EDFD"/></patternFill></fill></fills>'
        . '<borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
        . '<cellXfs count="6"><xf/><xf fontId="1" applyFont="1"/><xf fontId="2" fillId="2" applyFont="1" applyFill="1"/>'
        . '<xf numFmtId="164" applyNumberFormat="1"/><xf fontId="1" fillId="3" applyFont="1" applyFill="1"/><xf numFmtId="164" fontId="1" fillId="3" applyNumberFormat="1" applyFont="1" applyFill="1"/></cellXfs>'
        . '</styleSheet>';

    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $z = new ZipArchive();
    $z->open($tmp, ZipArchive::OVERWRITE);
    $z->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Raporo" sheetId="1" r:id="rId1"/></sheets><definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">Raporo!$A$5:$' . xlsx_col($cols - 1) . '$' . (5 + count($r['rows'])) . '</definedName></definedNames></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $z->addFromString('xl/styles.xml', $styles);
    $z->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . export_filename($r, 'xlsx') . '"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    unlink($tmp);
}

function output_csv(array $r): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . export_filename($r, 'csv') . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, [$r['title'] . ' — ' . $r['subtitle']]);
    fputcsv($out, $r['headers']);
    foreach ($r['rows'] as $row) fputcsv($out, $row);
    if ($r['totals']) fputcsv($out, $r['totals']);
    fclose($out);
}

/* ---------------- PDF (FPDF) ---------------- */

require_once __DIR__ . '/fpdf/fpdf.php';

function pdf_txt($s): string
{
    $s = str_replace(['’', '‘', '“', '”', '–', '—'], ["'", "'", '"', '"', '-', '-'], (string)$s);
    $out = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
    return $out === false ? '' : $out;
}

class IsezeranoPDF extends FPDF
{
    public string $rTitle = '';
    public string $rSub = '';

    function Header(): void
    {
        $logo = APP_ROOT . '/assets/img/isezerano-mark-512.png';
        if (file_exists($logo)) $this->Image($logo, 10, 8, 16);
        foreach (['png', 'jpg'] as $ext) {
            $a = APP_ROOT . "/assets/img/adepr-logo.$ext";
            if (file_exists($a)) { $this->Image($a, $this->GetPageWidth() - 26, 8, 16); break; }
        }
        $this->SetXY(30, 9);
        $this->SetFont('Helvetica', 'B', 14);
        $this->SetTextColor(22, 34, 79);
        $this->Cell(0, 6, pdf_txt('KORALI ISEZERANO'), 0, 2);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(90, 99, 133);
        $this->Cell(0, 5, pdf_txt('ADEPR Paroisse ya Nyarugenge'), 0, 1);
        $this->Ln(6);
        $this->SetFont('Helvetica', 'B', 12);
        $this->SetTextColor(39, 71, 199);
        $this->Cell(0, 6, pdf_txt($this->rTitle), 0, 1);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(90, 99, 133);
        $this->Cell(0, 5, pdf_txt($this->rSub), 0, 1);
        $this->Ln(2);
    }

    function Footer(): void
    {
        $this->SetY(-12);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(120, 128, 150);
        $this->Cell(0, 5, pdf_txt('Byakuwemo na ' . (current_user()['full_name'] ?? '') . ', ' . date('d/m/Y H:i')), 0, 0, 'L');
        $this->Cell(0, 5, pdf_txt('Urupapuro ' . $this->PageNo() . '/{nb}'), 0, 0, 'R');
    }
}

function output_pdf(array $r): void
{
    $pdf = new IsezeranoPDF($r['landscape'] || count($r['headers']) > 7 ? 'L' : 'P', 'mm', 'A4');
    $pdf->rTitle = $r['title'];
    $pdf->rSub = $r['subtitle'];
    $pdf->AliasNbPages();
    $pdf->SetAutoPageBreak(true, 15);
    $pdf->SetMargins(10, 10, 10);
    $pdf->AddPage();

    $usable = $pdf->GetPageWidth() - 20;
    $pdf->SetFont('Helvetica', '', 8.5);
    $fmt = function ($v, $i) use ($r) { return in_array($i, $r['money'], true) && is_numeric($v) ? number_format((float)$v) : (string)$v; };
    $w = [];
    foreach ($r['headers'] as $i => $h) $w[$i] = $pdf->GetStringWidth(pdf_txt($h)) + 4;
    foreach (array_merge($r['rows'], $r['totals'] ? [$r['totals']] : []) as $row) {
        foreach (array_values($row) as $i => $v) $w[$i] = max($w[$i], min(70, $pdf->GetStringWidth(pdf_txt($fmt($v, $i))) + 4));
    }
    $scale = $usable / array_sum($w);
    foreach ($w as $i => $x) $w[$i] = $x * $scale;

    $head = function () use ($pdf, $r, $w) {
        $pdf->SetFont('Helvetica', 'B', 8.5);
        $pdf->SetFillColor(39, 71, 199);
        $pdf->SetTextColor(255, 255, 255);
        foreach ($r['headers'] as $i => $h) $pdf->Cell($w[$i], 7, pdf_txt($h), 0, 0, 'L', true);
        $pdf->Ln();
        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetTextColor(22, 34, 79);
    };
    $head();
    $fill = false;
    foreach ($r['rows'] as $row) {
        if ($pdf->GetY() > $pdf->GetPageHeight() - 22) { $pdf->AddPage(); $head(); }
        $pdf->SetFillColor(245, 246, 250);
        foreach (array_values($row) as $i => $v) {
            $txt = pdf_txt($fmt($v, $i));
            while ($pdf->GetStringWidth($txt) > $w[$i] - 1.5 && strlen($txt) > 3) $txt = substr($txt, 0, -2);
            $pdf->Cell($w[$i], 6, $txt, 0, 0, is_int($v) || is_float($v) ? 'R' : 'L', $fill);
        }
        $pdf->Ln();
        $fill = !$fill;
    }
    if ($r['totals']) {
        $pdf->SetFont('Helvetica', 'B', 8.5);
        $pdf->SetFillColor(233, 237, 253);
        foreach (array_values($r['totals']) as $i => $v) $pdf->Cell($w[$i], 7, pdf_txt($fmt($v, $i)), 0, 0, is_int($v) ? 'R' : 'L', true);
        $pdf->Ln();
    }
    if (!$r['rows']) { $pdf->Ln(4); $pdf->Cell(0, 6, pdf_txt('Nta makuru abonetse muri iki gihe.'), 0, 1); }
    $pdf->Output('D', export_filename($r, 'pdf'));
}
