<?php

namespace App\Http\Requests;

use App\Models\Compra;
use Illuminate\Validation\Rule;

class FiltroComprasRequest extends FiltroListadoRequest
{
    protected function reglasFiltros(): array
    {
        return [
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'estado' => ['nullable', Rule::in(array_keys(Compra::ESTADOS_LISTADO))],
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** Filtros para el encabezado de las exportaciones. */
    public function resumen(): array
    {
        $f = $this->filtros();

        return array_filter([
            'Desde' => static::fecha($f['desde'] ?? null),
            'Hasta' => static::fecha($f['hasta'] ?? null),
            'Estado' => isset($f['estado']) ? Compra::ESTADOS_LISTADO[$f['estado']] : 'Todos',
            'Búsqueda' => $f['q'] ?? null,
        ]);
    }
}
