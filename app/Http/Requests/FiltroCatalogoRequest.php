<?php

namespace App\Http\Requests;

/** Filtros de los catálogos (clientes, productos): búsqueda, estado y, en productos, stock bajo. */
class FiltroCatalogoRequest extends FiltroListadoRequest
{
    public const ESTADOS = ['activo' => 'Activos', 'inactivo' => 'Inactivos'];

    protected function reglasFiltros(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'in:activo,inactivo'],
            'stock_bajo' => ['nullable', 'in:1'],
        ];
    }

    public function resumen(): array
    {
        $f = $this->filtros();

        return array_filter([
            'Estado' => isset($f['estado']) ? self::ESTADOS[$f['estado']] : 'Todos',
            'Búsqueda' => $f['q'] ?? null,
            'Stock' => isset($f['stock_bajo']) ? 'Solo stock bajo' : null,
        ]);
    }
}
