<?php

namespace App\Http\Requests;

use App\Models\Factura;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado de facturas. Los validan igual la pantalla y las exportaciones
 * (PDF, Excel e impresión); si no son válidos se vuelve al listado sin filtros.
 */
class FiltroFacturasRequest extends FormRequest
{
    protected $redirectRoute = 'facturas.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'estado' => ['nullable', Rule::in(array_keys(Factura::ESTADOS_LISTADO))],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'desde.date_format' => 'La fecha "Desde" no es válida.',
            'hasta.date_format' => 'La fecha "Hasta" no es válida.',
            'hasta.after_or_equal' => 'La fecha "Desde" no puede ser mayor que la fecha "Hasta".',
            'estado.in' => 'El estado del filtro no es válido.',
            'q.max' => 'La búsqueda no puede superar 100 caracteres.',
        ];
    }

    /** Filtros validados, con las claves que espera Factura::scopeFiltrarListado(). */
    public function filtros(): array
    {
        return array_filter(
            $this->safe()->only(['desde', 'hasta', 'estado', 'q']),
            fn ($v) => $v !== null && $v !== ''
        );
    }

    /** "Del 01/05/2026 al 31/05/2026", "Desde el 01/05/2026", ... o "Todas". */
    public function periodoTexto(): string
    {
        $f = fn ($d) => \Carbon\Carbon::parse($d)->format('d/m/Y');
        $desde = $this->filtros()['desde'] ?? null;
        $hasta = $this->filtros()['hasta'] ?? null;

        return match (true) {
            $desde && $hasta => 'Del '.$f($desde).' al '.$f($hasta),
            (bool) $desde => 'Desde el '.$f($desde),
            (bool) $hasta => 'Hasta el '.$f($hasta),
            default => 'Todas',
        };
    }

    public function estadoTexto(): string
    {
        $estado = $this->filtros()['estado'] ?? null;

        return $estado ? Factura::ESTADOS_LISTADO[$estado] : 'Todos';
    }

    /** facturas_2026-05-01_a_2026-05-31 (o facturas_todas cuando no hay fechas). */
    public function nombreArchivo(string $prefijo = 'facturas'): string
    {
        $desde = $this->filtros()['desde'] ?? null;
        $hasta = $this->filtros()['hasta'] ?? null;

        return match (true) {
            $desde && $hasta => "{$prefijo}_{$desde}_a_{$hasta}",
            (bool) $desde => "{$prefijo}_desde_{$desde}",
            (bool) $hasta => "{$prefijo}_hasta_{$hasta}",
            default => "{$prefijo}_todas",
        };
    }
}
