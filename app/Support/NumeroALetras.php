<?php

namespace App\Support;

class NumeroALetras
{
    private const UNIDADES = [
        'CERO', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE',
        'DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE',
        'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE',
    ];

    private const DECENAS = [
        '', '', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA',
        'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA',
    ];

    private const CENTENAS = [
        '', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS',
        'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS',
    ];

    private const VEINTI_ACENTUADAS = [
        2 => 'DÓS', 3 => 'TRÉS', 6 => 'SÉIS',
    ];

    public static function convertir(float|int $monto, string $moneda = 'PESOS'): string
    {
        $monto = round((float) $monto, 2);

        $enteros = (int) floor($monto);
        $centavos = (int) round(($monto - $enteros) * 100);

        if ($centavos === 100) {
            $enteros++;
            $centavos = 0;
        }

        $texto = self::entero($enteros).' '.$moneda;

        if ($centavos > 0) {
            $texto .= ' CON '.self::entero($centavos).' CENTAVOS';
        } else {
            $texto .= ' M/CTE';
        }

        return $texto;
    }

    private static function entero(int $n): string
    {
        if ($n === 0) {
            return 'CERO';
        }
        if ($n < 0) {
            return 'MENOS '.self::entero(abs($n));
        }

        $partes = [];

        $billones = intdiv($n, 1000000000000);
        $n %= 1000000000000;

        $millones = intdiv($n, 1000000);
        $n %= 1000000;

        if ($billones > 0) {
            $partes[] = $billones === 1 ? 'UN BILLÓN' : self::entero($billones).' BILLONES';
        }

        if ($millones > 0) {
            $partes[] = $millones === 1 ? 'UN MILLÓN' : self::entero($millones).' MILLONES';
        }

        $miles = intdiv($n, 1000);
        $resto = $n % 1000;

        if ($miles > 0) {
            $partes[] = $miles === 1 ? 'MIL' : self::grupo($miles).' MIL';
        }

        if ($resto > 0) {
            $partes[] = self::grupo($resto);
        }

        return implode(' ', $partes);
    }

    private static function grupo(int $n): string
    {
        if ($n === 0) {
            return 'CERO';
        }
        if ($n === 100) {
            return 'CIEN';
        }

        $texto = '';

        if ($n >= 100) {
            $c = intdiv($n, 100);
            $n %= 100;
            $texto .= self::CENTENAS[$c];
            if ($n > 0) {
                $texto .= ' ';
            }
        }

        if ($n >= 20) {
            $d = intdiv($n, 10);
            $u = $n % 10;
            if ($d === 2) {
                $texto .= $u === 0 ? 'VEINTE' : 'VEINTI'.(self::VEINTI_ACENTUADAS[$u] ?? self::UNIDADES[$u]);
            } else {
                $texto .= self::DECENAS[$d];
                if ($u > 0) {
                    $texto .= ' Y '.self::UNIDADES[$u];
                }
            }
        } elseif ($n > 0) {
            $texto .= self::UNIDADES[$n];
        }

        return $texto;
    }
}
