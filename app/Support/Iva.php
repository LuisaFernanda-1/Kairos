<?php

namespace App\Support;

/**
 * IVA de ventas y compras. Una sola regla para facturas, compras y PDF.
 *
 * Los precios se manejan con IVA incluido. Para cada línea:
 *   1. T = total de la línea con IVA, ya con descuentos.
 *   2. base = redondear(T / (1 + tarifa)).
 *   3. iva  = redondear(base × tarifa)   ← no se calcula como resto (así lo valida la DIAN).
 *   4. Si base + iva ≠ T se prueba la base un centavo arriba y abajo.
 *   5. Si ninguna cuadra (p. ej. T = $9.000 al 19 %), la línea queda con iva = base × tarifa
 *      y la diferencia se devuelve como "redondeo" (ajuste al peso), para que el cliente
 *      siga pagando el precio anunciado.
 *
 * Todo se calcula en centavos enteros y con la tarifa en porcentaje, para que
 * base × 19 / 100 sea exacto y el redondeo de ,5 sea siempre hacia arriba.
 */
class Iva
{
    /** Tarifa general vigente, en porcentaje (config kairos.iva_tarifa). */
    public static function porcentaje(): float
    {
        // Fuera de la aplicación (tests unitarios sin Laravel arrancado) no hay configuración.
        if (! app()->bound('config')) {
            return 19.0;
        }

        return (float) config('kairos.iva_tarifa', 19);
    }

    /**
     * Texto para pantallas y PDF: "19%" (o la tarifa con la que se emitió la factura).
     * Sin espacio, igual que se imprimía antes, para que las facturas ya emitidas se vean idénticas.
     */
    public static function etiqueta(?float $porcentaje = null): string
    {
        $p = $porcentaje ?? self::porcentaje();

        return rtrim(rtrim(number_format($p, 2, ',', '.'), '0'), ',').'%';
    }

    /**
     * Separa un total con IVA incluido.
     *
     * @return array{base: float, iva: float, redondeo: float} base + iva + redondeo = $totalConIva
     */
    public static function desglosar(float $totalConIva, float $porcentaje): array
    {
        $total = (int) round($totalConIva * 100);

        if ($porcentaje <= 0 || $total <= 0) {
            return ['base' => $total / 100, 'iva' => 0.0, 'redondeo' => 0.0];
        }

        $base = (int) round($total * 100 / (100 + $porcentaje));

        foreach ([$base, $base + 1, $base - 1] as $candidata) {
            if ($candidata + self::ivaEnCentavos($candidata, $porcentaje) === $total) {
                return ['base' => $candidata / 100, 'iva' => self::ivaEnCentavos($candidata, $porcentaje) / 100, 'redondeo' => 0.0];
            }
        }

        $iva = self::ivaEnCentavos($base, $porcentaje);

        return ['base' => $base / 100, 'iva' => $iva / 100, 'redondeo' => ($total - $base - $iva) / 100];
    }

    private static function ivaEnCentavos(int $baseCentavos, float $porcentaje): int
    {
        // round(x, 6) antes de redondear a entero quita el ruido binario (p. ej. 9,4999999 → 9,5).
        return (int) round(round($baseCentavos * $porcentaje / 100, 6));
    }
}
