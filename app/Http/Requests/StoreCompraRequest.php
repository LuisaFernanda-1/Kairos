<?php

namespace App\Http\Requests;

use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validación de una compra nueva. Igual que en la factura, el proveedor y los productos
 * deben estar activos; los productos se cargan una sola vez (whereIn).
 */
class StoreCompraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'proveedor_id' => ['required', 'integer', 'exists:proveedores,id'],
            'fecha_compra' => ['required', 'date', 'before_or_equal:today'],
            'modalidad_pago' => ['required', 'in:contado,credito'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.producto_id' => ['required', 'integer'],
            'detalles.*.cantidad' => ['required', 'integer', 'min:1'], // las columnas de cantidad y stock son enteras
            'detalles.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'detalles.*.descuento_tipo' => ['nullable', 'in:porcentaje,fijo'],
            'detalles.*.descuento_valor' => ['nullable', 'numeric', 'min:0'],
            'detalles.*.iva_tasa' => ['nullable', 'numeric', 'min:0', 'max:0.19'],
            'descuento_general_tipo' => ['nullable', 'in:porcentaje,fijo'],
            'descuento_general_valor' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $v) {
            if ($this->filled('proveedor_id') && Proveedor::whereKey($this->input('proveedor_id'))->where('estado', 0)->exists()) {
                $v->errors()->add('proveedor_id', 'El proveedor seleccionado está inactivo.');
            }

            $detalles = (array) $this->input('detalles', []);
            $productos = Producto::whereIn('id', collect($detalles)->pluck('producto_id')->filter(fn ($id) => is_numeric($id))->map(fn ($id) => (int) $id)->unique())
                ->get(['id', 'nombre', 'estado'])->keyBy('id');

            foreach ($detalles as $i => $det) {
                $producto = $productos->get((int) ($det['producto_id'] ?? 0));

                if (! $producto) {
                    $v->errors()->add("detalles.$i.producto_id", 'El producto seleccionado no existe.');
                } elseif ((int) $producto->estado === 0) {
                    $v->errors()->add("detalles.$i.producto_id", "El producto {$producto->nombre} está inactivo.");
                }

                $val = $det['descuento_valor'] ?? null;
                if (($det['descuento_tipo'] ?? null) === 'porcentaje' && is_numeric($val) && (float) $val > 100) {
                    $v->errors()->add("detalles.$i.descuento_valor", 'El descuento porcentual por línea no puede ser mayor a 100%.');
                }
            }

            $gVal = $this->input('descuento_general_valor');
            if ($this->input('descuento_general_tipo') === 'porcentaje' && is_numeric($gVal) && (float) $gVal > 100) {
                $v->errors()->add('descuento_general_valor', 'El descuento general porcentual no puede ser mayor a 100%.');
            }
        }];
    }

    /** Datos listos para CompraService::crear(). */
    public function datos(): array
    {
        $genValor = $this->validated('descuento_general_valor');

        return [
            'proveedor_id' => (int) $this->validated('proveedor_id'),
            'fecha_compra' => $this->validated('fecha_compra'),
            'contado' => $this->validated('modalidad_pago') === 'contado',
            'detalles' => array_values($this->validated('detalles')),
            'descuento_general_tipo' => $this->validated('descuento_general_tipo'),
            'descuento_general_valor' => $genValor !== null && $genValor !== '' ? (float) $genValor : null,
        ];
    }
}
