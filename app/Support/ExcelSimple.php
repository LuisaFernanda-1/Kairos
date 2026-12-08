<?php

namespace App\Support;

use Carbon\CarbonInterface;
use RuntimeException;
use ZipArchive;

/**
 * Genera un .xlsx de una hoja sin librerías externas (solo ZipArchive).
 * Los números se guardan como números, así Excel puede sumarlos.
 *
 * Cada fila es una lista de celdas; cada celda es un valor simple o
 * ['v' => valor, 's' => estilo]. Estilos: ESTILO_* abajo.
 */
class ExcelSimple
{
    public const ESTILO_NORMAL = 0;
    public const ESTILO_NEGRITA = 1;
    public const ESTILO_TITULO = 2;
    public const ESTILO_ENCABEZADO = 3;
    public const ESTILO_DINERO = 4;
    public const ESTILO_FECHA = 5;
    public const ESTILO_DINERO_NEGRITA = 6;
    public const ESTILO_ANULADA = 7;
    public const ESTILO_DINERO_ANULADA = 8;

    /**
     * @param  array<int, array<int, mixed>>  $filas
     * @param  array<int, float>  $anchos  ancho de cada columna (en caracteres)
     * @return string contenido binario del .xlsx
     */
    public static function generar(array $filas, array $anchos = [], string $hoja = 'Hoja1'): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;

        if ($zip->open($ruta, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo de Excel.');
        }

        $zip->addFromString('[Content_Types].xml', self::tiposContenido());
        $zip->addFromString('_rels/.rels', self::relacionesRaiz());
        $zip->addFromString('xl/workbook.xml', self::libro($hoja));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::relacionesLibro());
        $zip->addFromString('xl/styles.xml', self::estilos());
        $zip->addFromString('xl/worksheets/sheet1.xml', self::hojaXml($filas, $anchos));
        $zip->close();

        $contenido = file_get_contents($ruta);
        @unlink($ruta);

        return $contenido;
    }

    private static function hojaXml(array $filas, array $anchos): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if ($anchos) {
            $xml .= '<cols>';
            foreach (array_values($anchos) as $i => $ancho) {
                $n = $i + 1;
                $xml .= '<col min="'.$n.'" max="'.$n.'" width="'.$ancho.'" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        foreach (array_values($filas) as $f => $fila) {
            $r = $f + 1;
            $xml .= '<row r="'.$r.'">';
            foreach (array_values($fila) as $c => $celda) {
                $xml .= self::celda(self::columna($c).$r, $celda);
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private static function celda(string $ref, mixed $celda): string
    {
        $valor = is_array($celda) ? ($celda['v'] ?? null) : $celda;
        $estilo = is_array($celda) ? ($celda['s'] ?? self::ESTILO_NORMAL) : self::ESTILO_NORMAL;

        if ($valor === null || $valor === '') {
            return '<c r="'.$ref.'" s="'.$estilo.'"/>';
        }

        if ($valor instanceof CarbonInterface) {
            // Fecha de Excel: días desde el 30/12/1899.
            $serie = ($valor->copy()->startOfDay()->getTimestamp() + $valor->getOffset()) / 86400 + 25569;
            $estilo = is_array($celda) && isset($celda['s']) ? $estilo : self::ESTILO_FECHA;

            return '<c r="'.$ref.'" s="'.$estilo.'"><v>'.$serie.'</v></c>';
        }

        if (is_int($valor) || is_float($valor)) {
            return '<c r="'.$ref.'" s="'.$estilo.'"><v>'.$valor.'</v></c>';
        }

        $texto = htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<c r="'.$ref.'" s="'.$estilo.'" t="inlineStr"><is><t xml:space="preserve">'.$texto.'</t></is></c>';
    }

    /** 0 → A, 25 → Z, 26 → AA. */
    private static function columna(int $indice): string
    {
        $letras = '';
        for ($n = $indice + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letras = chr(65 + ($n - 1) % 26).$letras;
        }

        return $letras;
    }

    private static function estilos(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;$&quot;#,##0"/><numFmt numFmtId="165" formatCode="dd/mm/yyyy"/></numFmts>'
            .'<fonts count="5">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF1A1D23"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFE0BF6B"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="11"/><color rgb="FF9CA3AF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1A1D23"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="9">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="164" fontId="4" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private static function tiposContenido(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function relacionesRaiz(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function libro(string $hoja): string
    {
        $nombre = htmlspecialchars(mb_substr($hoja, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$nombre.'" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private static function relacionesLibro(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }
}
