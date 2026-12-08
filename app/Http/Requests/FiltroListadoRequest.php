<?php

namespace App\Http\Requests;

use App\Support\ExportadorListado;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base de los filtros de un listado paginado. Si los filtros no son válidos se vuelve
 * al mismo listado sin filtros. 'exportar' (excel|pdf) descarga todo el filtro.
 */
abstract class FiltroListadoRequest extends FormRequest
{
    /** Reglas de los filtros propios del listado. */
    abstract protected function reglasFiltros(): array;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->reglasFiltros() + [
            'exportar' => ['nullable', Rule::in(ExportadorListado::FORMATOS)],
        ];
    }

    public function messages(): array
    {
        return [
            '*.date_format' => 'La fecha del filtro no es válida.',
            '*.after_or_equal' => 'La fecha "Desde" no puede ser mayor que la fecha "Hasta".',
            '*.in' => 'El valor del filtro no es válido.',
            '*.max' => 'La búsqueda no puede superar 100 caracteres.',
        ];
    }

    protected function getRedirectUrl()
    {
        return $this->url();
    }

    /** Filtros validados y no vacíos (sin 'exportar' ni 'page'). */
    public function filtros(): array
    {
        return array_filter(
            $this->safe()->only(array_keys($this->reglasFiltros())),
            fn ($v) => $v !== null && $v !== ''
        );
    }

    public function exportar(): ?string
    {
        return $this->validated('exportar');
    }

    protected static function fecha(?string $fecha): ?string
    {
        return $fecha ? \Carbon\Carbon::parse($fecha)->format('d/m/Y') : null;
    }
}
