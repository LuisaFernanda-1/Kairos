<?php

namespace App\Http\Requests;

use App\Models\CarteraCliente;
use Illuminate\Validation\Rule;

/** Filtros de Cartera de Clientes y de Proveedores (mismas reglas). */
class FiltroCarteraRequest extends FiltroListadoRequest
{
    protected function reglasFiltros(): array
    {
        return [
            'estado' => ['nullable', Rule::in(array_keys(CarteraCliente::estadosListado()))],
            'q' => ['nullable', 'string', 'max:100'],
            'vence_desde' => ['nullable', 'date_format:Y-m-d'],
            'vence_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:vence_desde'],
        ];
    }

    public function resumen(): array
    {
        $f = $this->filtros();

        return array_filter([
            'Estado' => isset($f['estado']) ? CarteraCliente::estadosListado()[$f['estado']] : 'Todos',
            'Búsqueda' => $f['q'] ?? null,
            'Vence desde' => static::fecha($f['vence_desde'] ?? null),
            'Vence hasta' => static::fecha($f['vence_hasta'] ?? null),
        ]);
    }
}
