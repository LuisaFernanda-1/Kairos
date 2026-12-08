<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Vendedor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

/**
 * Validación de una factura nueva. Los productos se cargan una sola vez (whereIn) para
 * revisar que existan, estén activos y que el precio sea uno de sus precios de lista.
 * El stock se revisa después, con los productos bloqueados (FacturaService).
 */
class StoreFacturaRequest extends FormRequest
{
    private ?Collection $productos = null;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'vendedor_id' => ['nullable', 'integer', 'exists:vendedores,id'],
            // Hasta el final de hoy: el campo trae hora y 'today' sería la medianoche.
            'fecha' => ['required', 'date', 'before_or_equal:'.now()->endOfDay()->toDateTimeString()],
            'observaciones' => ['nullable', 'string'],
            'modalidad_pago' => ['nullable'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.producto_id' => ['required', 'integer'],
            'detalles.*.cantidad' => ['required', 'integer', 'min:1'], // las columnas de cantidad y stock son enteras
            'detalles.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'detalles.*.descuento_tipo' => ['nullable', 'in:porcentaje,fijo'],
            'detalles.*.descuento_valor' => ['nullable', 'numeric', 'min:0'],
            'descuento_general_tipo' => ['nullable', 'in:porcentaje,fijo'],
            'descuento_general_valor' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'detalles.*.descuento_tipo.in' => 'El tipo de descuento por línea debe ser porcentaje o fijo.',
            'detalles.*.descuento_valor.min' => 'El descuento por línea no puede ser negativo.',
            'descuento_general_tipo.in' => 'El tipo de descuento general debe ser porcentaje o fijo.',
            'descuento_general_valor.min' => 'El descuento general no puede ser negativo.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->filled('cliente_id') && Cliente::whereKey($this->input('cliente_id'))->where('estado', 0)->exists()) {
                $v->errors()->add('cliente_id', 'El cliente seleccionado está inactivo.');
            }

            if ($this->filled('vendedor_id') && Vendedor::whereKey($this->input('vendedor_id'))->where('estado', 0)->exists()) {
                $v->errors()->add('vendedor_id', 'El vendedor seleccionado está inactivo.');
            }

            $productos = $this->productos();

            foreach ((array) $this->input('detalles', []) as $i => $detalle) {
                $producto = $productos->get((int) ($detalle['producto_id'] ?? 0));

                if (! $producto) {
                    $v->errors()->add("detalles.$i.producto_id", 'El producto seleccionado no existe.');

                    continue;
                }

                if ((int) $producto->estado === 0) {
                    $v->errors()->add("detalles.$i.producto_id", 'Uno de los productos seleccionados está inactivo.');
                }

                $tipo = $detalle['descuento_tipo'] ?? null;
                $valor = is_numeric($detalle['descuento_valor'] ?? null) ? (float) $detalle['descuento_valor'] : 0;
                $precio = is_numeric($detalle['precio_unitario'] ?? null) ? (float) $detalle['precio_unitario'] : null;
                $cantidad = is_numeric($detalle['cantidad'] ?? null) ? (float) $detalle['cantidad'] : 0;

                if ($tipo === 'porcentaje' && $valor > 100) {
                    $v->errors()->add("detalles.$i.descuento_valor", 'El descuento porcentual por línea no puede ser mayor a 100%.');
                }
                if ($tipo === 'fijo' && $precio !== null && $valor > $precio * $cantidad) {
                    $v->errors()->add("detalles.$i.descuento_valor", 'El descuento fijo no puede superar el subtotal de la línea.');
                }

                // El precio debe ser uno de los precios de lista del producto (Precio 1, 2 o 3):
                // el formulario no permite digitarlo, así que otro valor es una petición alterada.
                if ($precio !== null) {
                    $coincide = collect([$producto->precio_venta1, $producto->precio_venta2, $producto->precio_venta3])
                        ->filter(fn ($p) => $p !== null)
                        ->contains(fn ($p) => abs((float) $p - $precio) < 0.005);
                    if (! $coincide) {
                        $v->errors()->add("detalles.$i.precio_unitario", "El precio de {$producto->nombre} no corresponde a ninguno de sus precios de venta.");
                    }
                }
            }

            $genValor = is_numeric($this->input('descuento_general_valor')) ? (float) $this->input('descuento_general_valor') : 0;
            if ($this->input('descuento_general_tipo') === 'porcentaje' && $genValor > 100) {
                $v->errors()->add('descuento_general_valor', 'El descuento porcentual general no puede ser mayor a 100%.');
            }
        }];
    }

    /** Productos de las líneas, cargados en una sola consulta. */
    private function productos(): Collection
    {
        return $this->productos ??= Producto::whereIn('id', collect((array) $this->input('detalles', []))
            ->pluck('producto_id')->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id)->unique())
            ->get(['id', 'nombre', 'estado', 'precio_venta1', 'precio_venta2', 'precio_venta3'])
            ->keyBy('id');
    }

    /** Datos listos para FacturaService::crear(). */
    public function datos(): array
    {
        $modalidad = $this->input('modalidad_pago');

        return [
            'cliente_id' => (int) $this->validated('cliente_id'),
            'vendedor_id' => $this->validated('vendedor_id'),
            'fecha' => $this->validated('fecha'),
            'observaciones' => $this->validated('observaciones'),
            'detalles' => array_values($this->validated('detalles')),
            'descuento_general_tipo' => $this->validated('descuento_general_tipo'),
            'descuento_general_valor' => $this->filled('descuento_general_valor') ? (float) $this->validated('descuento_general_valor') : null,
            'contado' => (is_array($modalidad) ? ($modalidad[0] ?? null) : $modalidad) === 'contado',
        ];
    }
}
