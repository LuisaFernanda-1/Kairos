<?php

namespace App\Support;

/**
 * Montos escritos en formato colombiano: punto para miles y coma para decimales.
 *
 * Válidos: "10000", "10.000", "1.250.000", "10.000,50", "10000,5".
 * Inválidos: "1500.50" (¿mil quinientos con 50 o ciento cincuenta mil?), "1.50", "10,000".
 * Rechazar lo ambiguo evita que "1500.50" se guarde como 150.050.
 */
class Dinero
{
    /** Regla de validación para usar en $request->validate(). */
    public const REGEX = '/^(\d{1,3}(\.\d{3})+|\d+)(,\d{1,2})?$/';

    public const MENSAJE = 'Formato de precio inválido. Use punto para miles y coma para decimales (ej.: 15.000 o 15.000,50).';

    /**
     * Reparte $monto entre las líneas en proporción a sus valores, en centavos enteros
     * (método del resto mayor). Garantías:
     *  - la suma de las partes es exactamente $monto;
     *  - ninguna parte supera el valor de su línea (si $monto <= suma de valores).
     *
     * @param  float[]  $valores
     * @return float[] mismas claves que $valores
     */
    public static function repartirProporcional(float $monto, array $valores): array
    {
        $centavos = array_map(fn ($v) => (int) round($v * 100), $valores);
        $totalCentavos = array_sum($centavos);
        $montoCentavos = (int) round($monto * 100);

        if ($totalCentavos <= 0 || $montoCentavos <= 0) {
            return array_map(fn () => 0.0, $valores);
        }

        $montoCentavos = min($montoCentavos, $totalCentavos);
        $partes = [];
        $restos = [];

        foreach ($centavos as $k => $c) {
            // En coma flotante y no con enteros: $c * $montoCentavos desborda 64 bits con montos
            // de decenas de millones. Con montos de hasta 10^10 centavos el error es < 10^-5 centavos.
            $proporcional = $c / $totalCentavos * $montoCentavos;
            $partes[$k] = (int) floor($proporcional + 1e-7);
            $restos[$k] = $proporcional - $partes[$k];
        }

        // Los centavos que faltan van a las líneas con mayor resto (empate: la primera).
        $faltan = $montoCentavos - array_sum($partes);
        arsort($restos, SORT_NUMERIC);
        foreach (array_keys($restos) as $k) {
            if ($faltan <= 0) {
                break;
            }
            $partes[$k]++;
            $faltan--;
        }

        return array_map(fn ($c) => $c / 100, $partes);
    }

    public static function parsear(?string $valor): ?float
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return null;
        }

        if (! preg_match(self::REGEX, $valor)) {
            throw new \InvalidArgumentException(self::MENSAJE);
        }

        return (float) str_replace(['.', ','], ['', '.'], $valor);
    }
}
