<?php

namespace App\Models\Concerns;

/**
 * Filtros del listado de cartera (clientes y proveedores). Aplica en SQL la misma
 * regla que estadoTexto(): Anulada, Pagado (saldo 0), Pendiente (saldo = total) o Parcial.
 *
 * El modelo define RELACION_DOCUMENTO ('factura' | 'compra') y RELACION_TERCERO
 * ('cliente' | 'proveedor'), relaciones del documento.
 */
trait FiltraCartera
{
    /** Estados del filtro (valor => texto). */
    public static function estadosListado(): array
    {
        return [
            'pagado' => 'Pagado',
            'parcial' => 'Parcial',
            'pendiente' => 'Pendiente',
            'vencida' => 'Vencida',
            'anulada' => 'Anulada',
        ];
    }

    /** Indicadores del listado calculados en la base de datos (de toda la cartera). */
    public static function indicadores(): array
    {
        return [
            'total' => static::count(),
            'pendientes' => static::estadoListado('pendiente')->count(),
            'parciales' => static::estadoListado('parcial')->count(),
            'saldo' => (float) static::where('anulada', false)->where('saldo_pendiente', '>', 0)->sum('saldo_pendiente'),
        ];
    }

    public function scopeEstadoListado($query, ?string $estado)
    {
        return match ($estado) {
            'anulada' => $query->where('anulada', true),
            'pagado' => $query->where('anulada', false)->where('saldo_pendiente', '<=', 0),
            'pendiente' => $query->where('anulada', false)->where('saldo_pendiente', '>', 0)
                ->whereColumn('saldo_pendiente', '>=', 'monto_total'),
            'parcial' => $query->where('anulada', false)->where('saldo_pendiente', '>', 0)
                ->whereColumn('saldo_pendiente', '<', 'monto_total'),
            // Misma regla que estaVencido(): vencimiento ya pasado y con saldo.
            'vencida' => $query->where('anulada', false)->where('saldo_pendiente', '>', 0)
                ->whereNotNull('fecha_vencimiento')->where('fecha_vencimiento', '<', now()),
            default => $query,
        };
    }

    /** Filtros: estado, q (tercero, NIT o número del documento), vence_desde, vence_hasta (Y-m-d). */
    public function scopeFiltrarListado($query, array $filtros)
    {
        $query->estadoListado($filtros['estado'] ?? null);

        if (! empty($filtros['vence_desde'])) {
            $query->whereDate('fecha_vencimiento', '>=', $filtros['vence_desde']);
        }

        if (! empty($filtros['vence_hasta'])) {
            $query->whereDate('fecha_vencimiento', '<=', $filtros['vence_hasta']);
        }

        $texto = trim((string) ($filtros['q'] ?? ''));
        if ($texto !== '') {
            $documento = static::RELACION_DOCUMENTO;
            $tercero = static::RELACION_TERCERO;

            $query->where(function ($q) use ($texto, $documento, $tercero) {
                $q->whereHas("$documento.$tercero", fn ($t) => $t->where('nombre', 'like', '%'.$texto.'%')
                    ->orWhere('nit', 'like', '%'.$texto.'%'));

                if (preg_match('/^#?\s*(\d+)$/', $texto, $m)) {
                    $numero = (int) $m[1];
                    $q->orWhereHas($documento, fn ($d) => $documento === 'factura'
                        ? $d->where('numero', $numero)->orWhere(fn ($s) => $s->whereNull('numero')->where('id', $numero))
                        : $d->where('id', $numero));
                }
            });
        }

        return $query;
    }
}
