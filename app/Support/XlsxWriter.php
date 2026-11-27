<?php

namespace App\Support;

use ZipArchive;

/**
 * Crea un archivo Excel (.xlsx) sencillo, sin librerías externas.
 * Varias hojas, encabezado en negrita, columnas de dinero con formato "S/ 1,234.50".
 *
 *   (new XlsxWriter)
 *       ->sheet('Pedidos', ['Fecha', 'Total'], [['01/11/2026', 85.5]], money: [1], widths: [14, 12])
 *       ->save($ruta);
 *
 * En una fila, ['__bold' => true, ...celdas] la pone en negrita (para totales).
 */
class XlsxWriter
{
    private const STYLE_HEADER = 1;

    private const STYLE_MONEY = 2;

    private const STYLE_BOLD = 3;

    private const STYLE_MONEY_BOLD = 4;

    private const STYLE_TITLE = 5;

    private const STYLE_PERCENT = 6;

    /** @var array<int, array{name: string, xml: string}> */
    private array $sheets = [];

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<array>  $rows
     * @param  array<int>  $money  índices (desde 0) de las columnas con soles
     * @param  array<int>  $widths  ancho de cada columna (en caracteres)
     * @param  array<int>  $percent  índices de columnas con porcentaje (el valor va de 0 a 100)
     * @param  string|null  $title  título en la primera fila (opcional)
     */
    public function sheet(string $name, array $headers, iterable $rows, array $money = [], array $widths = [], array $percent = [], ?string $title = null): static
    {
        $xmlRows = [];
        $r = 0;
        if ($title !== null) {
            $xmlRows[] = $this->row(++$r, [$title], fn () => self::STYLE_TITLE);
            $r++; // fila en blanco
        }
        $headerRow = $r + 1;
        if ($headers) {
            $xmlRows[] = $this->row(++$r, $headers, fn () => self::STYLE_HEADER);
        }
        foreach ($rows as $cells) {
            $bold = (bool) ($cells['__bold'] ?? false);
            unset($cells['__bold']);
            $cells = array_values($cells);
            $xmlRows[] = $this->row(++$r, $cells, function (int $c, $value) use ($money, $percent, $bold) {
                if (in_array($c, $money, true) && is_numeric($value)) {
                    return $bold ? self::STYLE_MONEY_BOLD : self::STYLE_MONEY;
                }
                if (in_array($c, $percent, true) && is_numeric($value)) {
                    return self::STYLE_PERCENT;
                }

                return $bold ? self::STYLE_BOLD : 0;
            }, $percent);
        }

        $cols = '';
        if ($widths) {
            $cols = '<cols>';
            foreach ($widths as $i => $w) {
                $n = $i + 1;
                $cols .= '<col min="'.$n.'" max="'.$n.'" width="'.(float) $w.'" customWidth="1"/>';
            }
            $cols .= '</cols>';
        }

        // Encabezado fijo al bajar
        $freeze = $headers
            ? '<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            : '';

        $this->sheets[] = [
            'name' => $this->sheetName($name),
            'xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .$freeze.$cols.'<sheetData>'.implode('', $xmlRows).'</sheetData></worksheet>',
        ];

        return $this;
    }

    public function save(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("No se pudo crear el archivo $path");
        }

        $n = count($this->sheets);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .implode('', array_map(fn ($i) => '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>', range(1, $n)))
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');

        $sheetsXml = '';
        $relsXml = '';
        foreach ($this->sheets as $i => $s) {
            $id = $i + 1;
            $sheetsXml .= '<sheet name="'.$this->esc($s['name']).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
            $relsXml .= '<Relationship Id="rId'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$id.'.xml"/>';
            $zip->addFromString("xl/worksheets/sheet$id.xml", $s['xml']);
        }
        $relsXml .= '<Relationship Id="rId'.($n + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetsXml.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$relsXml.'</Relationships>');
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->close();
    }

    /** Guarda en un archivo temporal y lo devuelve como descarga */
    public function download(string $filename)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $this->save($tmp);

        return response()->download($tmp, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function row(int $r, array $cells, callable $style, array $percent = []): string
    {
        $xml = '<row r="'.$r.'">';
        foreach (array_values($cells) as $c => $value) {
            $ref = $this->col($c).$r;
            $s = $style($c, $value);
            $sAttr = $s ? ' s="'.$s.'"' : '';
            if ($value === null || $value === '') {
                $xml .= $s ? '<c r="'.$ref.'"'.$sAttr.'/>' : '';
            } elseif ((is_int($value) || is_float($value)) && is_finite((float) $value)) {
                $num = in_array($c, $percent, true) ? $value / 100 : $value;
                $xml .= '<c r="'.$ref.'"'.$sAttr.'><v>'.$num.'</v></c>';
            } else {
                $xml .= '<c r="'.$ref.'"'.$sAttr.' t="inlineStr"><is><t xml:space="preserve">'.$this->esc((string) $value).'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    /** 0 → A, 25 → Z, 26 → AA */
    private function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private function sheetName(string $name): string
    {
        $name = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name));

        return mb_substr($name !== '' ? $name : 'Hoja', 0, 31);
    }

    private function esc(string $s): string
    {
        // Quita caracteres de control que Excel no acepta
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s) ?? '';

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;S/ &quot;#,##0.00"/><numFmt numFmtId="165" formatCode="0.0%"/></numFmts>'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF5F0E8"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left/><right/><top/><bottom style="thin"><color rgb="FFA8803F"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="7">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                   // 0 normal
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' // 1 encabezado
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'            // 2 soles
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                      // 3 negrita
            .'<xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>' // 4 soles negrita
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'                      // 5 título
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'            // 6 porcentaje
            .'</cellXfs></styleSheet>';
    }
}
